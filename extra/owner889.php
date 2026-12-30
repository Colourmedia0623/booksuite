<?php
// Fell & Dale demo: bookings for the demo owner's places (coming up, and a few past stays), and two payouts,
// so the owner pages have something to show. Made-up guests. Safe to run again.
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\{Restaurant, Stay, StayOwnerPayout};
use Carbon\CarbonImmutable;
$r = Restaurant::find(16);
$o = App\Http\Controllers\Public\OwnerPortalController::demoOwner($r, true);
$types = $r->stayTypes()->where('stay_owner_id', $o->id)->with('units')->orderBy('id')->get();
$eng = app(App\Services\StayEngine::class);
Stay::where('restaurant_id', $r->id)->where('notes', 'Demo owner booking')->delete();
StayOwnerPayout::where('stay_owner_id', $o->id)->delete();
$guests = [['Jo Bennett', 2, 0], ['The Harper family', 2, 2], ['Chris Walsh', 2, 0], ['Nadia Shah', 4, 0], ['Rob and Lou', 2, 0], ['The Okafor family', 2, 3], ['Elena Ruiz', 3, 0], ['Matt Doyle', 2, 1]];
$today = CarbonImmutable::createFromFormat('!Y-m-d', $r->wallNow()->format('Y-m-d'), 'UTC');
$pct = $o->commission();
$made = 0; $gi = 0;
$mk = function ($t, CarbonImmutable $a, int $n, string $status) use ($r, &$gi, $guests, $pct, &$made, $today) {
    [$nm, $ad, $ch] = $guests[$gi++ % count($guests)];
    $room = (int) $t->price_pence * $n + ($a->dayOfWeek === 5 ? 4000 : 0);
    $s = new Stay(['stay_type_id' => $t->id, 'stay_unit_id' => $t->units->first()?->id, 'ref' => 'FD' . strtoupper(\Illuminate\Support\Str::random(5)), 'status' => $status, 'source' => 'online',
        'name' => $nm, 'email' => null, 'adults' => min($ad, (int) $t->sleeps), 'children' => max(0, min($ch, (int) $t->sleeps - $ad)), 'arrival' => $a->format('Y-m-d'), 'departure' => $a->addDays($n)->format('Y-m-d'),
        'room_pence' => $room, 'extras_pence' => 0, 'total_pence' => $room, 'deposit_pence' => (int) round($room * .3),
        'paid_pence' => $status === 'checked_out' || $a->lte($today->addDays(42)) ? $room : (int) round($room * .3), 'pay_mode' => 'deposit',
        'commission_pence' => (int) round($room * $pct / 100), 'notes' => 'Demo owner booking']);
    $s->restaurant_id = $r->id;
    $s->token = \Illuminate\Support\Str::random(40);
    $s->save();
    $made++;
};
foreach ($types as $i => $t) {
    // Coming up: two stays on free dates in the next four months.
    $n = max(3, (int) $t->min_nights);
    $from = $today->addDays(6 + $i * 9);
    foreach ([0, 1] as $k) {
        $starts = $eng->freeStarts($t->setRelation('restaurant', $r), $from, $from->addDays(45), $n + $k * 2, 2, 0);
        if (! $starts) { continue; }
        $a = CarbonImmutable::createFromFormat('!Y-m-d', array_key_first($starts), 'UTC');
        $mk($t, $a, $n + $k * 2, 'confirmed');
        $from = $a->addDays($n + $k * 2 + 12);
    }
    // In the past: stays last autumn and in the summer.
    foreach ([[7 + $i * 6, 3 + ($i % 2)], [70 + $i * 5, 4], [150 + $i * 7, 7]] as [$back, $nn]) {
        $mk($t, $today->subDays($back), $nn, 'checked_out');
    }
}
// Paid statements for the last two months.
foreach ([2, 1] as $m) {
    $p0 = $today->subMonths($m)->startOfMonth(); $p1 = $p0->endOfMonth();
    $sum = Stay::where('restaurant_id', $r->id)->whereIn('stay_type_id', $types->pluck('id'))->where('status', 'checked_out')
        ->whereBetween('departure', [$p0->format('Y-m-d'), $p1->format('Y-m-d')])->get()->sum(fn ($s) => $s->room_pence - $s->commission_pence);
    $p = new StayOwnerPayout(['stay_owner_id' => $o->id, 'period_from' => $p0->format('Y-m-d'), 'period_to' => $p1->format('Y-m-d'), 'amount_pence' => max($sum, 48500 + $m * 12000), 'paid_on' => $p1->addDays(10)->format('Y-m-d'), 'note' => 'Bank transfer']);
    $p->restaurant_id = $r->id; $p->save();
}
echo "owner {$o->id} {$o->name}; places " . $types->pluck('name')->implode(', ') . "; bookings $made; link " . $o->portalUrl() . "\n";
