<?php
// Pick up the new English wording and start the AI drafts for every language (the scheduler works through them a batch a minute).
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
// lang/areas.json is refreshed in the repo and deployed with this script.
echo 'ai key set: ' . (config('booksuite.ai.key') ? 'yes' : 'no') . "\n";
$st = App\Support\PhraseAi::state();
echo 'already running: ' . ($st['langs'] ? implode(',', $st['langs']) : 'no') . "\n";
if (config('booksuite.ai.key') && ! $st['langs']) {
    App\Support\PhraseAi::start(['fr', 'es', 'de', 'it', 'nl', 'pl']);
    echo 'started: ' . implode(',', App\Support\PhraseAi::state()['langs']) . "\n";
}
