<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('booksuite:tick')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('booksuite:health')->dailyAt('07:40');
