<?php

namespace App\Console\Commands;

use App\Models\Site;
use App\Services\ClickHouse\ClickHouseClient;
use App\Services\Demo\DemoDataGenerator;
use Illuminate\Console\Command;

/**
 * Ensures a demo site exists and fills ClickHouse with ~12 months of fake data.
 * Idempotent: skips generation if the demo site already has data, so it's safe
 * to call on every container boot.
 */
class SeedDemoData extends Command
{
    protected $signature = 'seo:seed-demo {--force : Regenerate even if data exists}';

    protected $description = 'Create a demo site and seed fake Search Console analytics into ClickHouse.';

    public function handle(ClickHouseClient $clickhouse, DemoDataGenerator $generator): int
    {
        $site = Site::firstOrCreate(
            ['gsc_property' => 'sc-domain:demo.example.com'],
            ['name' => 'Demo - demo.example.com'],
        );

        try {
            $existing = (int) ($clickhouse->selectOne(
                'SELECT count() AS c FROM search_analytics WHERE site_id = :site',
                ['site' => $site->id],
            )['c'] ?? 0);
        } catch (\Throwable $e) {
            $this->error('ClickHouse not reachable: '.$e->getMessage());

            return self::FAILURE;
        }

        if ($existing > 0 && ! $this->option('force')) {
            $this->info("Demo data already present ({$existing} rows). Use --force to regenerate.");

            return self::SUCCESS;
        }

        $this->info('Generating demo analytics (this takes a few seconds)...');
        $rows = $generator->generate($site->id);
        $site->update(['last_synced_at' => now()]);

        $this->info("Seeded {$rows} demo rows for site #{$site->id}.");

        return self::SUCCESS;
    }
}
