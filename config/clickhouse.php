<?php

return [

    /*
    |--------------------------------------------------------------------------
    | ClickHouse connection
    |--------------------------------------------------------------------------
    |
    | Analytics data (Search Console metrics) is stored in ClickHouse, which is
    | purpose-built for fast aggregations over large, append-only time-series
    | data. The relational app data (users, sites, tokens) stays in MySQL.
    |
    | The client talks to ClickHouse over its HTTP interface (default :8123).
    | In Docker these defaults point at the `clickhouse` service.
    |
    */

    'host' => env('CLICKHOUSE_HOST', '127.0.0.1'),
    'port' => (int) env('CLICKHOUSE_PORT', 8123),
    'username' => env('CLICKHOUSE_USERNAME', 'default'),
    'password' => env('CLICKHOUSE_PASSWORD', ''),
    'database' => env('CLICKHOUSE_DATABASE', 'seo_analytics'),

    'https' => (bool) env('CLICKHOUSE_HTTPS', false),

    // Seconds. Aggregation queries are fast; inserts of large batches less so.
    'timeout' => (int) env('CLICKHOUSE_TIMEOUT', 30),

    // Rows per INSERT batch when syncing Search Console data.
    'insert_batch_size' => (int) env('CLICKHOUSE_INSERT_BATCH', 50000),

];
