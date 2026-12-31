<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\Voucher;
use App\Services\Payments;
use Illuminate\Http\Request;

/** Buying a gift voucher online, and the voucher's own page. */
class VoucherController extends Controller
{
    public function form(Restaurant $restaurant)
    {
        $sells = $restaurant->sellsVouchers();
        // ?embed=1: the voucher form on the venue's own website (the gift voucher widget).
        $embed = request()->boolean('embed');
        $resp = response()->view('public.vouchers', ['r' => $restaurant, 'on' => $sells || $restaurant->showsVouchers(), 'demo' => ! $sells && $restaurant->showsVouchers(), 'embed' => $embed]);
        return $embed ? $resp->header('Content-Security-Policy', 'frame-ancestors *')->header('X-Frame-Options', '') : $resp;
    }

    public function buy(Request $request, Restaurant $restaurant, Payments $payments)
    {
        abort_unless($restaurant->sellsVouchers(), 404);
        $exp = $restaurant->voucherExperiences();
        $d = $request->validate([
            'choice' => 'required|string|max:20',
            'custom' => 'nullable|numeric|min:10|max:500',
            'buyer_name' => 'required|string|max:120',
            'buyer_email' => 'required|email|max:190',
            'for' => 'required|in:me,them',
            'recipient_name' => 'nullable|required_if:for,them|string|max:120',
            'recipient_email' => 'nullable|required_if:for,them|email|max:190',
            'message' => 'nullable|string|max:500',
            'send_on' => 'nullable|date_format:Y-m-d|after_or_equal:today|before:+1 year',
        ] + array_diff_key(\App\Support\BillingAddress::rules(), ['email' => 1]), ['recipient_name.required_if' => 'Add the name of the person you’re sending it to.', 'recipient_email.required_if' => 'Add their email so we can send it.'] + \App\Support\BillingAddress::messages($restaurant));
        $title = null;
        if (preg_match('/^e(\d+)$/', $d['choice'], $m) && isset($exp[(int) $m[1]])) {
            [$title, $pence] = $exp[(int) $m[1]];
        } elseif ($d['choice'] === 'custom' && $restaurant->setting('voucher_custom') && ! empty($d['custom'])) {
            $pence = (int) round($d['custom'] * 100);
        } elseif (ctype_digit($d['choice']) && in_array((int) $d['choice'], $restaurant->voucherAmounts(), true)) {
            $pence = (int) $d['choice'];
        } else {
            return back()->withErrors(['choice' => 'Choose a voucher.'])->withInput();
        }
        $them = $d['for'] === 'them';
        $v = Voucher::start($restaurant);
        $v->fill([
            'title' => $title, 'value_pence' => $pence, 'balance_pence' => $pence, 'status' => 'pending_payment',
            'buyer_name' => $d['buyer_name'], 'buyer_email' => $d['buyer_email'], 'buyer_phone' => $d['phone'],
            'buyer_address' => \App\Support\BillingAddress::columns($d)['address'], 'buyer_town' => \App\Support\BillingAddress::columns($d)['town'], 'buyer_postcode' => \App\Support\BillingAddress::columns($d)['postcode'],
            'recipient_name' => $them ? $d['recipient_name'] : null, 'recipient_email' => $them ? $d['recipient_email'] : null,
            'message' => $d['message'] ?? null, 'send_on' => $them ? ($d['send_on'] ?? null) : null,
            'expires_on' => now()->addMonths(max(6, (int) $restaurant->setting('voucher_months')))->toDateString(), 'paid_by' => 'online',
        ])->save();
        // The website's one checkout: hand back the voucher, for its single payment.
        if ($request->attributes->get('bs_collect')) {
            return $v;
        }
        try {
            return redirect()->away($payments->voucherCheckout($v));
        } catch (\Throwable $e) {
            report($e);
            $v->delete();
            return back()->withErrors(['choice' => 'Sorry, payments aren’t working just now. Please try again shortly.'])->withInput();
        }
    }

    public function show(Request $request, string $token, Payments $payments)
    {
        $v = Voucher::where('token', $token)->with('restaurant')->firstOrFail();
        if ($request->filled('session_id') && $v->status === 'pending_payment' && $v->stripe_session === $request->query('session_id') && $payments->enabled($v->restaurant)) {
            try {
                $payments->markVoucherPaid($payments->stripe($v->restaurant)->checkout->sessions->retrieve($v->stripe_session));
                $v->refresh();
            } catch (\Throwable) {
            }
        }
        return response()->view('public.voucher', ['v' => $v, 'r' => $v->restaurant])->header('X-Robots-Tag', 'noindex')->header('Referrer-Policy', 'no-referrer');
    }
}
