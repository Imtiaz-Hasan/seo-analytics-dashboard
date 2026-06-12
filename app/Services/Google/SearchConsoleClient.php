<?php

namespace App\Services\Google;

use Google\Client as GoogleClient;
use Google\Service\SearchConsole;
use Google\Service\SearchConsole\SearchAnalyticsQueryRequest;

/**
 * Thin wrapper over the Search Console API for the two things we need:
 * listing the properties a user can access, and querying search analytics.
 */
class SearchConsoleClient
{
    private SearchConsole $service;

    public function __construct(GoogleClient $client)
    {
        $this->service = new SearchConsole($client);
    }

    /**
     * Properties the connected account can read.
     *
     * @return array<int, array{url: string, permission: string}>
     */
    public function listProperties(): array
    {
        $response = $this->service->sites->listSites();

        $sites = [];
        foreach ($response->getSiteEntry() ?? [] as $entry) {
            if ($entry->getPermissionLevel() === 'siteUnverifiedUser') {
                continue;
            }
            $sites[] = ['url' => $entry->getSiteUrl(), 'permission' => $entry->getPermissionLevel()];
        }

        return $sites;
    }

    /**
     * Run a search analytics query for one page of results.
     *
     * @param  array<int, string>  $dimensions
     * @return array<int, \Google\Service\SearchConsole\ApiDataRow>
     */
    public function query(
        string $property,
        string $startDate,
        string $endDate,
        array $dimensions,
        int $rowLimit = 25000,
        int $startRow = 0,
    ): array {
        $request = new SearchAnalyticsQueryRequest();
        $request->setStartDate($startDate);
        $request->setEndDate($endDate);
        $request->setDimensions($dimensions);
        $request->setType('web');
        $request->setRowLimit($rowLimit);
        $request->setStartRow($startRow);

        $response = $this->service->searchanalytics->query($property, $request);

        return $response->getRows() ?? [];
    }
}
