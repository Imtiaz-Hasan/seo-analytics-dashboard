<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Demo mode
    |--------------------------------------------------------------------------
    |
    | When enabled, the app runs entirely on seeded fake analytics - no Google
    | connection is required and connect actions are disabled. This powers the
    | "clone, docker compose up, see a working dashboard" first-run experience.
    |
    */

    'demo_mode' => (bool) env('DEMO_MODE', false),

    /*
    |--------------------------------------------------------------------------
    | Search Console sync
    |--------------------------------------------------------------------------
    */

    // Search Console data lags ~2-3 days; never request more recent than this.
    'gsc_lag_days' => (int) env('GSC_LAG_DAYS', 3),

    // How far back a full sync reaches on first run.
    'gsc_backfill_days' => (int) env('GSC_BACKFILL_DAYS', 480),

    // Rows requested per Search Console API page (API max is 25000).
    'gsc_row_limit' => 25000,

    /*
    |--------------------------------------------------------------------------
    | Single-user admin (seeded on first boot)
    |--------------------------------------------------------------------------
    */

    'admin' => [
        'name' => env('ADMIN_NAME', 'Admin'),
        'email' => env('ADMIN_EMAIL', 'admin@example.com'),
        'password' => env('ADMIN_PASSWORD', 'password'),
    ],

];
