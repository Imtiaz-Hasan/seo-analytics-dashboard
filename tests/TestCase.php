<?php

namespace Tests;

use App\Services\ClickHouse\ClickHouseClient;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Skip the calling test unless a ClickHouse server is reachable. Lets the
     * analytics tests run in Docker/CI while staying green on a bare host.
     */
    protected function requireClickHouse(): ClickHouseClient
    {
        try {
            $reachable = (new ClickHouseClient(['database' => 'default']))->ping();
        } catch (\Throwable $e) {
            $reachable = false;
        }

        if (! $reachable) {
            $this->markTestSkipped('ClickHouse not reachable - skipping analytics test.');
        }

        return app(ClickHouseClient::class);
    }
}
