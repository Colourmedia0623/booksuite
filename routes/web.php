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
foreach (SiteController::PAGES as $page) {
    Route::get('/' . $page, [SiteController::class, 'page'])->name($page);
}
Route::get('/features/{feature}', [SiteController::class, 'feature'])->where('feature', '[a-z0-9-]+')->name('feature');
Route::post('/contact', [SiteController::class, 'contact'])->middleware('throttle:5,10')->name('contact.send');
Route::get('/sitemap.xml', [SiteController::class, 'sitemap']);
Route::get('/robots.txt', [SiteController::class, 'robots']);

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
Route::get('/b/{token}/food', [\App\Http\Controllers\PreorderController::class, 'edit'])->name('public.preorder');
Route::post('/b/{token}/food', [\App\Http\Controllers\PreorderController::class, 'save'])->middleware('throttle:30,10');
Route::get('/r/{restaurant}/waitlist', [\App\Http\Controllers\Public\WaitlistController::class, 'form'])->name('public.waitlist');
Route::post('/r/{restaurant}/waitlist', [\App\Http\Controllers\Public\WaitlistController::class, 'store'])->middleware('throttle:10,10')->name('public.waitlist.store');
Route::get('/r/{restaurant}/order', [\App\Http\Controllers\Public\OrderController::class, 'collection'])->name('public.order');
Route::post('/r/{restaurant}/order', [\App\Http\Controllers\Public\OrderController::class, 'place'])->middleware('throttle:20,10')->name('public.order.place');
Route::get('/t/{code}', [\App\Http\Controllers\Public\OrderController::class, 'table'])->name('public.order.table');
Route::get('/o/{token}', [\App\Http\Controllers\Public\OrderController::class, 'status'])->name('public.order.status');
Route::get('/s/{token}/wall', [\App\Http\Controllers\Public\BoardController::class, 'wall'])->name('public.board.wall');
Route::get('/s/{token}/{n}', [\App\Http\Controllers\Public\BoardController::class, 'show'])->whereNumber('n')->name('public.board');
Route::get('/s/{token}/{n}/v', [\App\Http\Controllers\Public\BoardController::class, 'ping'])->whereNumber('n')->middleware('throttle:120,1')->name('public.board.ping');
Route::get('/r/{restaurant}/tip', [\App\Http\Controllers\Public\TipController::class, 'show'])->name('public.tip');
Route::post('/r/{restaurant}/tip', [\App\Http\Controllers\Public\TipController::class, 'store'])->middleware('throttle:20,10')->name('public.tip.store');
Route::get('/r/{restaurant}/tip/{token}', [\App\Http\Controllers\Public\TipController::class, 'done'])->name('public.tip.done');
Route::get('/p/{token}', [\App\Http\Controllers\Public\BillController::class, 'show'])->name('public.bill');
Route::post('/p/{token}', [\App\Http\Controllers\Public\BillController::class, 'pay'])->middleware('throttle:20,10')->name('public.bill.pay');
Route::get('/offline', [\App\Http\Controllers\Public\OfflineController::class, 'page'])->name('offline');
Route::get('/install/{slug}.webmanifest', [\App\Http\Controllers\Public\OfflineController::class, 'manifest'])->name('offline.manifest');
Route::get('/k/{token}/manifest.webmanifest', [\App\Http\Controllers\Public\OfflineController::class, 'kiosk'])->name('public.kiosk.manifest');
Route::post('/k/{token}/sync', [\App\Http\Controllers\Public\KioskController::class, 'sync'])->middleware('throttle:20,10')->name('public.kiosk.sync');
Route::get('/k/{token}', [\App\Http\Controllers\Public\KioskController::class, 'show'])->name('public.kiosk');
Route::post('/k/{token}/order', [\App\Http\Controllers\Public\KioskController::class, 'place'])->middleware('throttle:60,10')->name('public.kiosk.place');
Route::get('/k/{token}/screen', [\App\Http\Controllers\Public\KioskController::class, 'screen'])->name('public.kiosk.screen');
Route::get('/k/{token}/o/{order}', [\App\Http\Controllers\Public\KioskController::class, 'done'])->name('public.kiosk.done');
Route::post('/k/{token}/o/{order}/counter', [\App\Http\Controllers\Public\KioskController::class, 'counter'])->middleware('throttle:30,10')->name('public.kiosk.counter');
Route::get('/r/{restaurant}/info/{page}', [\App\Http\Controllers\Public\LegalController::class, 'show'])->whereIn('page', ['privacy', 'terms'])->name('public.legal');
Route::get('/u/{guest}', [\App\Http\Controllers\Public\LegalController::class, 'unsubscribe'])->middleware('signed')->name('public.unsubscribe');
Route::post('/u/{guest}', [\App\Http\Controllers\Public\LegalController::class, 'unsubscribe'])->middleware('signed');
Route::get('/r/{restaurant}/groups', [\App\Http\Controllers\Public\EnquiryController::class, 'form'])->name('public.groups');
Route::post('/r/{restaurant}/groups', [\App\Http\Controllers\Public\EnquiryController::class, 'send'])->middleware('throttle:5,10')->name('public.groups.send');
Route::get('/r/{restaurant}/vouchers', [\App\Http\Controllers\Public\VoucherController::class, 'form'])->name('public.vouchers');
Route::post('/r/{restaurant}/vouchers', [\App\Http\Controllers\Public\VoucherController::class, 'buy'])->middleware('throttle:10,10')->name('public.vouchers.buy');
Route::get('/v/{token}', [\App\Http\Controllers\Public\VoucherController::class, 'show'])->name('public.voucher');
Route::get('/m/{print}', [\App\Http\Controllers\App\MenuPrintController::class, 'shared'])->middleware('signed')->name('public.menu.print');
Route::get('/r/{restaurant}/menu', [\App\Http\Controllers\Public\MenuController::class, 'show'])->name('public.menu');
Route::get('/r/{restaurant}/events', [\App\Http\Controllers\Public\EventController::class, 'index'])->name('public.events');
Route::get('/r/{restaurant}/events/{event}', [\App\Http\Controllers\Public\EventController::class, 'show'])->name('public.event');
Route::post('/r/{restaurant}/events/{event}', [\App\Http\Controllers\Public\EventController::class, 'book'])->middleware('throttle:10,10')->name('public.event.book');
Route::post('/b/{token}', [BookController::class, 'manageAction'])->middleware('throttle:20,10');
Route::get('/widget.js', [BookController::class, 'widgetJs'])->name('widget.js');

