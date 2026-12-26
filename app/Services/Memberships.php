<?php

namespace App\Services;

use App\Models\Guest;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\Restaurant;
use App\Models\SpaService;
use App\Support\Region;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Memberships: joining, payments (automatic card subscriptions through Stripe, pay-by-link renewals, or paid at
 * reception), renewal reminders, lapsing, and what members get when they book.
 */
class Memberships
{
    public const GRACE_DAYS = 7;

    public function __construct(private Payments $payments) {}

    /** A new membership, waiting for its first payment (or active straight away when staff take payment now). */
    public function join(Restaurant $r, Guest $g, MembershipPlan $plan, string $pay, ?array $paidNow = null, ?int $userId = null): Membership
    {
        abort_unless($plan->restaurant_id === $r->id && $g->restaurant_id === $r->id, 404);
        if ($g->membership()) {
            throw ValidationException::withMessages(['plan' => $g->name . ' is already a member.']);
        }
        if ($plan->isFull()) {
            throw ValidationException::withMessages(['plan' => $plan->name . ' is full.']);
        }
        return DB::transaction(function () use ($r, $g, $plan, $pay, $paidNow, $userId) {
            // A membership not paid for yet replaces any earlier unpaid one.
            Membership::where('guest_id', $g->id)->where('status', 'pending')->delete();
            $m = new Membership(['guest_id' => $g->id, 'membership_plan_id' => $plan->id, 'status' => 'pending', 'pay_method' => $pay,
                'price_pence' => $plan->price_pence, 'auto_renew' => true, 'number' => $this->number($r)]);
            $m->restaurant_id = $r->id;
            $m->save();
            if ($paidNow) {
                $this->recordPayment($m, (int) $paidNow['amount'], $paidNow['method'], $paidNow['note'] ?? 'Joined', $userId);
            }
            return $m->fresh();
        });
    }

    private function number(Restaurant $r): string
    {
        do {
            $n = 'M' . str_pad((string) random_int(1, 999999), 6, '0', STR_PAD_LEFT);
        } while (Membership::where('restaurant_id', $r->id)->where('number', $n)->exists());
        return $n;
    }

    /** One period paid for: the membership runs on from its renewal date (or from today if it had lapsed). */
    public function recordPayment(Membership $m, int $amount, string $method, ?string $note = null, ?int $userId = null, ?string $ref = null): void
    {
        if ($ref && $m->payments()->where('stripe_ref', $ref)->exists()) {
            return; // the same Stripe payment told to us twice
        }
        $today = $m->restaurant->wallNow()->startOfDay();
        $from = $m->renews_on && $m->renews_on->gte($today->subDays(self::GRACE_DAYS)) && $m->status !== 'pending' ? $m->renews_on : $today;
        $to = $m->plan->period === 'year' ? $from->addYearNoOverflow() : $from->addMonthNoOverflow();
        $m->payments()->create(['amount_pence' => $amount, 'method' => $method, 'covers_from' => $from, 'covers_to' => $to, 'note' => $note, 'user_id' => $userId, 'stripe_ref' => $ref]);
        $first = $m->status === 'pending';
        $m->update(['status' => 'active', 'starts_on' => $m->starts_on ?? $from, 'renews_on' => $to, 'reminded_for' => null, 'cancelled_at' => null]);
        if ($first && $m->guest?->email) {
            app(Notifier::class)->mail($m->guest->email, 'Welcome to ' . $m->plan->name . ' at ' . $m->restaurant->name, 'mail.member', ['r' => $m->restaurant, 'm' => $m->fresh(['plan', 'guest']), 'kind' => 'welcome'], $this->reply($m->restaurant));
        }
    }

    private function reply(Restaurant $r): ?string
    {
        return $r->setting('notify_email') ?: $r->email;
    }

    // ---- Paying online -------------------------------------------------

    /**
     * Stripe Checkout for a membership: an automatic subscription (card) or one period (pay by link, and the first
     * payment of any membership paid online). The joining fee is added to the first payment.
     */
    public function checkout(Membership $m, string $back): string
    {
        return $this->checkoutSession($m, $back, false)->url;
    }

    /** The same payment, on our own page in the venue's look (Stripe's payment fields): secret, publishable key, account. */
    public function checkoutElements(Membership $m, string $back): ?array
    {
        try {
            $s = $this->checkoutSession($m, $back, true);
        } catch (\Throwable $e) {
            report($e);
            return null;
        }
        $r = $m->restaurant;
        return ['secret' => $s->client_secret, 'pk' => $this->payments->publishable($r), 'account' => $this->payments->direct($r) ? $r->connect_id : null];
    }

