-- ClickHouse schema for SEO analytics.
--
-- A single wide, append-only fact table holds every Search Console row across all
-- dimensions. We aggregate at query time (GROUP BY) rather than maintaining many
-- pre-rolled tables - simpler to reason about and plenty fast for this volume.
--
-- ReplacingMergeTree(version) deduplicates rows with the same sort key, keeping the
-- highest `version`. Re-syncing a date range therefore overwrites rather than
-- duplicates. Reads that must be exact use the FINAL modifier.

CREATE TABLE IF NOT EXISTS search_analytics
(
    site_id      UInt32,
    date         Date,
    query        String,
    page         String,
    country      String,
    device       String,
    clicks       UInt32,
    impressions  UInt32,
    position     Float32,
    version      UInt64
)
ENGINE = ReplacingMergeTree(version)
PARTITION BY toYYYYMM(date)
ORDER BY (site_id, date, query, page, country, device);
