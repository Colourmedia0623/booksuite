<?php

namespace App\Support;

use App\Models\Check;
use App\Models\PosStaff;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * The public till demo: anyone can try a demo business's till without signing up. They're signed in as a
 * staff-only demo user who can reach the till and the kitchen screen and nothing else, and unlock it with a
 * demo PIN. The business is in Stripe test mode, so no real card can be charged. What they ring up is cleared away.
 */
class TillDemo
{
    public const EMAIL = 'till-demo@booksuite.net';
    public const PIN = '1234';
    public const STAFF = 'Alex (demo)';

    /** The demo business with a till and Stripe in test mode. */
    public static function restaurant(): ?Restaurant
    {
        $id = (int) Platform::get('till_demo_id');
        $r = $id ? Restaurant::find($id) : null;
        if ($r && self::fits($r)) {
            return $r;
        }
        return Restaurant::orderBy('id')->get()->first(fn ($x) => DemoReset::has($x) && self::fits($x));
    }

    private static function fits(Restaurant $r): bool
    {
        return $r->allows('pos') && (bool) $r->setting('stripe_test');
    }

    public static function isDemoUser(?User $u): bool
    {
        return $u !== null && strtolower((string) $u->email) === self::EMAIL;
    }

    /** The demo user, a staff member at the demo business only. */
    public static function user(Restaurant $r): User
    {
        $u = User::where('email', self::EMAIL)->first();
        if (! $u) {
            $u = new User(['name' => 'Till demo', 'email' => self::EMAIL]);
            $u->password = Hash::make(Str::random(48));
            $u->forceFill(['email_verified_at' => now()])->save();
        }
        $u->restaurants()->syncWithoutDetaching([$r->id => ['role' => 'staff']]);
        return $u;
    }

    /** The demo staff member the PIN unlocks. */
    public static function staff(Restaurant $r): PosStaff
    {
        $s = PosStaff::where('restaurant_id', $r->id)->where('name', self::STAFF)->first();
        if (! $s) {
            $s = new PosStaff();
            $s->forceFill(['restaurant_id' => $r->id, 'name' => self::STAFF, 'role' => 'staff', 'active' => true, 'till' => true, 'in_tips' => false]);
            $s->setPin(self::PIN);
            $s->save();
        } elseif (! $s->active || ! $s->till) {
            $s->forceFill(['active' => true, 'till' => true])->save();
        }
        return $s;
    }

    /** Bills rung up in the demo, cleared once they're more than $hours old (and every night). */
    public static function clean(int $hours = 3): int
    {
        $r = self::restaurant();
        if (! $r) {
            return 0;
        }
        $s = PosStaff::where('restaurant_id', $r->id)->where('name', self::STAFF)->first();
        if (! $s) {
            return 0;
        }
        $n = 0;
        Check::where('restaurant_id', $r->id)->where('opened_by', $s->id)->where('created_at', '<', now()->subHours($hours))->get()
            ->each(function ($c) use (&$n) {
                try {
                    \Illuminate\Support\Facades\DB::transaction(function () use ($c) {
                        $c->items()->delete();
                        $c->payments()->delete();
                        $c->delete();
                    });
                    $n++;
                } catch (\Throwable $e) {
                    report($e); // something else points at this bill: leave it
                }
            });
        return $n;
    }
}
