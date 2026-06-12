<?php

namespace App\Services\Google;

use Google\Client as GoogleClient;

/**
 * GA4 (Google Analytics Data API) connector - STUB for v1.
 *
 * The OAuth flow already requests the `analytics.readonly` scope (see GoogleOAuth),
 * so no re-authorisation is needed to light this up. To implement:
 *
 *   1. composer require google/analytics-data
 *   2. Build a BetaAnalyticsDataClient from $this->client's credentials.
 *   3. runReport() for metrics like sessions, totalUsers, screenPageViews and
 *      dimensions like date, sessionDefaultChannelGroup, pagePath.
 *   4. Store results in a `ga4_metrics` ClickHouse table (mirror the
 *      search_analytics shape) and add a GA4 panel to the dashboard.
 *
 * See the "Extending to GA4" section of the README for the full walkthrough.
 */
class Ga4Client
{
    public function __construct(private GoogleClient $client)
    {
    }

    /**
     * @param  string  $propertyId  GA4 numeric property id, e.g. "properties/123456789"
     */
    public function runReport(string $propertyId, string $startDate, string $endDate): array
    {
        throw new \RuntimeException(
            'GA4 connector is not implemented in v1. See the "Extending to GA4" section of the README.'
        );
    }
}
