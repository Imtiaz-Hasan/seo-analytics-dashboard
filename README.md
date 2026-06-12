# SEO Analytics Dashboard

> A self-hosted, open-source SEO analytics dashboard. Connect Google Search Console, sync your data into ClickHouse, and visualise clicks, impressions, CTR and average position over time - an open-source alternative to paid SEO dashboards.

Runs entirely on your own infrastructure. One `docker compose up` brings up the app, database, analytics store, queue worker and scheduler - and lands you on a **populated demo dashboard** with no Google account required.

---

## Features

- 🔌 **Google Search Console** OAuth connection, multi-site (one install, many properties).
- 🗄️ **ClickHouse-backed analytics** - fast aggregations over months of daily data.
- ⏱️ **Scheduled background sync** (queue worker + scheduler) with manual "Sync now".
- 📊 **Dashboard**: clicks, impressions, CTR, average position over time with period-over-period deltas; top queries; top pages; country breakdown; date-range presets.
- 🧪 **Demo mode** - realistic generated data so the dashboard looks alive instantly.
- 🔔 **Simple alerting** - get notified when a metric drops week-over-week.
- 🌗 Tailwind UI, Blade + Alpine + Chart.js, light/dark mode.
- 🔐 Single-admin login; OAuth tokens encrypted at rest.

GA4 is scaffolded as a connector stub (see *Extending to GA4*); v1 focuses on Search Console.

---

## Screenshots

**Dashboard** - KPIs with period-over-period deltas, an interactive time-series chart, and top queries / pages / countries.

![Dashboard](docs/screenshots/dashboard.png)

| Sign in | Sites |
| --- | --- |
| ![Login](docs/screenshots/login.png) | ![Sites](docs/screenshots/sites.png) |

<details>
<summary>🌙 Dark mode</summary>

![Dashboard - dark mode](docs/screenshots/dashboard-dark.png)

</details>

---

## Quick start (5 minutes)

Requires **Docker** (Desktop or Engine + Compose v2). Nothing else - no PHP, MySQL or ClickHouse on the host.

```bash
git clone https://github.com/your-org/seo-analytics-dashboard.git
cd seo-analytics-dashboard
cp .env.example .env
docker compose up
```

Then open **http://localhost:8000** and log in:

- **Email:** `admin@example.com`
- **Password:** `password`

`DEMO_MODE=true` (the default) seeds ~12 months of fake Search Console data, so the dashboard is fully populated on first load. Change the admin credentials in `.env` before exposing it anywhere.

First boot builds the image and waits for ClickHouse/MySQL health checks; subsequent `docker compose up` is near-instant.

---

## Connecting Google Search Console

1. In the [Google Cloud Console](https://console.cloud.google.com): create a project, enable the **Search Console API**, and create an **OAuth client ID** (type: Web application).
2. Add the redirect URI `http://localhost:8000/google/callback` (match `GOOGLE_REDIRECT_URI`).
3. Put the credentials in `.env` and turn demo mode off:
   ```env
   DEMO_MODE=false
   GOOGLE_CLIENT_ID=your-client-id.apps.googleusercontent.com
   GOOGLE_CLIENT_SECRET=your-secret
   ```
4. `docker compose up -d` again, go to **Sites → Connect Google account**, authorise, pick your properties, and an initial sync is queued automatically. After that the scheduler syncs daily.

---

## Architecture

```
Browser ──▶ Laravel app (Blade + Alpine + Chart.js)
                │  reads
                ▼
            ClickHouse  ◀── queue worker (SyncSearchConsole job) ◀── Google Search Console API
                ▲                         ▲
   app data    │                         │ scheduled daily
   (MySQL): users, sites, OAuth tokens,  └── scheduler (php artisan schedule:work)
            sync runs, alert rules
```

**Why two data stores?** Relational app data (users, sites, encrypted OAuth tokens, sync history, alert rules) lives in **MySQL**. Time-series analytics live in **ClickHouse**, a column store built for exactly this: `GROUP BY`/`SUM` over millions of daily rows returns in milliseconds, and it compresses append-only data extremely well.

**Why ClickHouse specifically?** Search Console data is high-cardinality (query × page × country × device × day) and append-only - the worst case for a row store, the best case for a column store. The single `search_analytics` table uses `ReplacingMergeTree(version)` so re-syncing a date range overwrites rather than duplicates, partitioned by month for fast range scans. Average position is impression-weighted (`sum(position*impressions)/sum(impressions)`), matching how Search Console reports it.

Key code:
- `app/Services/ClickHouse/` - connection client, query repository.
- `app/Services/Google/` - OAuth, Search Console client, GA4 stub.
- `app/Jobs/SyncSearchConsole.php` - chunked fetch → ClickHouse insert.
- `database/clickhouse/schema.sql` - the analytics table.

---

## Extending to GA4

The OAuth flow already requests the `analytics.readonly` scope, so no re-authorisation is needed. To add Google Analytics 4:

1. `composer require google/analytics-data`
2. Implement `app/Services/Google/Ga4Client.php` (currently a stub) using `BetaAnalyticsDataClient` and `runReport()`.
3. Add a `ga4_metrics` ClickHouse table mirroring `search_analytics`, a sync job, and a dashboard panel.
4. Store each site's GA4 property id in the existing `sites.ga4_property_id` column.

---

## Local development without Docker

You can run the PHP app on the host if you have PHP 8.2+ and a MySQL; point `CLICKHOUSE_HOST` at any ClickHouse instance. The app/auth tests run without ClickHouse; analytics tests skip automatically when ClickHouse is unreachable.

```bash
composer install
npm install && npm run build
php artisan migrate --seed
php artisan serve
# in separate shells: php artisan queue:work   and   php artisan schedule:work
```

---

## Running tests

```bash
docker compose exec app php artisan test
```

---

## License

[MIT](LICENSE).
