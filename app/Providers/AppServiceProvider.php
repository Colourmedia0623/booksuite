<?php

namespace App\Providers;

use App\Models\EmailSuppression;
use App\Models\Restaurant;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;
use Laravel\Cashier\Cashier;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Restaurants are Cashier's customers; our own webhook route is used.
        Cashier::ignoreRoutes();
        // Changed wording (a venue's own, then BookSuite's) comes before the language files.
        $this->app->extend('translator', function ($t) {
            $n = new \App\Translation\PhraseTranslator($t->getLoader(), $t->getLocale());
            $n->setFallback($t->getFallback());
            return $n;
        });
    }

    public function boot(): void
    {
        Cashier::useCustomerModel(Restaurant::class);
        \App\Support\Platform::apply();

        \Illuminate\Support\Facades\Blade::directive('cur', fn () => '<?php echo e(\\App\\Support\\Region::symbol()); ?>');

        // Money and dates show in the restaurant's own currency and formats: whichever restaurant a page or email is about.
        \Illuminate\Support\Facades\View::composer('*', function ($view) {
            foreach (['r', 'restaurant'] as $k) {
                $x = $view->getData()[$k] ?? null;
                if ($x instanceof Restaurant) {
                    \App\Support\Region::use($x);
                    return;
                }
            }
        });

        // Never email an address that hard-bounced or marked us as spam.
        Event::listen(MessageSending::class, function (MessageSending $e) {
            $keep = [];
            foreach ($e->message->getTo() as $addr) {
                if (EmailSuppression::blocked($addr->getAddress())) {
                    Log::info('Email skipped: address suppressed', ['to' => $addr->getAddress()]);
                } else {
                    $keep[] = $addr;
                }
            }
            if (! $keep) {
                return false;
            }
            $e->message->to(...$keep);
        });
    }
}