    private function checkoutSession(Membership $m, string $back, bool $elements)
    {
        $r = $m->restaurant;
        abort_unless($r->connect_ready && $this->payments->enabled($r), 422, 'Online payments aren’t set up yet.');
        $plan = $m->plan;
        $cur = Region::stripeCurrency($r);
        $first = $m->status === 'pending';
        $lines = [];
        $name = $plan->name . ' membership, ' . $r->name;
        if ($m->pay_method === 'card') {
            $lines[] = ['quantity' => 1, 'price_data' => ['currency' => $cur, 'unit_amount' => $m->price_pence, 'product_data' => ['name' => $name], 'recurring' => ['interval' => $plan->period === 'year' ? 'year' : 'month']]];
            if ($first && $plan->joining_pence) {
                $lines[] = ['quantity' => 1, 'price_data' => ['currency' => $cur, 'unit_amount' => $plan->joining_pence, 'product_data' => ['name' => 'Joining fee']]];
            }
            $params = ['mode' => 'subscription', 'subscription_data' => [
                ...$this->payments->route($r),
                'description' => $name . ' (' . $m->number . ')', 'metadata' => ['kind' => 'member', 'membership_id' => $m->id],
            ]];
        } else {
            $lines[] = ['quantity' => 1, 'price_data' => ['currency' => $cur, 'unit_amount' => $m->price_pence, 'product_data' => ['name' => $name . ($plan->period === 'year' ? ' (1 year)' : ' (1 month)')]]];
            if ($first && $plan->joining_pence) {
                $lines[] = ['quantity' => 1, 'price_data' => ['currency' => $cur, 'unit_amount' => $plan->joining_pence, 'product_data' => ['name' => 'Joining fee']]];
            }
            $params = ['mode' => 'payment', 'payment_intent_data' => [
                ...$this->payments->route($r),
                'description' => $name . ' (' . $m->number . ')', 'metadata' => ['kind' => 'member', 'membership_id' => $m->id],
            ]];
        }
        $session = $this->payments->stripe($r)->checkout->sessions->create($params + [
            'line_items' => $lines,
            'metadata' => ['kind' => 'member', 'membership_id' => $m->id],
            ...($elements
                ? ['ui_mode' => 'elements', 'return_url' => $back . (str_contains($back, '?') ? '&' : '?') . 'paid=1&session_id={CHECKOUT_SESSION_ID}']
                : ['success_url' => $back . (str_contains($back, '?') ? '&' : '?') . 'paid=1&session_id={CHECKOUT_SESSION_ID}', 'cancel_url' => $back]),
        ] + ($m->stripe_customer ? ['customer' => $m->stripe_customer] : ['customer_email' => $m->guest->email]));
        $m->update(['stripe_session' => $session->id]);
        return $session;
    }

    /** A finished Checkout: the first (or a renewal) payment is in. Safe to call twice. */
    public function markPaid(array|object $session): ?Membership
    {
        $s = (array) (is_object($session) && method_exists($session, 'toArray') ? $session->toArray() : $session);
        $m = Membership::with('plan', 'restaurant', 'guest')->find((int) ($s['metadata']['membership_id'] ?? 0));
        if (! $m || ($s['id'] ?? null) !== $m->stripe_session || ! in_array($s['payment_status'] ?? '', ['paid', 'no_payment_required'], true)) {
            return null;
        }
        $sub = is_array($s['subscription'] ?? null) ? $s['subscription']['id'] : ($s['subscription'] ?? null);
        $cust = is_array($s['customer'] ?? null) ? $s['customer']['id'] : ($s['customer'] ?? null);
        $m->update(array_filter(['stripe_subscription' => $sub, 'stripe_customer' => $cust]));
        $ref = $sub ? ($s['invoice'] ?? $s['id']) : (is_array($s['payment_intent'] ?? null) ? $s['payment_intent']['id'] : ($s['payment_intent'] ?? $s['id']));
        $this->recordPayment($m, (int) ($s['amount_total'] ?? $m->price_pence), $sub ? 'card_auto' : 'stripe', $m->status === 'pending' ? 'Joined online' : 'Renewed online', null, is_array($ref) ? $ref['id'] : $ref);
        return $m->fresh();
    }

    /** Stripe took a renewal from the saved card. */
    public function invoicePaid(array $invoice): void
    {
        $m = $this->bySubscription($invoice);
        if (! $m || ($invoice['billing_reason'] ?? '') === 'subscription_create') {
            return; // the first payment is recorded from the Checkout
        }
        $this->recordPayment($m, (int) ($invoice['amount_paid'] ?? $m->price_pence), 'card_auto', 'Renewed automatically', null, $invoice['id'] ?? null);
    }

    /** A renewal didn't go through: Stripe tries again; members keep their benefits for the grace week. */
    public function invoiceFailed(array $invoice): void
    {
        $m = $this->bySubscription($invoice);
        if ($m && $m->status === 'active') {
            $m->update(['status' => 'past_due']);
            if ($m->guest?->email) {
                app(Notifier::class)->mail($m->guest->email, 'Your ' . $m->plan->name . ' payment didn’t go through', 'mail.member', ['r' => $m->restaurant, 'm' => $m, 'kind' => 'failed'], $this->reply($m->restaurant));
            }
        }
    }

    public function subscriptionEnded(array $sub): void
    {
        $m = Membership::where('stripe_subscription', $sub['id'] ?? '-')->first();
        if ($m && $m->status !== 'cancelled') {
            $m->update(['status' => $m->renews_on && $m->renews_on->isFuture() ? $m->status : 'lapsed', 'auto_renew' => false]);
        }
    }

