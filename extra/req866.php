<?php
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$r = App\Models\Restaurant::find(16);
$s = $r->settings ?? [];
if (array_key_exists('stays_requests', $s) && trim($s['stays_requests']) === trim(App\Models\Restaurant::DEFAULTS['stays_requests'])) { unset($s['stays_requests']); $r->settings = $s; $r->save(); echo "cleared "; }
echo 'selfcatering=' . ($r->selfCatering() ? 'yes' : 'no') . ' first=' . ($r->stayRequestOptions()[0] ?? '-') . "\n";
