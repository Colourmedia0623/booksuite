<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Services\Payments;
use App\Support\BillingAddress;
use App\Support\Leisure;
use App\Support\SiteBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The website's one checkout. Whatever the guest has chosen (rooms, treatments, a shop or takeaway order, gift vouchers,
 * a table), they give their details once and pay once. Each part is booked by its own module, exactly as on its own
 * checkout, then everything that needs paying goes into a single payment.
 */
class CheckoutController extends Controller
{
    public function tableKey(Restaurant $r): string
    {
        return 'bs_table.' . $r->id;
    }

    public function voucherKey(Restaurant $r): string
    {
        return 'bs_vouchers.' . $r->id;
    }

    public function doneKey(Restaurant $r): string
    {
        return 'bs_done.' . $r->id;
    }

    /** The table waiting in the basket: date, time and party, with its deposit (pence) worked out again. */
    public function table(Restaurant $r): ?array
    {
        $t = session($this->tableKey($r));
        if (! is_array($t) || ! $r->takesTables()) {
            return null;
        }
        $when = \Carbon\CarbonImmutable::createFromFormat('!Y-m-d H:i', $t['date'] . ' ' . $t['time']);
        if (! $when || $when->lt($r->wallNow())) {
            session()->forget($this->tableKey($r));
            return null;
        }
        return $t + ['when' => $when, 'deposit' => (new \App\Services\Availability($r))->depositFor((int) $t['party'])];
    }

