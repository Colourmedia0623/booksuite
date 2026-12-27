<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\Voucher;
use App\Services\Notifier;
use App\Services\Payments;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Gift vouchers for staff: find, redeem, sell in person, and the settings for selling online. */
class VoucherController extends Controller
{
    public function index(Request $request, Restaurant $restaurant, Payments $payments)
    {
        $q = trim((string) $request->query('q', ''));
        if ($q !== '' && ($found = Voucher::findCode($restaurant, $q))) {
            return redirect()->route('app.vouchers.show', [$restaurant, $found]);
        }
        $list = $restaurant->vouchers()->where('status', '!=', 'pending_payment')
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('buyer_name', 'like', "%{$q}%")->orWhere('recipient_name', 'like', "%{$q}%")->orWhere('buyer_email', 'like', "%{$q}%")->orWhere('recipient_email', 'like', "%{$q}%")))
            ->latest()->paginate(30)->withQueryString();
        $active = $restaurant->vouchers()->where('status', 'active');
        return view('app.vouchers', [
            'list' => $list, 'q' => $q, 's' => $restaurant->allSettings(),
            'stats' => [
                'sold' => (int) $restaurant->vouchers()->whereNotIn('status', ['pending_payment', 'cancelled'])->whereNotIn('paid_by', ['free', 'import'])->sum('value_pence'),
                'outstanding' => (int) (clone $active)->sum('balance_pence'),
                'active' => (clone $active)->count(),
                'redeemed' => (int) DB::table('voucher_redemptions')->join('vouchers', 'vouchers.id', '=', 'voucher_redemptions.voucher_id')->where('vouchers.restaurant_id', $restaurant->id)->sum('amount_pence'),
            ],
            'stripeReady' => $restaurant->connect_ready && $payments->enabled($restaurant),
        ]);
    }

    public function show(Restaurant $restaurant, Voucher $voucher)
    {
        abort_unless($voucher->restaurant_id === $restaurant->id, 404);
        return view('app.voucher', ['v' => $voucher->load('redemptions.user')]);
    }

    /** Sold over the counter or given away: no online payment. */
    public function store(Request $request, Restaurant $restaurant, Notifier $notify)
    {
        $d = $request->validate([
            'amount' => 'required|numeric|min:1|max:2000',
            'title' => 'nullable|string|max:120',
            'paid_by' => 'required|in:card,cash,free',
            'buyer_name' => 'required|string|max:120',
            'buyer_email' => 'nullable|email|max:190',
            'recipient_name' => 'nullable|string|max:120',
            'recipient_email' => 'nullable|email|max:190',
            'message' => 'nullable|string|max:500',
        ]);
        $v = Voucher::start($restaurant);
        $pence = (int) round($d['amount'] * 100);
        $v->fill([
            'title' => $d['title'] ?? null, 'value_pence' => $pence, 'balance_pence' => $pence, 'status' => 'active', 'paid_by' => $d['paid_by'], 'paid_at' => now(),
            'buyer_name' => $d['buyer_name'], 'buyer_email' => $d['buyer_email'] ?? null, 'recipient_name' => $d['recipient_name'] ?? null,
            'recipient_email' => $d['recipient_email'] ?? null, 'message' => $d['message'] ?? null,
            'expires_on' => now()->addMonths(max(6, (int) $restaurant->setting('voucher_months')))->toDateString(), 'created_by' => $request->user()->id,
        ])->save();
        $notify->voucherIssued($v);
        return redirect()->route('app.vouchers.show', [$restaurant, $v])->with('ok', 'Voucher ' . $v->code . ' created.' . ($v->recipient_email || $v->buyer_email ? ' We’ve emailed it.' : ' Print it from the voucher page.'));
    }

    public function redeem(Request $request, Restaurant $restaurant, Voucher $voucher)
    {
        abort_unless($voucher->restaurant_id === $restaurant->id, 404);
        $d = $request->validate(['amount' => 'required|numeric|min:0.01|max:10000', 'note' => 'nullable|string|max:200']);
        $pence = (int) round($d['amount'] * 100);
        $done = DB::transaction(function () use ($voucher, $pence, $d, $request) {
            $v = Voucher::whereKey($voucher->id)->lockForUpdate()->first();
            if (! $v->usable() || $pence > $v->balance_pence) {
                return false;
            }
            $v->balance_pence -= $pence;
            if ($v->balance_pence === 0) {
                $v->status = 'used';
            }
            $v->save();
            $v->redemptions()->create(['amount_pence' => $pence, 'note' => $d['note'] ?? null, 'user_id' => $request->user()->id]);
            return true;
        });
        if (! $done) {
            return back()->withErrors(['amount' => $voucher->usable() ? 'That’s more than the ' . $voucher->balance() . ' left on the voucher.' : 'This voucher can’t be used: ' . strtolower($voucher->statusLabel()) . '.']);
        }
        $voucher->refresh();
        return back()->with('ok', \App\Models\Booking::money($pence) . ' taken off. ' . ($voucher->balance_pence ? $voucher->balance() . ' left.' : 'The voucher is now used up.'));
    }

    public function resend(Restaurant $restaurant, Voucher $voucher, Notifier $notify)
    {
        abort_unless($voucher->restaurant_id === $restaurant->id && $voucher->status === 'active', 404);
        $to = $voucher->recipient_email ?: $voucher->buyer_email;
        if (! $to) {
            return back()->withErrors(['amount' => 'There’s no email address on this voucher.']);
        }
        $voucher->recipient_email ? $notify->voucherSend($voucher) : $notify->mail($to, 'Your gift voucher for ' . $restaurant->name, 'mail.voucher', ['v' => $voucher, 'r' => $restaurant, 'kind' => 'receipt_own']);
        return back()->with('ok', 'Voucher emailed to ' . $to . '.');
    }

    public function cancel(Restaurant $restaurant, Voucher $voucher)
    {
        abort_unless($voucher->restaurant_id === $restaurant->id, 404);
        $voucher->update(['status' => 'cancelled']);
        return back()->with('ok', 'Voucher cancelled. If it was paid online, refund it from your Stripe dashboard.');
    }

    public function settings(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate([
            'vouchers_on' => 'nullable|boolean',
            'voucher_amounts' => ['nullable', 'string', 'max:100', 'regex:/^[\d\s,.£€$]*$/u'],
            'voucher_custom' => 'nullable|boolean',
            'voucher_months' => 'required|integer|min:6|max:60',
            'voucher_experiences' => 'nullable|string|max:2000',
            'voucher_photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:8192',
            'remove_voucher_photo' => 'nullable|boolean',
        ], ['voucher_amounts.regex' => 'List amounts as numbers separated by commas, e.g. 25, 50, 100.']);
        $restaurant->settings = array_merge($restaurant->settings ?? [], [
            'vouchers_on' => (bool) ($d['vouchers_on'] ?? false),
            'voucher_amounts' => str_replace(['£', '€', '$'], '', (string) ($d['voucher_amounts'] ?? '')),
            'voucher_custom' => (bool) ($d['voucher_custom'] ?? false),
            'voucher_months' => (int) $d['voucher_months'],
            'voucher_experiences' => (string) ($d['voucher_experiences'] ?? ''),
        ]);
        $disk = \Illuminate\Support\Facades\Storage::disk('public');
        $old = (string) $restaurant->setting('voucher_photo');
        if ($request->hasFile('voucher_photo') || $request->boolean('remove_voucher_photo')) {
            $settings = $restaurant->settings;
            $settings['voucher_photo'] = $request->hasFile('voucher_photo') ? $request->file('voucher_photo')->store('voucher-photos/' . $restaurant->id, 'public') : null;
            $restaurant->settings = $settings;
            if ($old && $old !== $settings['voucher_photo'] && ! \App\Support\DemoReset::has($restaurant)) { $disk->delete($old); } // a demo's reset may bring the old one back
        }
        $restaurant->save();
        return back()->with('ok', 'Voucher settings saved.');
    }
}
