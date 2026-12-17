<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Driver
    |--------------------------------------------------------------------------
    |
    | `none` (the default) refuses every payment call: a fresh clone or a CI run
    | must never be able to charge anyone, just like `WHATSAPP_DRIVER=log`.
    | `midtrans` talks to the Midtrans Snap/Core API.
    |
    | Production sets BILLING_DRIVER=midtrans and a live server key.
    |
    */

    'driver' => env('BILLING_DRIVER', 'none'),

    /*
    |--------------------------------------------------------------------------
    | Provider
    |--------------------------------------------------------------------------
    |
    | Midtrans bills one transaction at a time and knows nothing about a
    | subscription lifecycle (D-05), so the provider only charges the invoice it
    | is handed; `subscriptions` stays the source of truth. The value is copied
    | onto each subscription row, so switching providers never rewrites history.
    |
    */

    'provider' => env('BILLING_PROVIDER', 'midtrans'),

    /*
    |--------------------------------------------------------------------------
    | Midtrans Credentials
    |--------------------------------------------------------------------------
    |
    | Sandbox is the default; `is_production` must be set explicitly, so a
    | copied `.env` cannot silently charge real customers in a test run. The
    | server key authenticates every request (HTTP Basic, empty password) and
    | must never be logged.
    |
    */

    'midtrans' => [
        'server_key' => env('MIDTRANS_SERVER_KEY'),
        'client_key' => env('MIDTRANS_CLIENT_KEY'),
        'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),
        'timeout' => (int) env('MIDTRANS_TIMEOUT', 15),
    ],

    /*
    |--------------------------------------------------------------------------
    | Lifecycle
    |--------------------------------------------------------------------------
    |
    | The three durations of §B.4.3 — a 30-day Basic trial, a 7-day grace period
    | in `past_due`, and 30 days of data retention after a subscription ends.
    | They are product rules rather than deployment settings, hence plain values:
    | changing one is a decision, not a configuration tweak.
    |
    */

    'trial_days' => 30,
    'grace_days' => 7,
    'retention_days' => 30,

    /*
    |--------------------------------------------------------------------------
    | Dunning
    |--------------------------------------------------------------------------
    |
    | §B.4.3 promises three reminders inside the 7-day grace period. Days are
    | counted from the invoice's due date (the end of the paid period): 0, 3, 6 —
    | the last one lands a day before the subscription expires, never after.
    |
    */

    'dunning' => [
        'days' => [0, 3, 6],
    ],

    /*
    |--------------------------------------------------------------------------
    | Customer invoice reminders
    |--------------------------------------------------------------------------
    |
    | Invoices a tenant issues to its own customers (B-5 Lite) get a short
    | reminder schedule of their own, counted from the due date: three days
    | before it, on the day itself, then twice a week apart while still unpaid.
    | Negative numbers mean "before the due date"; progress lives on the invoice
    | (`reminders_sent`) so a repeated daily run cannot message a customer twice.
    |
    */

    'customer_invoices' => [
        'reminder_days' => [-3, 0, 3, 7],
    ],

    /*
    |--------------------------------------------------------------------------
    | Reconciliation
    |--------------------------------------------------------------------------
    |
    | A webhook can be missed (deploy, DNS, rejected delivery), leaving a paid
    | invoice open while dunning keeps chasing it. The daily pass asks the
    | provider about open invoices that have a payment link, but only within this
    | window so the work stays bounded: older disagreements are a manual matter.
    |
    | The window is measured from the invoice's `updated_at` — the moment its
    | payment link was written — because a yearly invoice can be issued long
    | before the tenant decides to pay.
    |
    */

    'reconciliation' => [
        'window_days' => 30,
        'batch' => 100,
    ],

    /*
    |--------------------------------------------------------------------------
    | Prices
    |--------------------------------------------------------------------------
    |
    | Whole rupiah, no subunit (§B.4.3). `config/plans.php` remains the source of
    | entitlement; this file owns what the tenant pays, and `PlanSeeder` copies
    | both into the `plans` table.
    |
    | Yearly is ten monthly payments — two months free, as decided in PDR-05.
    |
    */

    'plans' => [

        'basic' => [
            'description' => 'Profil perusahaan, portofolio, SEO dasar, dan form kontak umum.',
            'price_monthly' => 149000,
            'price_yearly' => 1490000,
        ],

        'plus' => [
            'description' => 'Basic plus domain kustom, WhatsApp bot, payment gateway, dan lead management.',
            'price_monthly' => 349000,
            'price_yearly' => 3490000,
        ],

        'pro' => [
            'description' => 'Semua fitur Plus, ditambah modul operasional, SEO lanjutan, Content AI, dan role management.',
            'price_monthly' => 799000,
            'price_yearly' => 7990000,
        ],

    ],

];