/* Stripe */
Route::post('/stripe/webhook', [StripeWebhookController::class, 'handleWebhook'])->name('cashier.webhook');
Route::post('/ses/events', \App\Http\Controllers\SesEventsController::class)->name('ses.events');
Route::post('/sms/inbound', \App\Http\Controllers\SmsInboundController::class)->middleware('throttle:120,1')->name('sms.inbound');

/* Restaurant app */
Route::middleware('auth')->group(function () {
    Route::get('/app', [DiaryController::class, 'pick'])->name('app');
    Route::get('/app/new', [SettingsController::class, 'newRestaurant'])->name('app.new');
    // Restaurant groups (chains): every site at a glance.
    Route::post('/group', [\App\Http\Controllers\App\SiteGroupController::class, 'create'])->name('group.create');
    Route::get('/group/{group}', [\App\Http\Controllers\App\SiteGroupController::class, 'show'])->name('group.show');
    Route::post('/group/{group}', [\App\Http\Controllers\App\SiteGroupController::class, 'rename'])->name('group.rename');
    Route::get('/group/{group}/reports', [\App\Http\Controllers\App\SiteGroupController::class, 'reports'])->name('group.reports');
    Route::get('/group/{group}/sites', [\App\Http\Controllers\App\SiteGroupController::class, 'sites'])->name('group.sites');
    Route::post('/group/{group}/sites', [\App\Http\Controllers\App\SiteGroupController::class, 'addSite'])->name('group.sites.add');
    Route::post('/group/{group}/sites/attach', [\App\Http\Controllers\App\SiteGroupController::class, 'attach'])->name('group.sites.attach');
    Route::post('/group/{group}/sites/{restaurant}/remove', [\App\Http\Controllers\App\SiteGroupController::class, 'detach'])->name('group.sites.remove');
    Route::get('/group/{group}/menus', [\App\Http\Controllers\App\SiteGroupController::class, 'menus'])->name('group.menus');
    Route::post('/group/{group}/menus', [\App\Http\Controllers\App\SiteGroupController::class, 'copyMenu'])->name('group.menus.copy');
    Route::get('/group/{group}/team', [\App\Http\Controllers\App\SiteGroupController::class, 'team'])->name('group.team');
    Route::post('/group/{group}/team', [\App\Http\Controllers\App\SiteGroupController::class, 'invite'])->middleware('throttle:20,10')->name('group.team.invite');
    Route::post('/group/{group}/team/{user}', [\App\Http\Controllers\App\SiteGroupController::class, 'role'])->name('group.team.role');
    Route::post('/app/new', [SettingsController::class, 'createRestaurant']);

    Route::prefix('/app/{restaurant}')->middleware('member')->name('app.')->group(function () {
        Route::get('/', [DiaryController::class, 'today'])->name('home');
        Route::get('/diary', [DiaryController::class, 'diary'])->name('diary');
        Route::get('/diary/print', [DiaryController::class, 'print'])->name('diary.print');
        Route::get('/waitlist', [\App\Http\Controllers\App\WaitlistController::class, 'index'])->middleware('feature:waitlist')->name('waitlist');
        Route::post('/waitlist', [\App\Http\Controllers\App\WaitlistController::class, 'store'])->middleware('feature:waitlist')->name('waitlist.store');
        Route::post('/waitlist/{entry}', [\App\Http\Controllers\App\WaitlistController::class, 'update'])->middleware('feature:waitlist')->name('waitlist.update');
        Route::get('/events', [\App\Http\Controllers\App\EventController::class, 'index'])->middleware('feature:events')->name('events');
        Route::get('/events/new', [\App\Http\Controllers\App\EventController::class, 'create'])->middleware(['feature:events', 'role:manager'])->name('events.create');
        Route::post('/events', [\App\Http\Controllers\App\EventController::class, 'store'])->middleware(['feature:events', 'role:manager'])->name('events.store');
        Route::get('/events/{event}', [\App\Http\Controllers\App\EventController::class, 'edit'])->middleware('feature:events')->name('events.edit');
        Route::post('/events/{event}', [\App\Http\Controllers\App\EventController::class, 'update'])->middleware(['feature:events', 'role:manager'])->name('events.update');
        Route::post('/events/{event}/delete', [\App\Http\Controllers\App\EventController::class, 'destroy'])->middleware(['feature:events', 'role:manager'])->name('events.destroy');
        Route::get('/reports', [\App\Http\Controllers\App\ReportsController::class, 'index'])->middleware('feature:reports')->name('reports');
        Route::middleware(['feature:stock', 'role:manager'])->group(function () {
            Route::get('/stock', [\App\Http\Controllers\App\StockController::class, 'index'])->name('stock');
            Route::get('/stock/new', [\App\Http\Controllers\App\StockController::class, 'create'])->name('stock.new');
            Route::post('/stock', [\App\Http\Controllers\App\StockController::class, 'save'])->name('stock.store');
            Route::get('/stock/delivery', [\App\Http\Controllers\App\StockController::class, 'deliveryForm'])->name('stock.delivery');
            Route::post('/stock/delivery', [\App\Http\Controllers\App\StockController::class, 'delivery'])->name('stock.delivery.save');
            Route::get('/stock/history', [\App\Http\Controllers\App\StockController::class, 'moves'])->name('stock.moves');
            Route::get('/stock/counts', [\App\Http\Controllers\App\StockController::class, 'counts'])->name('stock.counts');
            Route::post('/stock/counts', [\App\Http\Controllers\App\StockController::class, 'startCount'])->name('stock.counts.start');
            Route::get('/stock/counts/{count}', [\App\Http\Controllers\App\StockController::class, 'count'])->name('stock.count');
            Route::post('/stock/counts/{count}', [\App\Http\Controllers\App\StockController::class, 'saveCount'])->name('stock.count.save');
            Route::get('/stock/suppliers', [\App\Http\Controllers\App\StockController::class, 'suppliers'])->name('stock.suppliers');
            Route::post('/stock/suppliers', [\App\Http\Controllers\App\StockController::class, 'saveSupplier'])->name('stock.suppliers.store');
            Route::post('/stock/suppliers/{supplier}', [\App\Http\Controllers\App\StockController::class, 'saveSupplier'])->name('stock.suppliers.update');
            Route::get('/stock/orders', [\App\Http\Controllers\App\StockController::class, 'orders'])->name('stock.orders');
            Route::post('/stock/orders', [\App\Http\Controllers\App\StockController::class, 'newOrder'])->name('stock.orders.new');
            Route::get('/stock/orders/{po}', [\App\Http\Controllers\App\StockController::class, 'order'])->name('stock.order');
            Route::post('/stock/orders/{po}', [\App\Http\Controllers\App\StockController::class, 'saveOrder'])->name('stock.order.save');
            Route::get('/stock/reports', [\App\Http\Controllers\App\StockController::class, 'report'])->name('stock.report');
            Route::post('/stock/recipe/{item}', [\App\Http\Controllers\App\StockController::class, 'saveRecipe'])->name('stock.recipe');
            Route::get('/stock/{item}', [\App\Http\Controllers\App\StockController::class, 'show'])->name('stock.item');
            Route::post('/stock/{item}', [\App\Http\Controllers\App\StockController::class, 'save'])->name('stock.update');
            Route::post('/stock/{item}/adjust', [\App\Http\Controllers\App\StockController::class, 'adjust'])->name('stock.adjust');
        });
        Route::middleware(['feature:pos', 'role:manager'])->group(function () {
            Route::get('/tills', [\App\Http\Controllers\App\TillsController::class, 'index'])->name('tills');
            Route::post('/tills', [\App\Http\Controllers\App\TillsController::class, 'store'])->name('tills.store');
            Route::post('/tills/{till}', [\App\Http\Controllers\App\TillsController::class, 'update'])->name('tills.update');
            Route::get('/tills/{till}/cash-up', [\App\Http\Controllers\App\TillsController::class, 'cashup'])->name('tills.cashup');
            Route::post('/tills/{till}/cash-up', [\App\Http\Controllers\App\TillsController::class, 'close'])->name('tills.close');
            Route::get('/cash-ups/{z}', [\App\Http\Controllers\App\TillsController::class, 'show'])->name('zreport');
        });
        Route::middleware('feature:pos')->group(function () {
            Route::get('/till', [\App\Http\Controllers\App\TillController::class, 'page'])->name('till');
            Route::get('/till/state', [\App\Http\Controllers\App\TillController::class, 'state']);
            Route::post('/till/unlock', [\App\Http\Controllers\App\TillController::class, 'unlock'])->middleware('throttle:30,1');
            Route::post('/till/lock', [\App\Http\Controllers\App\TillController::class, 'lock']);
            Route::post('/till/checks', [\App\Http\Controllers\App\TillController::class, 'openCheck']);
            Route::get('/till/open', [\App\Http\Controllers\App\TillController::class, 'openChecks']);
            Route::post('/till/sync', [\App\Http\Controllers\App\TillController::class, 'sync'])->middleware('throttle:60,1');
            Route::get('/till/checks/{check}', [\App\Http\Controllers\App\TillController::class, 'check']);
            Route::post('/till/checks/{check}/items', [\App\Http\Controllers\App\TillController::class, 'addItem']);
            Route::post('/till/checks/{check}/custom', [\App\Http\Controllers\App\TillController::class, 'addCustom']);
            Route::post('/till/checks/{check}/products', [\App\Http\Controllers\App\TillController::class, 'addProduct']);
            Route::post('/till/checks/{check}/send', [\App\Http\Controllers\App\TillController::class, 'send']);
            Route::post('/till/checks/{check}/discount', [\App\Http\Controllers\App\TillController::class, 'discount']);
            Route::post('/till/checks/{check}/service', [\App\Http\Controllers\App\TillController::class, 'service']);
            Route::post('/till/checks/{check}/details', [\App\Http\Controllers\App\TillController::class, 'details']);
            Route::post('/till/checks/{check}/move', [\App\Http\Controllers\App\TillController::class, 'move']);
            Route::post('/till/checks/{check}/void', [\App\Http\Controllers\App\TillController::class, 'voidCheck']);
            Route::post('/till/checks/{check}/pay', [\App\Http\Controllers\App\TillController::class, 'pay']);
            Route::post('/till/checks/{check}/paylink', [\App\Http\Controllers\App\TillController::class, 'payLink']);
            Route::post('/till/items/{item}/qty', [\App\Http\Controllers\App\TillController::class, 'qty']);
            Route::post('/till/items/{item}/void', [\App\Http\Controllers\App\TillController::class, 'void']);
            Route::middleware('role:manager')->group(function () {
                Route::get('/till/staff', [\App\Http\Controllers\App\TillController::class, 'staffIndex'])->name('till.staff');
                Route::post('/till/staff', [\App\Http\Controllers\App\TillController::class, 'staffSave'])->name('till.staff.store');
                Route::post('/till/staff/{staff}', [\App\Http\Controllers\App\TillController::class, 'staffSave'])->name('till.staff.update');
                Route::post('/till/settings', [\App\Http\Controllers\App\TillController::class, 'tillSettings'])->name('till.settings');
                Route::get('/till/log', [\App\Http\Controllers\App\TillController::class, 'audit'])->name('till.audit');
            });
        });
        Route::middleware(['feature:tips', 'role:manager'])->group(function () {
            Route::get('/tips', [\App\Http\Controllers\App\TipsController::class, 'index'])->name('tips');
            Route::post('/tips/settings', [\App\Http\Controllers\App\TipsController::class, 'settings'])->name('tips.settings');
            Route::get('/tips/share', [\App\Http\Controllers\App\TipsController::class, 'preview'])->name('tips.preview');
            Route::post('/tips/share', [\App\Http\Controllers\App\TipsController::class, 'store'])->name('tips.store');
            Route::get('/tips/shares/{share}', [\App\Http\Controllers\App\TipsController::class, 'show'])->name('tips.share');
            Route::get('/tips/shares/{share}/csv', [\App\Http\Controllers\App\TipsController::class, 'csv'])->name('tips.csv');
            Route::get('/rota', [\App\Http\Controllers\App\RotaController::class, 'index'])->name('rota');
            Route::post('/rota/shift', [\App\Http\Controllers\App\RotaController::class, 'save'])->name('rota.save');
            Route::post('/rota/shift/delete', [\App\Http\Controllers\App\RotaController::class, 'delete'])->name('rota.delete');
            Route::post('/rota/copy', [\App\Http\Controllers\App\RotaController::class, 'copy'])->name('rota.copy');
            Route::get('/staff', [\App\Http\Controllers\App\StaffController::class, 'index'])->name('staff');
            Route::post('/staff', [\App\Http\Controllers\App\StaffController::class, 'store'])->name('staff.store');
            Route::get('/staff/{staff}', [\App\Http\Controllers\App\StaffController::class, 'show'])->name('staff.show');
            Route::post('/staff/{staff}', [\App\Http\Controllers\App\StaffController::class, 'update'])->name('staff.update');
            Route::post('/staff/{staff}/off', [\App\Http\Controllers\App\StaffController::class, 'addOff'])->name('staff.off');
            Route::post('/staff-off/{absence}/delete', [\App\Http\Controllers\App\StaffController::class, 'deleteOff'])->name('staff.off.delete');
        });
        Route::middleware('feature:ordering')->group(function () {
            Route::get('/orders', [\App\Http\Controllers\App\OrderController::class, 'index'])->name('orders');
            Route::get('/orders/feed', [\App\Http\Controllers\App\OrderController::class, 'feed'])->name('orders.feed');
            Route::get('/orders/all', [\App\Http\Controllers\App\OrderController::class, 'history'])->name('orders.history');
            Route::get('/orders/qr', [\App\Http\Controllers\App\OrderController::class, 'qr'])->name('orders.qr');
            Route::post('/orders/settings', [\App\Http\Controllers\App\OrderController::class, 'settings'])->middleware('role:manager')->name('orders.settings');
            Route::post('/orders/{order}/status', [\App\Http\Controllers\App\OrderController::class, 'status'])->name('orders.status');
        });
        Route::get('/groups', [\App\Http\Controllers\App\GroupController::class, 'index'])->name('groups');
        Route::get('/groups/{enquiry}', [\App\Http\Controllers\App\GroupController::class, 'show'])->name('groups.show');
        Route::post('/groups/{enquiry}/reply', [\App\Http\Controllers\App\GroupController::class, 'reply'])->name('groups.reply');
        Route::post('/groups/{enquiry}/book', [\App\Http\Controllers\App\GroupController::class, 'book'])->name('groups.book');
        Route::post('/groups/{enquiry}/status', [\App\Http\Controllers\App\GroupController::class, 'status'])->name('groups.status');
        Route::middleware('feature:vouchers')->group(function () {
            Route::get('/vouchers', [\App\Http\Controllers\App\VoucherController::class, 'index'])->name('vouchers');
            Route::post('/vouchers', [\App\Http\Controllers\App\VoucherController::class, 'store'])->name('vouchers.store');
            Route::post('/vouchers/settings', [\App\Http\Controllers\App\VoucherController::class, 'settings'])->middleware('role:manager')->name('vouchers.settings');
            Route::get('/vouchers/{voucher}', [\App\Http\Controllers\App\VoucherController::class, 'show'])->name('vouchers.show');
            Route::post('/vouchers/{voucher}/redeem', [\App\Http\Controllers\App\VoucherController::class, 'redeem'])->name('vouchers.redeem');
            Route::post('/vouchers/{voucher}/resend', [\App\Http\Controllers\App\VoucherController::class, 'resend'])->name('vouchers.resend');
            Route::post('/vouchers/{voucher}/cancel', [\App\Http\Controllers\App\VoucherController::class, 'cancel'])->middleware('role:manager')->name('vouchers.cancel');
        });
        Route::get('/menu', [\App\Http\Controllers\App\MenuController::class, 'index'])->name('menu');
        Route::post('/menu/items/{item}/toggle', [\App\Http\Controllers\App\MenuController::class, 'toggleItem'])->name('menu.items.toggle');
        Route::middleware('role:manager')->group(function () {
            Route::post('/menu/starter', [\App\Http\Controllers\App\MenuController::class, 'starter'])->name('menu.starter');
            Route::post('/menu/menus', [\App\Http\Controllers\App\MenuController::class, 'storeMenu'])->name('menu.store');
            Route::post('/menu/menus/{menu}', [\App\Http\Controllers\App\MenuController::class, 'updateMenu'])->name('menu.update');
            Route::post('/menu/menus/{menu}/delete', [\App\Http\Controllers\App\MenuController::class, 'destroyMenu'])->name('menu.destroy');
            Route::post('/menu/menus/{menu}/sections', [\App\Http\Controllers\App\MenuController::class, 'storeSection'])->name('menu.sections.store');
            Route::post('/menu/sections/{section}', [\App\Http\Controllers\App\MenuController::class, 'updateSection'])->name('menu.sections.update');
            Route::post('/menu/sections/{section}/delete', [\App\Http\Controllers\App\MenuController::class, 'destroySection'])->name('menu.sections.destroy');
            Route::get('/menu/print', [\App\Http\Controllers\App\MenuPrintController::class, 'index'])->name('menu.prints');
            Route::post('/menu/print', [\App\Http\Controllers\App\MenuPrintController::class, 'store'])->name('menu.prints.store');
            Route::get('/menu/print/{print}/edit', [\App\Http\Controllers\App\MenuPrintController::class, 'edit'])->name('menu.prints.edit');
            Route::post('/menu/print/{print}', [\App\Http\Controllers\App\MenuPrintController::class, 'update'])->name('menu.prints.update');
            Route::get('/menu/print/{print}', [\App\Http\Controllers\App\MenuPrintController::class, 'show'])->name('menu.prints.show');
            Route::post('/menu/print/{print}/copy', [\App\Http\Controllers\App\MenuPrintController::class, 'duplicate'])->name('menu.prints.copy');
            Route::post('/menu/print/{print}/delete', [\App\Http\Controllers\App\MenuPrintController::class, 'destroy'])->name('menu.prints.destroy');
            Route::post('/menu/items/copy', [\App\Http\Controllers\App\MenuController::class, 'copyItems'])->name('menu.items.copy');
            Route::get('/menu/items/new', [\App\Http\Controllers\App\MenuController::class, 'createItem'])->name('menu.items.create');
            Route::post('/menu/items', [\App\Http\Controllers\App\MenuController::class, 'saveItem'])->name('menu.items.store');
            Route::get('/menu/items/{item}', [\App\Http\Controllers\App\MenuController::class, 'editItem'])->name('menu.items.edit');
            Route::post('/menu/items/{item}', [\App\Http\Controllers\App\MenuController::class, 'saveItem'])->name('menu.items.update');
            Route::post('/menu/items/{item}/delete', [\App\Http\Controllers\App\MenuController::class, 'destroyItem'])->name('menu.items.destroy');
            Route::post('/menu/move', [\App\Http\Controllers\App\MenuController::class, 'move'])->name('menu.move');
            Route::middleware('feature:boards')->group(function () {
                Route::get('/screens', [\App\Http\Controllers\App\BoardController::class, 'index'])->name('boards');
                Route::post('/screens', [\App\Http\Controllers\App\BoardController::class, 'store'])->name('boards.store');
                Route::get('/screens/{board}', [\App\Http\Controllers\App\BoardController::class, 'edit'])->name('boards.edit');
                Route::post('/screens/{board}', [\App\Http\Controllers\App\BoardController::class, 'update'])->name('boards.update');
                Route::post('/screens/{board}/delete', [\App\Http\Controllers\App\BoardController::class, 'destroy'])->name('boards.destroy');
                Route::post('/screens/{board}/link', [\App\Http\Controllers\App\BoardController::class, 'newLink'])->name('boards.link');
            });
        });
        Route::get('/diary/feed', [DiaryController::class, 'feed'])->name('diary.feed');
        Route::post('/bookings', [DiaryController::class, 'store'])->name('bookings.store');
        Route::get('/bookings/{booking}', [DiaryController::class, 'show'])->name('bookings.show');
        Route::post('/bookings/{booking}', [DiaryController::class, 'update'])->name('bookings.update');
        Route::post('/bookings/{booking}/status', [DiaryController::class, 'status'])->name('bookings.status');
        Route::post('/bookings/{booking}/move', [DiaryController::class, 'move'])->name('bookings.move');
        Route::post('/bookings/{booking}/menu', [\App\Http\Controllers\PreorderController::class, 'setMenu'])->name('bookings.menu');
        Route::get('/kitchen', [\App\Http\Controllers\PreorderController::class, 'kitchen'])->name('kitchen');
        Route::get('/availability', [DiaryController::class, 'availability'])->name('availability');

        Route::get('/floor', [FloorController::class, 'live'])->middleware('feature:floor')->name('floor');
        Route::get('/floor/edit', [FloorController::class, 'edit'])->middleware('role:manager')->name('floor.edit');
        Route::post('/floor/save', [FloorController::class, 'save'])->middleware('role:manager')->name('floor.save');
        Route::post('/floor/combos', [FloorController::class, 'addCombo'])->middleware('role:manager')->name('floor.combos');
        Route::post('/floor/combos/{combo}/delete', [FloorController::class, 'deleteCombo'])->middleware('role:manager')->name('floor.combos.delete');

        Route::post('/blocks', [\App\Http\Controllers\App\BlockController::class, 'store'])->name('blocks.store');
        Route::post('/blocks/{block}/delete', [\App\Http\Controllers\App\BlockController::class, 'destroy'])->name('blocks.destroy');
        Route::get('/guests', [GuestController::class, 'index'])->middleware('feature:guests')->name('guests');
        Route::get('/guests/export', [GuestController::class, 'export'])->middleware(['role:manager', 'feature:export'])->name('guests.export');
        Route::get('/guests/{guest}', [GuestController::class, 'show'])->middleware('feature:guests')->name('guests.show');
        Route::post('/guests/{guest}', [GuestController::class, 'update'])->name('guests.update');
        Route::get('/guests/{guest}/data', [GuestController::class, 'data'])->middleware('role:manager')->name('guests.data');
        Route::post('/guests/{guest}/forget', [GuestController::class, 'forget'])->middleware('role:manager')->name('guests.forget');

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
            Route::get('/settings/google', [SettingsController::class, 'google'])->name('settings.google');
            Route::get('/settings/legal', [SettingsController::class, 'legal'])->name('settings.legal');
            Route::post('/settings/legal', [SettingsController::class, 'saveLegal'])->name('settings.legal.save');
            Route::post('/settings/dpa', [SettingsController::class, 'acceptDpa'])->name('settings.dpa');
            Route::post('/setup/hide', [SettingsController::class, 'hideSetup'])->name('setup.hide');
            Route::post('/settings/widget', [SettingsController::class, 'saveWidget']);
            Route::get('/settings/deposits', [SettingsController::class, 'deposits'])->name('settings.deposits');
            Route::post('/settings/deposits/connect', [SettingsController::class, 'connect'])->name('settings.connect');
            Route::post('/settings/deposits/dashboard', [SettingsController::class, 'stripeDashboard'])->name('settings.stripe');
            Route::get('/design', [\App\Http\Controllers\App\DesignController::class, 'index'])->name('design');
            Route::get('/design/brand', [\App\Http\Controllers\App\DesignController::class, 'brand'])->name('design.brand');
            Route::post('/design/brand', [\App\Http\Controllers\App\DesignController::class, 'saveBrand'])->name('design.brand.save');
            Route::get('/design/messages', [\App\Http\Controllers\App\DesignController::class, 'messages'])->name('design.messages');
            Route::post('/design/messages', [\App\Http\Controllers\App\DesignController::class, 'saveMessages'])->name('design.messages.save');
            Route::post('/design/messages/test', [\App\Http\Controllers\App\DesignController::class, 'testEmail'])->middleware('throttle:10,10')->name('design.messages.test');
            Route::post('/design/posters', [\App\Http\Controllers\App\DesignController::class, 'storePoster'])->name('design.posters.store');
            Route::get('/design/posters/{design}', [\App\Http\Controllers\App\DesignController::class, 'editPoster'])->name('design.poster');
            Route::post('/design/posters/{design}', [\App\Http\Controllers\App\DesignController::class, 'savePoster'])->name('design.poster.save');
            Route::post('/design/posters/{design}/preview', [\App\Http\Controllers\App\DesignController::class, 'previewPoster'])->name('design.poster.preview');
            Route::get('/design/posters/{design}/print', [\App\Http\Controllers\App\DesignController::class, 'printPoster'])->name('design.poster.print');
            Route::post('/design/posters/{design}/copy', [\App\Http\Controllers\App\DesignController::class, 'copyPoster'])->name('design.poster.copy');
            Route::post('/design/posters/{design}/delete', [\App\Http\Controllers\App\DesignController::class, 'deletePoster'])->name('design.poster.delete');
            Route::get('/design/{kind}', [\App\Http\Controllers\App\DesignController::class, 'edit'])->whereIn('kind', ['email', 'booking', 'voucher', 'qrcard'])->name('design.edit');
            Route::post('/design/{kind}', [\App\Http\Controllers\App\DesignController::class, 'save'])->whereIn('kind', ['email', 'booking', 'voucher', 'qrcard'])->name('design.save');
            Route::post('/design/{kind}/preview', [\App\Http\Controllers\App\DesignController::class, 'preview'])->whereIn('kind', ['email', 'booking', 'voucher', 'qrcard'])->name('design.preview');
            Route::get('/design/{kind}/print', [\App\Http\Controllers\App\DesignController::class, 'print'])->whereIn('kind', ['voucher', 'qrcard'])->name('design.print');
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
        Route::get('/', \App\Http\Controllers\Admin\DashboardController::class)->name('dashboard');
        Route::get('/restaurants', [AdminController::class, 'index'])->name('index');
        Route::post('/restaurants/{restaurant}/comp', [AdminController::class, 'comp'])->name('comp');
        Route::get('/restaurants/{restaurant}/features', [AdminController::class, 'features'])->name('features');
        Route::post('/restaurants/{restaurant}/features', [AdminController::class, 'saveFeatures'])->name('features.save');
        Route::get('/site-images', [\App\Http\Controllers\Admin\SiteImagesController::class, 'index'])->name('site-images');
        Route::post('/site-images', [\App\Http\Controllers\Admin\SiteImagesController::class, 'store'])->name('site-images.store');
        Route::post('/site-images/remove', [\App\Http\Controllers\Admin\SiteImagesController::class, 'destroy'])->name('site-images.destroy');
        Route::get('/site-videos', [\App\Http\Controllers\Admin\SiteVideosController::class, 'index'])->name('site-videos');
        Route::post('/site-videos', [\App\Http\Controllers\Admin\SiteVideosController::class, 'store'])->name('site-videos.store');
        Route::post('/site-videos/remove', [\App\Http\Controllers\Admin\SiteVideosController::class, 'destroy'])->name('site-videos.destroy');
        Route::get('/stripe', [\App\Http\Controllers\Admin\StripeController::class, 'show'])->name('stripe');
        Route::post('/stripe/keys', [\App\Http\Controllers\Admin\StripeController::class, 'saveKeys'])->name('stripe.keys');
        Route::post('/stripe/products', [\App\Http\Controllers\Admin\StripeController::class, 'createProducts'])->name('stripe.products');
        Route::post('/stripe/webhook', [\App\Http\Controllers\Admin\StripeController::class, 'createWebhook'])->name('stripe.webhook');
    });
});
