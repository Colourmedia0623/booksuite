<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Settings the super admin enters in the browser, so secrets never need to be typed into the server.
 * Values listed in SECRET are stored encrypted with the app key.
 */
class Platform
{
    public const SECRET = ['turnstile_secret', 'stripe_secret', 'stripe_webhook_secret', 'stripe_webhook_connect_secret', 'stripe_test_secret', 'stripe_test_webhook_secret', 'stripe_test_webhook_connect_secret', 'channex_key', 'channex_webhook_secret'];

    /** Platform setting => Laravel config key it overrides. */
    public const CONFIG = [
        'stripe_key' => 'cashier.key',
        'stripe_secret' => 'cashier.secret',
        'stripe_webhook_secret' => 'cashier.webhook.secret',
        'price_setup_pro' => 'booksuite.setup_price',
        'price_starter_month' => 'booksuite.plans.starter.prices.month',
        'price_starter_year' => 'booksuite.plans.starter.prices.year',
        'price_growth_month' => 'booksuite.plans.growth.prices.month',
        'price_growth_year' => 'booksuite.plans.growth.prices.year',
        'price_pro_month' => 'booksuite.plans.pro.prices.month',
        'price_pro_year' => 'booksuite.plans.pro.prices.year',
    ];

    public static function all(): array
    {
        return Cache::rememberForever('platform_settings', function () {
            $out = [];
            foreach (DB::table('platform_settings')->get() as $row) {
                $v = $row->value;
                if ($v !== null && in_array($row->key, self::SECRET, true)) {
                    try {
                        $v = Crypt::decryptString($v);
                    } catch (\Throwable) {
                        $v = null;
                    }
                }
                $out[$row->key] = $v;
            }
            return $out;
        });
    }

    public static function get(string $key): ?string
    {
        return self::all()[$key] ?? null;
    }

    public static function put(string $key, ?string $value): void
    {
        $stored = $value !== null && in_array($key, self::SECRET, true) ? Crypt::encryptString($value) : $value;
        DB::table('platform_settings')->updateOrInsert(['key' => $key], ['value' => $stored, 'updated_at' => now(), 'created_at' => now()]);
        Cache::forget('platform_settings');
        self::apply();
    }

    /** Copies saved settings over the config, so Cashier and billing use them. */
    public static function apply(): void
    {
        try {
            foreach (self::all() as $k => $v) {
                if ($v !== null && $v !== '' && isset(self::CONFIG[$k])) {
                    config([self::CONFIG[$k] => $v]);
                }
            }
        } catch (\Throwable) {
            // Table missing during first migration: keep .env values.
        }
    }

    /** "…4242" for showing which key is saved without revealing it. */
    public static function hint(?string $v): string
    {
        return $v ? '…' . substr($v, -4) : '';
    }
}
