<?php

namespace App\Services\Demo;

use App\Services\ClickHouse\ClickHouseClient;
use Carbon\CarbonImmutable;

/**
 * Generates ~12 months of realistic fake Search Console data straight into
 * ClickHouse so the dashboard looks alive in demo mode - no Google account needed.
 *
 * The shape is intentionally believable: a gentle upward traffic trend, weekly
 * seasonality (weekends dip), gradually improving average position, and CTR that
 * tracks position. It is fake but not random noise.
 */
class DemoDataGenerator
{
    private const QUERIES = [
        'best running shoes', 'marathon training plan', 'how to improve 5k time',
        'trail running tips', 'running shoes for flat feet', 'beginner running guide',
        'carbon plate shoes', 'recovery after long run', 'best gps running watch',
        'running form drills', 'half marathon pace chart', 'running injury prevention',
    ];

    private const PAGES = [
        'https://demo.example.com/', 'https://demo.example.com/best-running-shoes',
        'https://demo.example.com/marathon-training', 'https://demo.example.com/5k-tips',
        'https://demo.example.com/trail-running', 'https://demo.example.com/gear/watches',
        'https://demo.example.com/guides/beginners', 'https://demo.example.com/recovery',
    ];

    private const COUNTRIES = ['usa', 'gbr', 'ind', 'can', 'aus', 'deu'];

    private const DEVICES = ['DESKTOP', 'MOBILE', 'TABLET'];

    public function __construct(private ClickHouseClient $client)
    {
    }

    public function generate(int $siteId, int $days = 365): int
    {
        $end = CarbonImmutable::today()->subDays(config('seo.gsc_lag_days', 3));
        $version = time();
        $columns = ['site_id', 'date', 'query', 'page', 'country', 'device', 'clicks', 'impressions', 'position', 'version'];

        $batch = [];
        $total = 0;

        for ($d = $days - 1; $d >= 0; $d--) {
            $date = $end->subDays($d);
            $progress = ($days - $d) / $days;            // 0 → 1 over the year
            $weekday = (int) $date->dayOfWeek;           // 0 Sun … 6 Sat
            $weekendDip = in_array($weekday, [0, 6], true) ? 0.7 : 1.0;

            foreach (self::QUERIES as $i => $query) {
                $page = self::PAGES[$i % count(self::PAGES)];

                // Position improves (number decreases) as the year progresses.
                $basePosition = max(1.5, 18 - ($i * 0.4) - ($progress * 6));

                foreach ($this->sample(self::COUNTRIES, 3) as $country) {
                    foreach ($this->sample(self::DEVICES, 2) as $device) {
                        $position = round($basePosition + mt_rand(-100, 100) / 100, 2);
                        $ctr = $this->ctrForPosition($position);

                        $impressions = (int) round(
                            (120 + $i * 8) * (0.6 + $progress) * $weekendDip
                            * ($country === 'usa' ? 2.2 : 1.0)
                            * ($device === 'MOBILE' ? 1.6 : 1.0)
                            * (mt_rand(80, 120) / 100)
                        );
                        $clicks = (int) round($impressions * $ctr);

                        $batch[] = [$siteId, $date->toDateString(), $query, $page, $country, $device, $clicks, $impressions, $position, $version];
                        $total++;

                        if (count($batch) >= 2000) {
                            $this->client->insert('search_analytics', $batch, $columns);
                            $batch = [];
                        }
                    }
                }
            }
        }

        if ($batch !== []) {
            $this->client->insert('search_analytics', $batch, $columns);
        }

        return $total;
    }

    /** Approximate organic CTR by position (rank 1 ~30%, decaying). */
    private function ctrForPosition(float $position): float
    {
        return round(max(0.005, 0.32 * exp(-0.35 * ($position - 1))), 4);
    }

    /** Pick the first N of a shuffled copy (varies the dimension mix per day). */
    private function sample(array $items, int $n): array
    {
        $copy = $items;
        shuffle($copy);

        return array_slice($copy, 0, $n);
    }
}
