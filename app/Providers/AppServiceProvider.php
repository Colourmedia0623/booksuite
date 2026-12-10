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
    }

    public function boot(): void
    {
        Cashier::useCustomerModel(Restaurant::class);
        \App\Support\Platform::apply();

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
