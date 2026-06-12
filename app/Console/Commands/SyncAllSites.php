<?php

namespace App\Console\Commands;

use App\Jobs\SyncSearchConsole;
use App\Models\Site;
use Illuminate\Console\Command;

class SyncAllSites extends Command
{
    protected $signature = 'seo:sync-all';

    protected $description = 'Queue a Search Console sync for every connected site.';

    public function handle(): int
    {
        if (config('seo.demo_mode')) {
            $this->info('Demo mode - skipping live sync.');

            return self::SUCCESS;
        }

        $sites = Site::whereNotNull('google_account_id')->get();

        foreach ($sites as $site) {
            SyncSearchConsole::dispatch($site);
        }

        $this->info("Queued sync for {$sites->count()} site(s).");

        return self::SUCCESS;
    }
}
