<?php

namespace App\Providers;

use App\Services\ClickHouse\ClickHouseClient;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // One ClickHouse connection per request, shared across the repository,
        // sync job and demo generator.
        $this->app->singleton(ClickHouseClient::class, fn () => new ClickHouseClient());
    }

    public function boot(): void
    {
        //
    }
}
