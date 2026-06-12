<?php

namespace App\Http\Controllers;

use App\Models\Site;
use App\Services\ClickHouse\SearchAnalyticsRepository;
use App\Support\DateRange;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const PRESETS = [
        '28d' => 28,
        '90d' => 90,
        '180d' => 180,
        '365d' => 365,
    ];

    public function __invoke(Request $request, SearchAnalyticsRepository $repo): View
    {
        $sites = Site::orderBy('name')->get();
        $site = $sites->firstWhere('id', (int) $request->query('site')) ?? $sites->first();

        if (! $site) {
            return view('dashboard.empty');
        }

        $range = $this->resolveRange($request);
        $previous = $range->previous();

        $kpis = $repo->kpis($site->id, $range);
        $kpisPrev = $repo->kpis($site->id, $previous);

        return view('dashboard.index', [
            'sites' => $sites,
            'site' => $site,
            'range' => $range,
            'preset' => $request->query('preset', '90d'),
            'kpis' => $kpis,
            'deltas' => $this->deltas($kpis, $kpisPrev),
            'series' => $repo->timeSeries($site->id, $range),
            'topQueries' => $repo->topQueries($site->id, $range),
            'topPages' => $repo->topPages($site->id, $range),
            'countries' => $repo->byCountry($site->id, $range),
        ]);
    }

    private function resolveRange(Request $request): DateRange
    {
        $lag = config('seo.gsc_lag_days', 3);

        if ($request->filled('from') && $request->filled('to')) {
            return DateRange::make($request->query('from'), $request->query('to'));
        }

        $preset = $request->query('preset', '90d');
        $days = self::PRESETS[$preset] ?? 90;

        return DateRange::lastDays($days, $lag);
    }

    /** Percentage change current vs previous for each metric. */
    private function deltas(array $current, array $previous): array
    {
        $pct = function (float $now, float $was): ?float {
            if ($was == 0.0) {
                return $now == 0.0 ? 0.0 : null; // null = "new" (no baseline)
            }

            return round((($now - $was) / $was) * 100, 1);
        };

        return [
            'clicks' => $pct($current['clicks'], $previous['clicks']),
            'impressions' => $pct($current['impressions'], $previous['impressions']),
            'ctr' => $pct($current['ctr'], $previous['ctr']),
            // Lower position is better, so invert the sign for display semantics.
            'position' => $pct($current['position'], $previous['position']),
        ];
    }
}