    /** Choosing a table time on the website puts it in the basket (one table at a time). */
    public function setTable(Restaurant $r, string $date, string $time, int $party): void
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && preg_match('/^\d{2}:\d{2}$/', $time) && $party >= 1 && $party <= 50) {
            session([$this->tableKey($r) => ['date' => $date, 'time' => $time, 'party' => $party]]);
        }
    }

    /** Gift vouchers in the basket, each with its name and price. */
    public function vouchers(Restaurant $r): array
    {
        if (! $r->sellsVouchers()) {
            return [];
        }
        $exp = $r->voucherExperiences();
        $out = [];
        foreach ((array) session($this->voucherKey($r), []) as $i => $v) {
            $title = null;
            if (preg_match('/^e(\d+)$/', (string) $v['choice'], $m) && isset($exp[(int) $m[1]])) {
                [$title, $pence] = $exp[(int) $m[1]];
            } elseif ($v['choice'] === 'custom') {
                $pence = (int) round(((float) ($v['custom'] ?? 0)) * 100);
            } else {
                $pence = (int) $v['choice'];
            }
            $out[] = $v + ['i' => $i, 'title' => $title, 'pence' => (int) $pence];
        }
        return $out;
    }

    /** "Add to basket" on a gift voucher: who it's for and the message, then on to the checkout. */
    public function addVoucher(Request $request, Restaurant $r)
    {
        abort_unless($r->sellsVouchers(), 404);
        $d = $request->validate([
            'choice' => 'required|string|max:20',
            'custom' => 'nullable|required_if:choice,custom|numeric|min:10|max:500',
            'for' => 'required|in:me,them',
            'recipient_name' => 'nullable|required_if:for,them|string|max:120',
            'recipient_email' => 'nullable|required_if:for,them|email|max:190',
            'message' => 'nullable|string|max:500',
            'send_on' => 'nullable|date_format:Y-m-d|after_or_equal:today|before:+1 year',
        ], ['recipient_name.required_if' => 'Add the name of the person you’re sending it to.', 'recipient_email.required_if' => 'Add their email so we can send it.']);
        $list = (array) session($this->voucherKey($r), []);
        $list[] = $d;
        session([$this->voucherKey($r) => array_slice(array_values($list), -10)]);
        return redirect()->to(self::url($r));
    }

    /** Takes a table or a gift voucher out of the basket. */
    public function remove(Request $request, Restaurant $r)
    {
        if ($request->input('remove') === 'table') {
            session()->forget($this->tableKey($r));
        } elseif (preg_match('/^v(\d+)$/', (string) $request->input('remove'), $m)) {
            $list = (array) session($this->voucherKey($r), []);
            unset($list[(int) $m[1]]);
            session([$this->voucherKey($r) => array_values($list)]);
        }
        return redirect()->to(self::url($r));
    }

    /** The checkout page's address on the business's website. */
    public static function url(Restaurant $r): string
    {
        $host = request()->attributes->get('venue_host') === $r->id;
        return SiteBuilder::pageUrl($r, 'checkout', $host);
    }

    /** Is there anything in the basket at all (the shop and takeaway basket is kept in the browser, so it's sent with the form)? */
    private function parts(Restaurant $r, array $cart): array
    {
        $stay = app(StayController::class);
        $spa = app(LeisureController::class);
        return [
            'rooms' => SiteBuilder::has($r, 'stays') ? $stay->siteBasket($r) : [],
            'spa' => $r->allows('leisure') ? $spa->basket($r) : [],
            'vouchers' => $this->vouchers($r),
            'table' => $this->table($r),
            'cart' => $cart,
        ];
    }

    public function place(Request $request, Restaurant $r): JsonResponse
    {
        if ($request->filled('website')) {
            return response()->json(['ok' => true]); // a bot
        }
        $cart = array_values(array_filter((array) $request->input('cart', []), 'is_array'));
        $p = $this->parts($r, $cart);
        if (! $p['rooms'] && ! $p['spa'] && ! $p['vouchers'] && ! $p['table'] && ! $cart) {
            return response()->json(['error' => __('Your basket is empty.')], 422);
        }
        $payments = app(Payments::class);
        $online = $r->takesOrderPayments();
        // Something to pay online besides the order: then the order is paid in the same payment too.
        $spaPays = collect($p['spa'])->contains(fn ($it) => $it['price'] > 0 && Leisure::paysOnline($r, $it['service']->area));
        $othersPay = $online && ($p['rooms'] || $spaPays || $p['vouchers'] || ($p['table'] && $p['table']['deposit'] > 0));
        $orderPay = $cart ? ($othersPay ? 'online' : (in_array($request->input('pay'), ['online', 'later'], true) ? $request->input('pay') : 'later')) : null;
        $pays = $othersPay || ($cart && $orderPay !== 'later') || $p['rooms'];
        $d = $request->validate([
            'first_name' => 'required|string|max:60', 'last_name' => 'required|string|max:60',
            'marketing' => 'nullable|boolean', 'terms' => $p['rooms'] ? 'accepted' : 'nullable',
        ] + BillingAddress::rules($pays), ['terms.accepted' => 'Please agree to the booking terms.'] + BillingAddress::messages($r));
        $name = trim($d['first_name'] . ' ' . $d['last_name']);
        $request->attributes->set('bs_collect', true);
        $request->merge(['name' => $name, 'news' => $request->boolean('marketing')]);

        // If anything can't be booked, nothing is: the basket is put back as it was.
        $stayKey = app(StayController::class)->basketKey($r);
        $spaKey = app(LeisureController::class)->basketKey($r);
        $snap = session()->only([$stayKey, $spaKey, $this->tableKey($r), $this->voucherKey($r)]);
        $pay = ['stays' => [], 'due' => [], 'spa' => [], 'vouchers' => [], 'bookings' => [], 'order' => null];
        $done = [];
        $toMail = [];
        DB::beginTransaction();
        try {
            if ($p['rooms']) {
                $res = app()->call([app(StayController::class), 'checkout'], ['restaurant' => $r]);
                $pay['stays'] = $res['stays'];
                $pay['due'] = $res['due'];
                $done[] = [count($res['stays']) === 1 ? __('Your room') : __('Your rooms'), $res['manage']];
            }
            if ($p['spa']) {
                $g = \App\Models\Guest::match($r, $name, $d['email'], $d['phone'] ?? null);
                $made = app(LeisureController::class)->bookBasketFor($r, ['name' => $name, 'email' => $d['email'], 'phone' => $d['phone'] ?? null, 'guest_id' => $g->id, 'medical' => $request->input('medical')], $pays ? $d : []);
                foreach ($made as $a) {
                    if ($online && $a->price_pence > 0 && Leisure::paysOnline($r, $a->service->area)) {
                        $pay['spa'][] = $a;
                    } else {
                        $toMail[] = $a;
                    }
                }
                $done[] = [count($made) === 1 ? __('Your treatment') : __('Your treatments'), route('public.leisure', [$r, $made[0]->service->area])];
            }
            foreach ($p['vouchers'] as $v) {
                $request->merge(array_intersect_key($v, array_flip(['choice', 'custom', 'for', 'recipient_name', 'recipient_email', 'message', 'send_on']))
                    + ['buyer_name' => $name, 'buyer_email' => $d['email']]);
                $made = app()->call([app(VoucherController::class), 'buy'], ['restaurant' => $r]);
                if (! $made instanceof \App\Models\Voucher) {
                    throw ValidationException::withMessages(['voucher' => __('One of the gift vouchers can’t be bought just now. Please remove it and try again.')]);
                }
                $pay['vouchers'][] = $made;
            }
            if ($p['vouchers']) {
                $done[] = [count($p['vouchers']) === 1 ? __('Your gift voucher') : __('Your gift vouchers'), null];
            }
            if ($cart) {
                $request->merge(['cart' => $cart, 'pay' => $orderPay, 'type' => $request->input('order_type'), 'date' => $request->input('order_date'),
                    'time' => $request->input('order_time'), 'notes' => $request->input('order_notes')]);
                $res = app()->call([app(OrderController::class), 'place'], ['restaurant' => $r]);
                if (! is_array($res)) {
                    throw ValidationException::withMessages(['cart' => __('Your order couldn’t be taken. Please try again.')]);
                }
                if ($res['pay']) {
                    $pay['order'] = $res['order']->load('items');
                }
                $done[] = [__('Your order'), $res['order']->url()];
            }
            if ($p['table']) {
                $t = $p['table'];
                $request->merge(['date' => $t['date'], 'time' => $t['time'], 'party' => $t['party'], 'notes' => $request->input('table_notes'), 'src' => 'online']);
                $b = app()->call([app(BookController::class), 'book'], ['restaurant' => $r]);
                if ($b instanceof JsonResponse) {
                    throw ValidationException::withMessages(['table' => $b->getData(true)['error'] ?? __('That table time can’t be booked. Please choose another.')]);
                }
                if ($b->status === 'awaiting_payment') {
                    $pay['bookings'][] = $b;
                }
                $done[] = [__('Your table'), $b->manageUrl()];
            }
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            session($snap);
            throw $e;
        }
        session()->forget([$this->tableKey($r), $this->voucherKey($r), $stayKey, $spaKey]);
        session([$this->doneKey($r) => array_values(array_filter($done, fn ($x) => $x[1]))]);
        $owed = array_sum($pay['due']) + array_sum(array_map(fn ($a) => (int) $a->price_pence, $pay['spa'])) + ($pay['order']?->dueOnline() ?? 0)
            + array_sum(array_map(fn ($v) => (int) $v->value_pence, $pay['vouchers'])) + array_sum(array_map(fn ($b) => (int) $b->deposit_pence, $pay['bookings']));
        if ($owed > 0) {
            try {
                return response()->json(['redirect' => $payments->basketAll($r, $d['email'], $pay, self::url($r))]);
            } catch (\Throwable $e) {
                report($e);
                return response()->json(['error' => __('Card payments aren’t working just now. Please try again in a moment.')], 500);
            }
        }
        // Nothing to pay online: everything is confirmed now.
        foreach ($toMail as $a) {
            \App\Support\LeisureMail::booked($a);
        }
        foreach ($pay['stays'] as $s) {
            if ($s->fresh()->status === 'confirmed') {
                app(\App\Services\StayMail::class)->confirmed($s->fresh());
            }
        }
        return response()->json(['redirect' => self::url($r) . '?done=1']);
    }

    /** Back from paying: confirm everything straight away (the webhook does it too). */
    public function returned(Request $request, Restaurant $r): void
    {
        $id = (string) $request->query('session_id');
        if ($id === '' || ! app(Payments::class)->enabled($r)) {
            return;
        }
        try {
            $s = app(Payments::class)->stripe($r)->checkout->sessions->retrieve($id);
            if ((string) ($s->metadata['restaurant_id'] ?? '') === (string) $r->id) {
                app(Payments::class)->markBasketPaid($s);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
