<?php

namespace App\Console\Commands;

use App\Models\Alert;
use App\Services\ClickHouse\SearchAnalyticsRepository;
use App\Support\DateRange;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Evaluates each active alert rule by comparing the most recent `window_days` to
 * the window immediately before it. Fires a notification when the configured
 * metric moves against the rule by more than `threshold_pct`.
 *
 * Deliberately simple: a notification hook, not a full alerting engine.
 */
class CheckAlerts extends Command
{
    protected $signature = 'alerts:check';

    protected $description = 'Evaluate alert rules and notify on significant metric changes.';

    public function handle(SearchAnalyticsRepository $repo): int
    {
        $alerts = Alert::with('site')->where('is_active', true)->get();

        foreach ($alerts as $alert) {
            if (! $alert->site) {
                continue;
            }

            $range = DateRange::lastDays($alert->window_days, config('seo.gsc_lag_days', 3));
            $current = $repo->kpis($alert->site->id, $range)[$alert->metric] ?? 0;
            $previous = $repo->kpis($alert->site->id, $range->previous())[$alert->metric] ?? 0;

            if ($previous == 0) {
                continue; // no baseline to compare against
            }

            $changePct = round((($current - $previous) / $previous) * 100, 1);

            $fired = $alert->direction === 'drop'
                ? $changePct <= -$alert->threshold_pct
                : $changePct >= $alert->threshold_pct;

            if ($fired) {
                $this->notify($alert, $current, $previous, $changePct);
                $alert->update(['last_triggered_at' => now()]);
            }
        }

        $this->info('Alert check complete.');

        return self::SUCCESS;
    }

    private function notify(Alert $alert, float $current, float $previous, float $changePct): void
    {
        $message = sprintf(
            '[SEO Alert] %s %s on "%s": %s%% over %d days (%.2f → %.2f).',
            ucfirst($alert->metric),
            $alert->direction,
            $alert->site->name,
            $changePct,
            $alert->window_days,
            $previous,
            $current,
        );

        Log::warning($message);

        if ($email = config('seo.admin.email')) {
            Mail::raw($message, fn ($m) => $m->to($email)->subject('SEO Alert: '.$alert->site->name));
        }

        if ($webhook = config('services.alert_webhook')) {
            Http::post($webhook, ['text' => $message]);
        }

        $this->warn($message);
    }
}
