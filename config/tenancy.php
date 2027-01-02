<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Base Domain
    |--------------------------------------------------------------------------
    |
    | Slot for resolving a tenant by host (`{slug}.base-domain`) instead of by
    | path. Host resolution is deferred to wave 2 (ADR-04), so nothing in the
    | application reads this key yet and the default is `null`. Filling it in
    | must not change behaviour on its own.
    |
    */

    'base_domain' => env('TENANCY_BASE_DOMAIN'),

    /*
    |--------------------------------------------------------------------------
    | Subdomain Enabled
    |--------------------------------------------------------------------------
    |
    | Companion switch for the host-based resolver. `null` means "not decided";
    | code must not treat it as `false`.
    |
    */

    'subdomain_enabled' => env('TENANCY_SUBDOMAIN_ENABLED'),

    /*
    |--------------------------------------------------------------------------
    | Supported Locales
    |--------------------------------------------------------------------------
    |
    | Ordered list of locales the application may render. The first entry is the
    | product default: `App\Support\Locale` uses it whenever nothing else decides,
    | and it is also the release switch — shipping `TENANCY_LOCALES=id` freezes
    | the UI in Indonesian without a deploy (ADR-18, TBU §5.15).
    |
    */

    'locales' => array_values(array_filter(array_map(
        static fn (string $locale): string => strtolower(trim($locale)),
        explode(',', (string) env('TENANCY_LOCALES', 'en,id')),
    ))),

    /*
    |--------------------------------------------------------------------------
    | Locale Labels
    |--------------------------------------------------------------------------
    |
    | Names shown in a language switcher. Each label is written in its own
    | language on purpose, so a visitor scanning for their language finds it
    | without reading the current UI language first.
    |
    */

    'locale_labels' => [
        'en' => 'English',
        'id' => 'Bahasa Indonesia',
    ],

    /*
    |--------------------------------------------------------------------------
    | Tenant Preference Defaults
    |--------------------------------------------------------------------------
    |
    | Values used when a tenant has not stored its own preference yet. Read them
    | through `$team->setting('locale')` — never straight from this array — so a
    | tenant override and the default behave the same way for callers.
    |
    | `locale` and `industry` are read by `App\Support\Locale` and (Tahap C)
    | `App\Support\IndustryPreset`. `timezone`/`currency` are carried as defaults
    | only: currency is locked to IDR (TBU-PDR-09) and timezone waits for a UI
    | decision (OQ-TBU-10).
    |
    */

    'defaults' => [
        'locale' => 'en',
        'timezone' => 'Asia/Jakarta',
        'currency' => 'IDR',
        'industry' => 'general',
    ],

];