    private function bySubscription(array $invoice): ?Membership
    {
        $sub = $invoice['subscription'] ?? ($invoice['parent']['subscription_details']['subscription'] ?? null);
        $sub = is_array($sub) ? ($sub['id'] ?? null) : $sub;
        return $sub ? Membership::with('plan', 'restaurant', 'guest')->where('stripe_subscription', $sub)->first() : null;
    }

    /** A Stripe page where a member changes the card their membership is paid with. */
    public function cardPortal(Membership $m, string $back): string
    {
        abort_unless($m->stripe_customer, 422, 'There’s no card saved for this membership.');
        return $this->payments->stripe($m->restaurant)->billingPortal->sessions->create(['customer' => $m->stripe_customer, 'return_url' => $back])->url;
    }

    /** Stops the membership: now, or (for card subscriptions) when the paid-up period ends. */
    public function cancel(Membership $m, bool $now = false): void
    {
        if ($m->stripe_subscription && $this->payments->enabled($m->restaurant)) {
            try {
                $now ? $this->payments->stripe($m->restaurant)->subscriptions->cancel($m->stripe_subscription)
                    : $this->payments->stripe($m->restaurant)->subscriptions->update($m->stripe_subscription, ['cancel_at_period_end' => true]);
            } catch (\Throwable $e) {
                report($e);
            }
        }
        $m->update($now || ! $m->renews_on || $m->status === 'pending' ? ['status' => 'cancelled', 'cancelled_at' => now(), 'auto_renew' => false] : ['auto_renew' => false, 'cancelled_at' => now()]);
    }

    // ---- Every 15 minutes ----------------------------------------------

    /** Renewal reminders two weeks ahead (with a pay link for those who pay by link), and lapsing unpaid memberships. */
    public function tick(): void
    {
        Membership::with('plan', 'restaurant', 'guest')->whereIn('status', ['active', 'past_due'])->whereNotNull('renews_on')->chunkById(200, function ($list) {
            foreach ($list as $m) {
                $r = $m->restaurant;
                if (! $r || ! $r->allows('members')) {
                    continue;
                }
                $today = $r->wallNow()->startOfDay();
                $left = (int) $today->diffInDays($m->renews_on, false);
                if ($m->status === 'cancelled' || (! $m->auto_renew && $m->cancelled_at && $left < 0)) {
                    $m->update(['status' => 'cancelled']);
                    continue;
                }
                if ($m->pay_method !== 'card' && $m->auto_renew && $left <= 14 && $left >= 0 && ! $m->reminded_for?->eq($m->renews_on) && $m->guest?->email) {
                    $m->update(['reminded_for' => $m->renews_on]);
                    app(Notifier::class)->mail($m->guest->email, 'Your ' . $m->plan->name . ' membership renews on ' . $m->renews_on->format(Region::fmt('j F')), 'mail.member', ['r' => $r, 'm' => $m, 'kind' => 'renew'], $this->reply($r));
                }
                if ($left < 0 && $m->status === 'active' && $m->pay_method !== 'card') {
                    $m->update(['status' => 'past_due']);
                }
                if ($left < -self::GRACE_DAYS) {
                    $m->update(['status' => 'lapsed']);
                }
            }
        });
        // Joined but never paid: let it go after a week.
        Membership::where('status', 'pending')->where('created_at', '<', now()->subDays(7))->update(['status' => 'cancelled', 'cancelled_at' => now()]);
    }

    // ---- What members get ----------------------------------------------

    /** The current membership of whoever this booking is for (by guest, then by email). */
    public function memberFor(Restaurant $r, ?int $guestId, ?string $email): ?Membership
    {
        if (! $r->allows('members')) {
            return null;
        }
        $q = Membership::with('plan')->where('restaurant_id', $r->id)->whereIn('status', ['active', 'past_due']);
        if ($guestId && ($m = (clone $q)->where('guest_id', $guestId)->first())) {
            return $m;
        }
        if ($email) {
            return (clone $q)->whereHas('guest', fn ($g) => $g->whereRaw('LOWER(email) = ?', [strtolower($email)]))->first();
        }
        return null;
    }

    /** A member's price for something in the calendar: free if their plan includes it, or less their discount. */
    public function price(?Membership $m, SpaService $s, int $full): array
    {
        if (! $m || ! $m->plan || ! $m->plan->covers($s->area ?: 'spa')) {
            return [$full, null];
        }
        if (in_array($s->id, (array) $m->plan->free_services, true)) {
            return [0, 'Included in ' . $m->plan->name];
        }
        if ($m->plan->discount_percent) {
            return [(int) round($full * (100 - $m->plan->discount_percent) / 100), $m->plan->discount_percent . '% member discount'];
        }
        return [$full, null];
    }

    /** How far ahead someone can book online: further for members whose plan says so. */
    public function bookAhead(Restaurant $r, ?Membership $m, string $area): int
    {
        $base = (int) ($r->setting('leisure_book_ahead') ?: 14);
        return $m && $m->plan && $m->plan->covers($area) && $m->plan->book_ahead_days ? max($base, (int) $m->plan->book_ahead_days) : $base;
    }
}
