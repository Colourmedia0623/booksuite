<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('booksuite:tick')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('booksuite:health')->dailyAt('07:40');
Schedule::command('booksuite:function-reminders')->dailyAt('09:20');

// The public till demo: clear what visitors rang up, after 3 hours and every night.
Schedule::call(fn () => \App\Support\TillDemo::clean(3))->hourly()->name('till-demo-clean')->withoutOverlapping();
Schedule::call(fn () => \App\Support\TillDemo::clean(0))->dailyAt('03:10')->name('till-demo-night');
// Leisure bookings held while the guest pays: let the time go if they never did.
Schedule::call(fn () => app(\App\Services\Payments::class)->releaseLeisureHolds())->everyFiveMinutes()->name('leisure-holds')->withoutOverlapping();

// Channel manager (Channex): changes go out every minute; bookings are fetched as a backstop to the webhook; each night the newest night of the 500-day window is added.
Schedule::call(function () {
    if (\App\Support\Channex::ready()) {
        $sync = app(\App\Services\ChannexSync::class);
        $sync->flush();
        $sync->pull();
    }
})->everyMinute()->name('channex')->withoutOverlapping(5);
Schedule::call(function () {
    if (! \App\Support\Channex::ready()) {
        return;
    }
    $sync = app(\App\Services\ChannexSync::class);
    // Only the night that has just come into the 500-day window is new; it goes with the minute-by-minute updates.
    foreach (\App\Models\Restaurant::all()->filter(fn ($r) => \App\Support\Channex::on($r) && \App\Support\Channex::propertyId($r)) as $r) {
        $sync->setup($r);
        $last = \Carbon\CarbonImmutable::now($r->timezone ?: 'Europe/London')->startOfDay()->addDays(\App\Services\ChannexSync::DAYS - 1);
        \App\Support\ChannexDirty::mark($r->id, null, $last, $last);
        sleep(2);
    }
})->dailyAt('03:25')->name('channex-night')->withoutOverlapping(60);

// Translating missing wording with AI, when admin has started it from Languages & wording.
Schedule::call(fn () => \App\Support\PhraseAi::work(50))->everyMinute()->name('phrase-ai')->withoutOverlapping(10)
    ->when(fn () => (bool) \App\Support\PhraseAi::state()['langs']);
