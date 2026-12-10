# BookSuite

Table booking for independent restaurants: diary, drag-and-drop floor plan, guest profiles, email and SMS reminders, a booking widget, Stripe deposits and subscription billing.

- **booksuite.net**: the app (`/app`), public booking pages (`/r/{slug}`) and the widget (`/widget.js`)
- **booksuite.co.uk**: the marketing site (home, pricing, privacy, terms)

## Stack

Laravel 12 on PHP 8.5, MariaDB, Redis, nginx. Laravel Cashier (Stripe) for subscriptions, Stripe Connect Express for deposits, Amazon SES for email and Amazon SNS for SMS.

## Layout

This repository holds BookSuite's own code. It sits on top of a standard Laravel 12 skeleton:

```bash
composer create-project laravel/laravel booksuite
cd booksuite
composer require laravel/cashier aws/aws-sdk-php aws/aws-php-sns-message-validator
# then copy this repository's files over the skeleton
```

`deploy/bs-env.sh` creates the database, `.env`, nginx vhost and cron on a fresh server.
`deploy/bs-deploy.sh` syncs a new build, runs migrations and rebuilds caches.

See `.env.example.booksuite` for the settings it needs (Stripe keys and price IDs, AWS region, SMS sender).

## Scheduled work

`php artisan booksuite:tick` runs every 15 minutes: sends reminders, releases expired deposit holds and completes past bookings.

## Roadmap

- Stage 1 (this): bookings platform
- Stage 2: till / EPOS

## Email bounces and complaints

Amazon SES sends bounce and complaint notifications for booksuite.net to the SNS topic in `SES_EVENTS_TOPIC`, which posts them to `/ses/events`. Every message's signature is checked. Hard bounces and complaints are added to `email_suppressions`, and no email is ever sent to those addresses again. The guest profile shows when a guest's address is blocked.
