<?php

namespace App\Jobs;

use App\Models\Site;
use App\Models\SyncRun;
use App\Services\ClickHouse\ClickHouseClient;
use App\Services\Google\GoogleOAuth;
use App\Services\Google\SearchConsoleClient;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Pulls Search Console rows for one site into ClickHouse.
 *
 * Strategy: request the five core dimensions (date, query, page, country, device)
 * in monthly chunks, paginating each chunk to the API's 25k row limit, and bulk
 * insert into ClickHouse. Re-syncing a range overwrites prior rows because every
 * row carries a `version` and the table is a ReplacingMergeTree.
 */
class SyncSearchConsole implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 1800;

    private const DIMENSIONS = ['date', 'query', 'page', 'country', 'device'];

    public function __construct(public Site $site, public ?string $from = null, public ?string $to = null)
    {
    }

    public function handle(GoogleOAuth $oauth, ClickHouseClient $clickhouse): void
    {
        if (config('seo.demo_mode')) {
            return; // No live syncing in demo mode.
        }

        $account = $this->site->googleAccount;
        abort_unless($account !== null, 422, 'Site has no connected Google account.');

        [$start, $end] = $this->resolveRange();

        $run = SyncRun::create([
            'site_id' => $this->site->id,
            'status' => 'running',
            'range_from' => $start->toDateString(),
            'range_to' => $end->toDateString(),
            'started_at' => now(),
        ]);

        try {
            $gsc = new SearchConsoleClient($oauth->clientForAccount($account));
            $version = time();
            $total = 0;

            foreach ($this->monthlyChunks($start, $end) as [$chunkStart, $chunkEnd]) {
                $total += $this->syncChunk($gsc, $clickhouse, $chunkStart, $chunkEnd, $version);
            }

            $run->update([
                'status' => 'success',
                'rows_synced' => $total,
                'finished_at' => now(),
            ]);

            $this->site->update(['last_synced_at' => now()]);
        } catch (\Throwable $e) {
            $run->update([
                'status' => 'failed',
                'message' => $e->getMessage(),
                'finished_at' => now(),
            ]);

            throw $e;
        }
    }

    /** Fetch + insert every page of one date chunk; returns rows inserted. */
    private function syncChunk(
        SearchConsoleClient $gsc,
        ClickHouseClient $clickhouse,
        CarbonImmutable $start,
        CarbonImmutable $end,
        int $version,
    ): int {
        $rowLimit = config('seo.gsc_row_limit', 25000);
        $startRow = 0;
        $inserted = 0;

        do {
            $rows = $gsc->query(
                $this->site->gsc_property,
                $start->toDateString(),
                $end->toDateString(),
                self::DIMENSIONS,
                $rowLimit,
                $startRow,
            );

            $batch = [];
            foreach ($rows as $row) {
                $keys = $row->getKeys();
                $batch[] = [
                    $this->site->id,
                    $keys[0],                       // date
                    (string) ($keys[1] ?? ''),      // query
                    (string) ($keys[2] ?? ''),      // page
                    (string) ($keys[3] ?? ''),      // country
                    (string) ($keys[4] ?? ''),      // device
                    (int) $row->getClicks(),
                    (int) $row->getImpressions(),
                    (float) $row->getPosition(),
                    $version,
                ];
            }

            if ($batch !== []) {
                $clickhouse->insert('search_analytics', $batch, [
                    'site_id', 'date', 'query', 'page', 'country', 'device',
                    'clicks', 'impressions', 'position', 'version',
                ]);
                $inserted += count($batch);
            }

            $startRow += $rowLimit;
        } while (count($rows) === $rowLimit);

        return $inserted;
    }

    /** Either the requested range, or an incremental/backfill range. */
    private function resolveRange(): array
    {
        $lag = config('seo.gsc_lag_days', 3);
        $end = CarbonImmutable::today()->subDays($lag);

        if ($this->from && $this->to) {
            return [CarbonImmutable::parse($this->from), CarbonImmutable::parse($this->to)];
        }

        // Incremental: re-pull a short trailing window; full backfill on first sync.
        $start = $this->site->last_synced_at
            ? $end->subDays(7)
            : $end->subDays(config('seo.gsc_backfill_days', 480));

        return [$start, $end];
    }

    /** Split [start, end] into <= 1 calendar-month spans. */
    private function monthlyChunks(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $chunks = [];
        $cursor = $start;

        while ($cursor <= $end) {
            $chunkEnd = min($cursor->endOfMonth(), $end);
            $chunks[] = [$cursor, $chunkEnd];
            $cursor = $chunkEnd->addDay()->startOfDay();
        }

        return $chunks;
    }
}
