<?php
// Fell & Dale demo: key safes, a sample rental agreement, gap-night and busy-date pricing, and jobs for the demo owner.
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$r = App\Models\Restaurant::find(16);
$r->stayTypes()->update(['key_safe' => true]);
$r->settings = array_merge($r->settings ?? [], [
    'lets_agreement' => "Example rental agreement for this demo.\n\n1. The booking is for the guests named, up to the number the property sleeps.\n2. Check-in is from the time shown and check-out by the time shown. Please leave the property as you found it.\n3. Dogs only where the property welcomes them, and never on beds or furniture.\n4. No smoking indoors. Please respect the neighbours: quiet after 10pm.\n5. Any damage beyond normal wear may be taken from the damage deposit.\n6. Cancellations follow the terms you accepted when booking.",
    'lets_gap_pct' => 10, 'lets_busy_pct' => 10, 'lets_busy_at' => 80,
]);
$r->save();
$o = App\Models\StayOwner::where('restaurant_id', $r->id)->where('email', 'demo-owner@booksuite.net')->first();
App\Models\StayJob::where('restaurant_id', $r->id)->delete();
if ($o) {
    $types = $r->stayTypes()->where('stay_owner_id', $o->id)->orderBy('id')->get();
    foreach ([[0, 'Gate latch sticking', 'The front gate doesn’t close properly; it needs a new latch before the next guests.', 'soon', 'doing', 'Joiner booked for Monday.'],
              [1, 'Check the gutters', 'After the storm, worth checking the gutters at the back.', 'when', 'open', null],
              [0, 'Replace the toaster', 'Guests said the toaster only toasts one side.', 'soon', 'done', 'New toaster in, 12 Dec.']] as [$i, $t, $b, $u, $st, $rep]) {
        if (! isset($types[$i])) continue;
        $j = new App\Models\StayJob(['stay_type_id' => $types[$i]->id, 'stay_owner_id' => $o->id, 'title' => $t, 'body' => $b, 'urgency' => $u, 'status' => $st, 'reply' => $rep, 'done_at' => $st === 'done' ? now()->subDays(18) : null]);
        $j->restaurant_id = $r->id; $j->save();
    }
}
echo "ops demo: key safes on, agreement set, jobs " . App\Models\StayJob::where('restaurant_id', $r->id)->count() . "\n";
