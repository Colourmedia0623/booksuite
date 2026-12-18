<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Check;
use App\Services\Payments;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** /p/{token}: a guest pays their till bill on their phone, and can add a tip. */
class BillController extends Controller
{
    private function bill(string $token): Check
    {
        $c = strlen($token) >= 24 ? Check::where('pay_token', $token)->with(['items', 'payments', 'restaurant', 'table'])->first() : null;
        abort_unless($c, 404);
        return $c;
    }

    public function show(Request $request, string $token, Payments $payments)
    {
        $c = $this->bill($token);
        if ($request->filled('session_id') && $c->status === 'open' && $payments->enabled($c->restaurant)) {
            try {
                $s = $payments->stripe($c->restaurant)->checkout->sessions->retrieve($request->query('session_id'));
                if ((int) ($s->metadata['check_id'] ?? 0) === $c->id) {
                    $payments->markBillPaid($s);
                    $c = $this->bill($token);
                }
            } catch (\Throwable) {
            }
        }
        $r = $c->restaurant;
        return response()->view('public.bill', ['c' => $c, 'r' => $r, 'open' => $r->takesOrderPayments(), 'presets' => $r->tipList('tips_presets') ?: [10, 12.5, 15],
            'justPaid' => $request->filled('session_id') && $c->status === 'paid'])->header('X-Robots-Tag', 'noindex')->header('Referrer-Policy', 'no-referrer');
    }

    public function pay(Request $request, string $token, Payments $payments)
    {
        $c = $this->bill($token);
        abort_unless($c->status === 'open' && $c->due() > 0 && $c->restaurant->takesOrderPayments(), 403, 'This bill can’t be paid here.');
        $d = $request->validate(['tip' => 'nullable|numeric|min:0|max:1000']);
        $tip = (int) round(((float) ($d['tip'] ?? 0)) * 100);
        if ($tip > max(10000, $c->due())) {
            throw ValidationException::withMessages(['tip' => 'That tip looks too big. Please check it.']);
        }
        try {
            return redirect()->away($payments->billCheckout($c, $tip, route('public.bill', $token)));
        } catch (\Throwable $e) {
            report($e);
            throw ValidationException::withMessages(['tip' => 'Card payments aren’t working just now. Please ask the team.']);
        }
    }
}
