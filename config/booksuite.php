<?php

return [
    // SNS topic that carries SES bounce and complaint notifications.
    'ses_events_topic' => env('SES_EVENTS_TOPIC', ''),
    // Who to email when something breaks (errors, missed backups).
    'alert_email' => env('ALERT_EMAIL', 'info@booksuite.net'),

    // The AI assistant (guest chat). Needs an Anthropic API key in the server's .env file.
    'ai' => [
        'key' => env('ANTHROPIC_API_KEY'),
        'model' => env('AI_MODEL', 'claude-haiku-5-5'),
        // Reading a whole menu from a PDF or photo needs a stronger model than the chat.
        // Translating the wording into other languages.
        'translate_model' => env('AI_TRANSLATE_MODEL', 'claude-sonnet-5-5'),
        'import_model' => env('AI_IMPORT_MODEL', 'claude-sonnet-5-5'),
    ],
    // Free access given alongside a Green Dining Guide Premium listing uses this plan.
    'comped_plan' => env('BOOKSUITE_COMPED_PLAN', 'growth'),
    // The business behind BookSuite, shown on the website and in the legal pages.
    'company' => [
        'trading' => env('BOOKSUITE_TRADING_NAME', 'BookSuite'),
        'legal' => env('BOOKSUITE_LEGAL_NAME'),          // e.g. "Example Ltd"
        'number' => env('BOOKSUITE_COMPANY_NUMBER'),     // Companies House number
        'address' => env('BOOKSUITE_ADDRESS'),           // registered office, one line
        'ico' => env('BOOKSUITE_ICO_NUMBER'),            // ICO registration
        'vat' => env('BOOKSUITE_VAT_NUMBER'),
        'email' => env('BOOKSUITE_CONTACT_EMAIL', 'info@booksuite.net'),
        'phone' => env('BOOKSUITE_PHONE', '01228 831020'),             // UK
        'privacy_email' => env('BOOKSUITE_PRIVACY_EMAIL', 'info@booksuite.net'),
    ],
    'trial_days' => (int) env('BOOKSUITE_TRIAL_DAYS', 14),

    // booksuite.co.uk is the marketing website; booksuite.net runs the platform.
    'site_url' => rtrim(env('BOOKSUITE_SITE_URL', 'https://booksuite.co.uk'), '/'),
    'app_url' => rtrim(env('APP_URL', 'https://booksuite.net'), '/'),

    // Text messages through AWS SNS (uses the server's AWS role).
    'sns_region' => env('AWS_DEFAULT_REGION', 'eu-west-2'),
    'sns_sender' => env('SNS_SENDER_ID', 'BookSuite'),
    // Two-way texts: a UK long number (AWS End User Messaging) whose replies go to the SNS topic below.
    'sms_two_way' => env('SMS_TWO_WAY_NUMBER') ? true : false,
    'sms_two_way_number' => env('SMS_TWO_WAY_NUMBER'),
    'sms_inbound_topic' => env('SMS_INBOUND_TOPIC_ARN'),

    // Prices are Stripe Price IDs, set in .env once the products exist in Stripe.
    // Getting started: they set BookSuite up themselves (free), or we do it for them (a one-off fee, excluding VAT).
    'setup' => [
        'self' => ['name' => 'Set it up yourself', 'price' => 0, 'blurb' => 'Free. Step-by-step guides and support by email.'],
        'pro' => ['name' => 'Pro setup', 'price' => 300, 'blurb' => 'We set it up for you: your menus or products, tables or rooms, photos, payments and the links for your website.'],
    ],
    'setup_price' => env('PRICE_SETUP_PRO'),
    // Add-on modules, excluding VAT: every plan includes these; each other module is extra, all of them capped.
    // Plans in all_with include every module, so they carry no add-on lines.
    'addons' => ['included' => ['catering', 'fulfilment'], 'all_with' => ['pro'], 'all_with_also' => ['Channel manager', 'Gift vouchers', 'Hamper / gift box builder', 'Till (POS)'], 'month' => 10, 'year' => 100, 'all_month' => 99, 'all_year' => 990,
        // Modules priced differently from the usual add-on price (pounds, excluding VAT).
        'prices' => ['website' => ['month' => 20, 'year' => 200]]],
    // Pro covers a group of venues: the first is in the plan, each other venue in the group is this much (excluding VAT).
    'extra_venue' => ['month' => 49, 'year' => 490],
    // Pound prices shown in euros and dollars on the website: this many to the pound, rounded to whole amounts.
    'fx' => ['EUR' => (float) env('FX_EUR', 1.17), 'USD' => (float) env('FX_USD', 1.30)],
    'plans' => [
        'starter' => [
            'name' => 'Starter',
            'blurb' => 'For cafés, shops and small venues getting started with online bookings and orders.',
            'month' => 29, 'year' => 290,
            'features' => ['Unlimited covers', 'No booking or cover fees, ever', 'Online bookings from your website', 'Diary and timeline', 'Up to 15 tables', 'Email confirmations and reminders', 'Printable day sheet', '2 staff logins'],
            'limits' => ['tables' => 15, 'staff' => 2, 'tills' => 1],
            'allows' => [],
            'prices' => ['month' => env('PRICE_STARTER_MONTH'), 'year' => env('PRICE_STARTER_YEAR')],
        ],
        'growth' => [
            'name' => 'Growth',
            'blurb' => 'Everything a busy independent needs, including deposits, text reminders and the till.',
            'month' => 59, 'year' => 590,
            'popular' => true,
            'features' => ['Everything in Starter', 'Live floor plan', 'Unlimited tables', 'Deposits to cut no-shows', 'Text message reminders', 'Guest profiles and tags', 'Waitlist', 'Gift vouchers', 'Order at the table and collection', 'Reports', 'Unlimited staff logins'],
            'limits' => ['tables' => null, 'staff' => null, 'tills' => 3],
            'allows' => ['floor', 'deposits', 'sms', 'guests', 'waitlist', 'reports', 'vouchers', 'ordering', 'delivery', 'kiosk', 'boards', 'tips', 'pos', 'stock'],
            'prices' => ['month' => env('PRICE_GROWTH_MONTH'), 'year' => env('PRICE_GROWTH_YEAR')],
        ],
        'pro' => [
            'name' => 'Pro',
            'blurb' => 'Every module included: rooms, shop, spa, weddings and more. For hotels, groups and high-volume venues.',
            'month' => 149, 'year' => 1490,
            'features' => ['Everything in Growth', 'Ticketed events', 'Several venues under one login: £49 a month for each extra venue', 'Guest data export', 'Priority support'],
            'limits' => ['tables' => null, 'staff' => null, 'tills' => null],
            'allows' => ['floor', 'deposits', 'sms', 'guests', 'waitlist', 'reports', 'events', 'export', 'vouchers', 'ordering', 'delivery', 'kiosk', 'boards', 'tips', 'pos', 'stock'],
            'prices' => ['month' => env('PRICE_PRO_MONTH'), 'year' => env('PRICE_PRO_YEAR')],
        ],
    ],

    // The CAPTCHA on public forms (App\Support\BotCheck): built in, plus Cloudflare Turnstile when both keys are set.
    // TURNSTILE_HOSTS: the domains added to the Turnstile widget (it can't run on venues' own domains).
    'turnstile' => [
        'site' => env('TURNSTILE_SITE_KEY', ''),
        'secret' => env('TURNSTILE_SECRET_KEY', ''),
        'hosts' => env('TURNSTILE_HOSTS', 'booksuite.net,booksuite.co.uk'),
    ],
];
