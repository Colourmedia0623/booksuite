<?php
// Tries the one checkout end to end for the bakery demo: a table and a collection order paid on collection,
// with made-up guest details. Prints what was made, then deletes it all again.
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config(['session.driver' => 'array', 'mail.default' => 'array']);

$r = App\Models\Restaurant::where('slug', 'larkrise-bakery')->firstOrFail();
$item = App\Models\MenuItem::whereHas('menu', fn ($q) => $q->where('restaurant_id', $r->id)->where('kind', '!=', 'products'))->where('available', true)->first()
    ?? App\Models\MenuItem::whereHas('menu', fn ($q) => $q->where('restaurant_id', $r->id))->first();
$days = $r->orderDays('collection');
$day = array_key_first($days);
$time = $days[$day][0] ?? null;
echo "item {$item?->id} {$item?->name}; collect $day $time; payments " . ($r->takesOrderPayments() ? 'on' : 'off') . "\n";

// A free table time.
$avail = new App\Services\Availability($r);
$slot = null;
foreach ([1, 2, 3] as $add) {
    $date = now($r->timezone ?? 'Europe/London')->addDays($add)->format('Y-m-d');
    foreach ($avail->slots($date, 2)['slots'] as $s) {
        if ($s['ok']) { $slot = [$date, substr($s['time'], 0, 5)]; break 2; }
    }
}
echo 'table ' . json_encode($slot) . "\n";

$before = ['b' => App\Models\Booking::max('id'), 'o' => App\Models\Order::max('id'), 'g' => App\Models\Guest::max('id')];
$req = Illuminate\Http\Request::create('/r/larkrise-bakery/site/checkout', 'POST', [], [], [], ['HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => 'application/json'], json_encode([
    'first_name' => 'Test', 'last_name' => 'Checkout', 'email' => 'checkout-test@example.com', 'phone' => '07700900000',
    'order_type' => 'collection', 'order_date' => $day, 'order_time' => $time, 'order_notes' => 'test', 'pay' => 'later',
    'table_notes' => 'test', 'agree' => true, 'marketing' => false,
    'cart' => [['id' => $item->id, 'qty' => 1, 'opts' => [], 'notes' => '']],
]));
$req->setLaravelSession($app['session.store']);
$app->instance('request', $req);
$co = app(App\Http\Controllers\Public\CheckoutController::class);
if ($slot) { $co->setTable($r, $slot[0], $slot[1], 2); }
try {
    $res = $co->place($req, $r);
    echo 'answer ' . $res->getStatusCode() . ' ' . json_encode($res->getData(true)) . "\n";
} catch (Illuminate\Validation\ValidationException $e) {
    echo 'invalid: ' . json_encode($e->errors()) . "\n";
} catch (Throwable $e) {
    echo 'ERROR ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine() . "\n";
}
$bs = App\Models\Booking::where('id', '>', (int) $before['b'])->where('restaurant_id', $r->id)->get();
$os = App\Models\Order::where('id', '>', (int) $before['o'])->where('restaurant_id', $r->id)->get();
foreach ($bs as $b) { echo "booking {$b->id} {$b->status} {$b->starts_at} party {$b->party} {$b->name}\n"; }
foreach ($os as $o) { echo "order {$o->id} {$o->status} {$o->type} paid {$o->paid} total {$o->total_pence} {$o->name}\n"; }
echo 'done list ' . json_encode(session($co->doneKey($r))) . "\n";
// Clean up: the test booking, order and guest.
foreach ($os as $o) { $o->items()->delete(); $o->delete(); }
foreach ($bs as $b) { $b->delete(); }
App\Models\Guest::where('id', '>', (int) $before['g'])->where('email', 'checkout-test@example.com')->delete();
echo "cleaned\n";
