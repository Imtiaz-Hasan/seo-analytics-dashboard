<?php

namespace App\Services\ClickHouse;

use App\Support\DateRange;

/**
 * All dashboard reads against the ClickHouse `search_analytics` table.
 *
 * Conventions:
 *  - FINAL collapses ReplacingMergeTree duplicates before aggregating.
 *  - Average position is impression-weighted: sum(position*impressions)/sum(impressions),
 *    matching how Search Console reports site-level average position.
 *  - Sums are computed in an inner subquery (aliased to names that do NOT collide
 *    with column names - clicks_sum, impr_sum, pos_wsum) and the ratios (CTR,
 *    position) are computed in the outer query. This avoids ClickHouse's
 *    ILLEGAL_AGGREGATION error: if a sum() alias reuses a column name (e.g.
 *    sum(impressions) AS impressions), a later reference to that column inside
 *    another aggregate - like sum(position * impressions) - resolves to the alias
 *    and nests one aggregate inside another.
 */
class SearchAnalyticsRepository
{
    public function __construct(private ClickHouseClient $client)
    {
    }

    /** Headline totals for a site over a date range. */
    public function kpis(int $siteId, DateRange $range): array
    {
        $row = $this->client->selectOne(
            'SELECT
                clicks_sum AS clicks,
                impr_sum AS impressions,
                if(impr_sum = 0, 0, clicks_sum / impr_sum) AS ctr,
                if(impr_sum = 0, 0, pos_wsum / impr_sum) AS position
             FROM (
                SELECT
                    sum(clicks) AS clicks_sum,
                    sum(impressions) AS impr_sum,
                    sum(position * impressions) AS pos_wsum
                FROM search_analytics FINAL
                WHERE site_id = :site AND date >= :from AND date <= :to
             )',
            $this->bindings($siteId, $range),
        );

        return $this->normaliseTotals($row);
    }

    /** Daily series for charting. */
    public function timeSeries(int $siteId, DateRange $range): array
    {
        return array_map($this->mapMetricRow(...), $this->client->select(
            'SELECT
                date,
                clicks_sum AS clicks,
                impr_sum AS impressions,
                if(impr_sum = 0, 0, clicks_sum / impr_sum) AS ctr,
                if(impr_sum = 0, 0, pos_wsum / impr_sum) AS position
             FROM (
                SELECT
                    date,
                    sum(clicks) AS clicks_sum,
                    sum(impressions) AS impr_sum,
                    sum(position * impressions) AS pos_wsum
                FROM search_analytics FINAL
                WHERE site_id = :site AND date >= :from AND date <= :to
                GROUP BY date
             )
             ORDER BY date',
            $this->bindings($siteId, $range),
        ));
    }

    public function topQueries(int $siteId, DateRange $range, int $limit = 25): array
    {
        return $this->topBy('query', $siteId, $range, $limit);
    }

    public function topPages(int $siteId, DateRange $range, int $limit = 25): array
    {
        return $this->topBy('page', $siteId, $range, $limit);
    }

    public function byCountry(int $siteId, DateRange $range, int $limit = 10): array
    {
        return $this->topBy('country', $siteId, $range, $limit);
    }

    /** Generic "top N by clicks" grouped on a single dimension. */
    private function topBy(string $dimension, int $siteId, DateRange $range, int $limit): array
    {
        $rows = $this->client->select(
            "SELECT
                label,
                clicks_sum AS clicks,
                impr_sum AS impressions,
                if(impr_sum = 0, 0, clicks_sum / impr_sum) AS ctr,
                if(impr_sum = 0, 0, pos_wsum / impr_sum) AS position
             FROM (
                SELECT
                    {$dimension} AS label,
                    sum(clicks) AS clicks_sum,
                    sum(impressions) AS impr_sum,
                    sum(position * impressions) AS pos_wsum
                FROM search_analytics FINAL
                WHERE site_id = :site AND date >= :from AND date <= :to AND {$dimension} != ''
                GROUP BY {$dimension}
             )
             ORDER BY clicks_sum DESC
             LIMIT {$limit}",
            $this->bindings($siteId, $range),
        );

        return array_map($this->mapMetricRow(...), $rows);
    }

    private function bindings(int $siteId, DateRange $range): array
    {
        return [
            'site' => $siteId,
            'from' => $range->from->toDateString(),
            'to' => $range->to->toDateString(),
        ];
    }

    /** Cast a row that may carry a `date` or `label` plus the four metrics. */
    private function mapMetricRow(array $r): array
    {
        $row = [
            'clicks' => (int) $r['clicks'],
            'impressions' => (int) $r['impressions'],
            'ctr' => (float) $r['ctr'],
            'position' => round((float) $r['position'], 2),
        ];

        if (array_key_exists('date', $r)) {
            $row = ['date' => $r['date']] + $row;
        }
        if (array_key_exists('label', $r)) {
            $row = ['label' => $r['label']] + $row;
        }

        return $row;
    }

    private function normaliseTotals(?array $row): array
    {
        return [
            'clicks' => (int) ($row['clicks'] ?? 0),
            'impressions' => (int) ($row['impressions'] ?? 0),
            'ctr' => (float) ($row['ctr'] ?? 0),
            'position' => round((float) ($row['position'] ?? 0), 2),
        ];
    }
}
