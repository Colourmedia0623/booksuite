<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('booksuite:tick')->everyFifteenMinutes()->withoutOverlapping();
