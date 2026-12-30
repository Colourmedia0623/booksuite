<?php

namespace App\Http\Controllers;

use App\Models\FunctionBooking;
use App\Models\FunctionGuest;
use App\Models\FunctionItem;
use App\Models\FunctionPayment;
use App\Support\DemoReset;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * /demo/wedding: a couple's wedding account to look round. Each visitor gets their own copy of a demo wedding (status
 * "demo", so it's in no list, calendar or clash check), to change as they like. Nothing is paid and no message is
 * sent from a copy, and copies go after two days.
 */
class WeddingDemoController extends Controller
{
    public function start(Request $request)
    {
        // On BookSuite's own address, where the couple's pages live (and this visitor's copy is remembered).
        $app = rtrim((string) config('booksuite.app_url'), '/');
        if ($app && $request->getSchemeAndHttpHost() !== $app) {
            return redirect()->away($app . '/demo/wedding');
        }
        $mine = FunctionBooking::where('status', 'demo')->find((int) $request->session()->get('demo_wedding'));
        if ($mine && $mine->restaurant) {
            return redirect()->route('public.proposal', [$mine->restaurant, $mine->token]);
        }
        $from = FunctionBooking::where('type', 'wedding')->where('status', 'confirmed')->whereNotNull('accepted_at')->with('restaurant')->orderBy('id')->get()
            ->first(fn ($f) => $f->restaurant && $f->restaurant->allows('weddings') && (DemoReset::has($f->restaurant) || $f->restaurant->setting('stripe_test')));
        abort_unless($from, 404);
        $this->tidy();
        $c = $from->replicate();
        $c->restaurant_id = $from->restaurant_id;
        $c->token = Str::random(40);
        $c->ref = 'DEMO-' . strtoupper(Str::random(6));
        $c->status = 'demo';
        $c->email = 'demo@example.com';
        $c->guest_id = null;
        $c->enquiry_id = null;
        $c->site_slug = null;
        $c->save();
        foreach (FunctionItem::where('function_booking_id', $from->id)->get() as $x) { $y = $x->replicate(); $y->function_booking_id = $c->id; $y->save(); }
        foreach (FunctionPayment::where('function_booking_id', $from->id)->get() as $x) { $y = $x->replicate(); $y->function_booking_id = $c->id; $y->stripe_session = null; $y->save(); }
        foreach (FunctionGuest::where('function_booking_id', $from->id)->get() as $x) { $y = $x->replicate(); $y->function_booking_id = $c->id; $y->save(); }
        $request->session()->put('demo_wedding', $c->id);
        return redirect()->route('public.proposal', [$from->restaurant, $c->token]);
    }

    /** Copies older than two days go (a few at a time). */
    private function tidy(): void
    {
        foreach (FunctionBooking::where('status', 'demo')->where('created_at', '<', now()->subDays(2))->limit(40)->pluck('id') as $id) {
            FunctionGuest::where('function_booking_id', $id)->delete();
            FunctionItem::where('function_booking_id', $id)->delete();
            FunctionPayment::where('function_booking_id', $id)->delete();
            FunctionBooking::whereKey($id)->delete();
        }
    }
}
