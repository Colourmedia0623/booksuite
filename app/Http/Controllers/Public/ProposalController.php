<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\FunctionBooking;
use App\Models\Restaurant;
use App\Services\Functions;
use App\Services\Payments;
use Illuminate\Http\Request;

/** The client's proposal: what's included, the price, accepting it, and paying the deposit and balance online. */
class ProposalController extends Controller
{
    public function __construct(private Functions $fn) {}

    private function find(Restaurant $r, string $token): FunctionBooking
    {
        $f = FunctionBooking::where('restaurant_id', $r->id)->where('token', $token)->firstOrFail();
        abort_if(in_array($f->status, ['lost'], true), 404);
        return $f->load('items', 'payments', 'space');
    }

    public function show(Request $request, Restaurant $restaurant, string $token)
    {
        $f = $this->find($restaurant, $token);
        if ($request->query('paid') && ($sid = $request->query('session_id')) && app(Payments::class)->enabled()) {
            $p = $f->payments->firstWhere('stripe_session', $sid);
            if ($p && ! $p->paid_at) {
                try {
                    $this->fn->markPaid(app(Payments::class)->stripe()->checkout->sessions->retrieve($sid));
                } catch (\Throwable $e) {
                    report($e);
                }
                $f = $this->find($restaurant, $token);
            }
        }
        return view('public.proposal', ['r' => $restaurant, 'f' => $f, 'online' => $restaurant->connect_ready && app(Payments::class)->enabled()]);
    }

    public function accept(Request $request, Restaurant $restaurant, string $token)
    {
        $f = $this->find($restaurant, $token);
        abort_if(in_array($f->status, ['cancelled', 'completed'], true), 422);
        $d = $request->validate(['name' => 'required|string|max:120', 'agree' => 'accepted']);
        $this->fn->accept($f, $d['name']);
        return redirect()->route('public.proposal', [$restaurant, $token])->with('ok', 'Thank you, it’s booked. ' . ($f->fresh('payments')->payments->whereNull('paid_at')->count() ? 'You can pay below.' : ''));
    }

    public function pay(Restaurant $restaurant, string $token, int $payment)
    {
        $f = $this->find($restaurant, $token);
        abort_unless($f->accepted_at, 422);
        $p = $f->payments->firstWhere('id', $payment);
        abort_unless($p && ! $p->paid_at, 404);
        return redirect()->away($this->fn->checkout($p));
    }
}
