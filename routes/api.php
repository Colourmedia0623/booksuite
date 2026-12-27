<?php

use App\Http\Controllers\Api\AppController;
use App\Http\Controllers\App\DiaryController;
use App\Http\Controllers\App\OrderController;
use Illuminate\Support\Facades\Route;

/*
| The BookSuite staff app (Android and iPhone), at /api/v1. Signed in with a bearer token, not a browser session.
| Bookings and orders go through the same code as the website, so both always behave the same.
*/
Route::post('/login', [AppController::class, 'login'])->middleware('throttle:10,10,4559cac0');

Route::middleware(['app.auth', 'throttle:240,1,f860abbf'])->group(function () {
    Route::get('/me', [AppController::class, 'me']);
    Route::post('/logout', [AppController::class, 'logout']);
    Route::post('/push', [AppController::class, 'push']);
    Route::post('/web-link', [AppController::class, 'webLink'])->middleware('throttle:30,1,d5818890');

    Route::prefix('/venues/{restaurant}')->middleware('app.venue')->group(function () {
        Route::get('/summary', [AppController::class, 'summary']);
        Route::get('/bookings', [DiaryController::class, 'feed']);
        Route::post('/bookings', [DiaryController::class, 'store']);
        Route::get('/bookings/{booking}', [AppController::class, 'booking'])->whereNumber('booking');
        Route::post('/bookings/{booking}/status', [DiaryController::class, 'status'])->whereNumber('booking');
        Route::get('/availability', [DiaryController::class, 'availability']);
        Route::get('/tables', [AppController::class, 'tables']);
        Route::get('/orders', [OrderController::class, 'feed'])->middleware('app.venue:ordering');
        Route::post('/orders/{order}/status', [OrderController::class, 'status'])->middleware('app.venue:ordering')->whereNumber('order');
    });
});
