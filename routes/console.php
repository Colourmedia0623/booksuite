<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('booksuite:tick')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('booksuite:health')->dailyAt('07:40');
Schedule::command('booksuite:function-reminders')->dailyAt('09:20');

// The public till demo: clear what visitors rang up, after 3 hours and every night.
Schedule::call(fn () => \App\Support\TillDemo::clean(3))->hourly()->name('till-demo-clean')->withoutOverlapping();
Schedule::call(fn () => \App\Support\TillDemo::clean(0))->dailyAt('03:10')->name('till-demo-night');
