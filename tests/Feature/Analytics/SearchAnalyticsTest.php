<?php

namespace Tests\Feature\Analytics;

use App\Services\ClickHouse\ClickHouseClient;
use App\Services\ClickHouse\SearchAnalyticsRepository;
use App\Support\DateRange;
use Tests\TestCase;

/**
 * Exercises the real ClickHouse query layer: insert known rows, then assert the
 * repository's aggregations (impression-weighted position, CTR, top-N ordering).
 * Skips automatically when ClickHouse is not reachable (e.g. on a bare host).
 */
class SearchAnalyticsTest extends TestCase
{
    private ClickHouseClient $clickhouse;

    private int $siteId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->clickhouse = $this->requireClickHouse();
        $this->artisan('clickhouse:install');

        // Unique site id so we never collide with other data in the test DB.
        $this->siteId = random_int(1_000_000, 9_999_999);

        $this->clickhouse->insert('search_analytics', [
            [$this->siteId, '2026-01-01', 'foo', 'https://x/a', 'usa', 'DESKTOP', 10, 100, 5.0, 1],
            [$this->siteId, '2026-01-01', 'bar', 'https://x/b', 'usa', 'MOBILE', 5, 50, 10.0, 1],
        ], ['site_id', 'date', 'query', 'page', 'country', 'device', 'clicks', 'impressions', 'position', 'version']);
    }

    protected function tearDown(): void
    {
        // Only clean up if setUp actually connected (the test is skipped otherwise).
        if (isset($this->clickhouse)) {
            $this->clickhouse->statement("ALTER TABLE search_analytics DELETE WHERE site_id = {$this->siteId}");
        }

        parent::tearDown();
    }

    public function test_kpis_aggregate_with_impression_weighted_position(): void
    {
        $repo = app(SearchAnalyticsRepository::class);
        $kpis = $repo->kpis($this->siteId, DateRange::make('2026-01-01', '2026-01-01'));

        $this->assertSame(15, $kpis['clicks']);
        $this->assertSame(150, $kpis['impressions']);
        $this->assertEqualsWithDelta(0.1, $kpis['ctr'], 0.0001);     // 15 / 150
        $this->assertEqualsWithDelta(6.67, $kpis['position'], 0.01); // (5*100 + 10*50) / 150
    }

    public function test_top_queries_are_ordered_by_clicks(): void
    {
        $repo = app(SearchAnalyticsRepository::class);
        $rows = $repo->topQueries($this->siteId, DateRange::make('2026-01-01', '2026-01-01'));

        $this->assertSame('foo', $rows[0]['label']);
        $this->assertSame('bar', $rows[1]['label']);
    }
}
