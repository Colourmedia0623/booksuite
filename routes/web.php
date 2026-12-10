<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\App\BillingController;
use App\Http\Controllers\App\DiaryController;
use App\Http\Controllers\App\FloorController;
use App\Http\Controllers\App\GuestController;
use App\Http\Controllers\App\SettingsController;
use App\Http\Controllers\App\TeamController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Public\BookController;
use App\Http\Controllers\Public\SiteController;
use App\Http\Controllers\StripeWebhookController;
use Illuminate\Support\Facades\Route;

/* Marketing site */
Route::get('/', [SiteController::class, 'home'])->name('home');
Route::get('/pricing', [SiteController::class, 'pricing'])->name('pricing');
Route::get('/privacy', [SiteController::class, 'privacy'])->name('privacy');
Route::get('/terms', [SiteController::class, 'terms'])->name('terms');

/* Accounts */
Route::middleware('guest')->group(function () {
    Route::get('/signup', [AuthController::class, 'signupForm'])->name('signup');
    Route::post('/signup', [AuthController::class, 'signup'])->middleware('throttle:6,10');
    Route::get('/login', [AuthController::class, 'loginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,5');
    Route::get('/forgot', [AuthController::class, 'forgotForm'])->name('password.request');
    Route::post('/forgot', [AuthController::class, 'forgot'])->middleware('throttle:5,10')->name('password.email');
    Route::get('/reset/{token}', [AuthController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset', [AuthController::class, 'reset'])->name('password.update');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

/* Diners: booking page (also shown inside the website widget), manage a booking */
Route::get('/r/{restaurant}', [BookController::class, 'page'])->name('public.book');
Route::get('/r/{restaurant}/embed', [BookController::class, 'embed'])->name('public.embed');
Route::get('/r/{restaurant}/slots', [BookController::class, 'slots'])->middleware('throttle:120,1')->name('public.slots');
Route::post('/r/{restaurant}/book', [BookController::class, 'book'])->middleware('throttle:10,10')->name('public.create');
Route::get('/b/{token}', [BookController::class, 'manage'])->name('public.manage');
Route::post('/b/{token}', [BookController::class, 'manageAction'])->middleware('throttle:20,10');
Route::get('/widget.js', [BookController::class, 'widgetJs'])->name('widget.js');

/* Stripe */
Route::post('/stripe/webhook', [StripeWebhookController::class, 'handleWebhook'])->name('cashier.webhook');
Route::post('/ses/events', \App\Http\Controllers\SesEventsController::class)->name('ses.events');

/* Restaurant app */
Route::middleware('auth')->group(function () {
    Route::get('/app', [DiaryController::class, 'pick'])->name('app');
    Route::get('/app/new', [SettingsController::class, 'newRestaurant'])->name('app.new');
    Route::post('/app/new', [SettingsController::class, 'createRestaurant']);

    Route::prefix('/app/{restaurant}')->middleware('member')->name('app.')->group(function () {
        Route::get('/', [DiaryController::class, 'today'])->name('home');
        Route::get('/diary', [DiaryController::class, 'diary'])->name('diary');
        Route::get('/diary/feed', [DiaryController::class, 'feed'])->name('diary.feed');
        Route::post('/bookings', [DiaryController::class, 'store'])->name('bookings.store');
        Route::get('/bookings/{booking}', [DiaryController::class, 'show'])->name('bookings.show');
        Route::post('/bookings/{booking}', [DiaryController::class, 'update'])->name('bookings.update');
        Route::post('/bookings/{booking}/status', [DiaryController::class, 'status'])->name('bookings.status');
        Route::get('/availability', [DiaryController::class, 'availability'])->name('availability');

        Route::get('/floor', [FloorController::class, 'live'])->name('floor');
        Route::get('/floor/edit', [FloorController::class, 'edit'])->middleware('role:manager')->name('floor.edit');
        Route::post('/floor/save', [FloorController::class, 'save'])->middleware('role:manager')->name('floor.save');
        Route::post('/floor/combos', [FloorController::class, 'addCombo'])->middleware('role:manager')->name('floor.combos');
        Route::post('/floor/combos/{combo}/delete', [FloorController::class, 'deleteCombo'])->middleware('role:manager')->name('floor.combos.delete');

        Route::get('/guests', [GuestController::class, 'index'])->name('guests');
        Route::get('/guests/export', [GuestController::class, 'export'])->middleware('role:manager')->name('guests.export');
        Route::get('/guests/{guest}', [GuestController::class, 'show'])->name('guests.show');
        Route::post('/guests/{guest}', [GuestController::class, 'update'])->name('guests.update');

        Route::middleware('role:manager')->group(function () {
            Route::get('/settings', [SettingsController::class, 'general'])->name('settings');
            Route::post('/settings', [SettingsController::class, 'saveGeneral']);
            Route::get('/settings/hours', [SettingsController::class, 'hours'])->name('settings.hours');
            Route::post('/settings/hours', [SettingsController::class, 'saveHours']);
            Route::post('/settings/closures', [SettingsController::class, 'addClosure'])->name('settings.closures');
            Route::post('/settings/closures/{closure}/delete', [SettingsController::class, 'deleteClosure'])->name('settings.closures.delete');
            Route::get('/settings/rules', [SettingsController::class, 'rules'])->name('settings.rules');
            Route::post('/settings/rules', [SettingsController::class, 'saveRules']);
            Route::get('/settings/widget', [SettingsController::class, 'widget'])->name('settings.widget');
            Route::post('/settings/widget', [SettingsController::class, 'saveWidget']);
            Route::get('/settings/deposits', [SettingsController::class, 'deposits'])->name('settings.deposits');
            Route::post('/settings/deposits/connect', [SettingsController::class, 'connect'])->name('settings.connect');
            Route::post('/settings/deposits/dashboard', [SettingsController::class, 'stripeDashboard'])->name('settings.stripe');
            Route::get('/team', [TeamController::class, 'index'])->name('team');
            Route::post('/team', [TeamController::class, 'invite'])->middleware('throttle:20,10');
            Route::post('/team/{user}/role', [TeamController::class, 'role'])->name('team.role');
            Route::post('/team/{user}/remove', [TeamController::class, 'remove'])->name('team.remove');
        });
        Route::middleware('role:owner')->group(function () {
            Route::get('/billing', [BillingController::class, 'index'])->name('billing');
            Route::post('/billing/checkout', [BillingController::class, 'checkout'])->name('billing.checkout');
            Route::post('/billing/portal', [BillingController::class, 'portal'])->name('billing.portal');
        });
    });

    Route::middleware('admin')->prefix('/admin')->name('admin.')->group(function () {
        Route::get('/', [AdminController::class, 'index'])->name('index');
        Route::post('/restaurants/{restaurant}/comp', [AdminController::class, 'comp'])->name('comp');
        Route::get('/stripe', [\App\Http\Controllers\Admin\StripeController::class, 'show'])->name('stripe');
        Route::post('/stripe/keys', [\App\Http\Controllers\Admin\StripeController::class, 'saveKeys'])->name('stripe.keys');
        Route::post('/stripe/products', [\App\Http\Controllers\Admin\StripeController::class, 'createProducts'])->name('stripe.products');
        Route::post('/stripe/webhook', [\App\Http\Controllers\Admin\StripeController::class, 'createWebhook'])->name('stripe.webhook');
    });
});
