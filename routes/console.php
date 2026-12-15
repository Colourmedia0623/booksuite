<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('booksuite:tick')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('booksuite:health')->dailyAt('07:40');
Schedule::command('booksuite:function-reminders')->dailyAt('09:20');
