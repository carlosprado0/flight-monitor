# ✈️ Flight Monitor

A personal flight price monitor. It tracks fares on the routes and dates I care about, keeps the full price history, converts everything to BRL using the Central Bank's PTAX rate, and notifies me on Telegram when a price rule is hit.

I built it to stop checking flight sites by hand while planning a move from Brazil to Dublin in 2027. It is a single-user tool and it never buys tickets: fares and booking links are whatever the provider returned at collection time.

<!-- TODO: dashboard screenshot (price history chart) -->
<!-- TODO: Telegram screenshot (daily digest + price alert with the offer button) -->

## Highlights

- **Flexible searches:** multiple origins, one destination, exact or flexible dates, stop limits, passengers, airline/OTA preferences.
- **Price history:** chart, lowest price ever seen, and change since the first collection.
- **Smart alerts:** target price and percentage drop, with deduplication and cooldown.
- **Telegram:** daily digest and price alerts, each with a button that opens the offer detail.
- **Shareable offers:** public, revocable links per flight.
- **Flight filters** by price, stops, airline and departure time.
- **Cost protection:** daily call limit per search, even with several origins; every paid call is reserved before it is made.
- **Collection planning:** economic, standard, and priority searches are ordered before each run and the Dashboard previews their expected request cost.
- **Data quality:** fare state, original currency, PTAX conversion metadata, source, and collection time are visible on each offer.
- **Resilience:** audited API calls per search and origin, conservative reconciliation of interrupted runs, and automatic pause of a search after consecutive failures (with a Telegram notice).

## Architecture

```mermaid
flowchart LR
    GH[GitHub Actions<br/>00h / 06h / 12h / 18h BRT] --> MON[flights:monitor]
    MON --> BUD[Budget guard<br/>reserve before call]
    BUD --> PRV{Flight provider}
    PRV --> IGN[Ignav]
    PRV --> FAKE[Fake provider<br/>offline demo]
    MON --> FX[PTAX to BRL]
    MON --> DB[(PostgreSQL / Neon)]
    MON --> ALR[Alert rules<br/>target price, % drop]
    ALR --> TG[Telegram bot]
    DB --> WEB[Dashboard<br/>Laravel + Inertia + Vue]
```

### Engineering decisions

- **Spend control first.** Paid API calls are the main risk, so each call is reserved against a daily budget before it leaves the app. Flexible searches can use more than one call per origin (calendar first, then the exact fare); hitting the search limit blocks new calls for that route without pausing the search.
- **Conservative reconciliation.** Interrupted calls keep their reservation until reconciled, because a call that started may have been billed. A scheduled command (`flights:reconcile-budget`) cleans these up without refunding credits the provider has not confirmed.
- **History without unlimited growth.** Detailed observations are kept for a configurable period; older non-alert observations become daily min/max/average summaries.
- **Failure isolation.** A route-specific failure increments a consecutive-failure counter and eventually pauses that search. A missing budget or an invalid credential is treated as a global run failure, not as a route failure.
- **Provider abstraction.** Flight APIs change plans or disappear (Amadeus Self-Service shut down in 2026). The data source sits behind an interface, and a fake provider lets the whole pipeline run offline.
- **Safe by default.** Real requests are disabled until explicitly enabled, and secrets never go to logs or the repository.
- **Revocable sharing.** Public flight links use random tokens and can be revoked at any time.

## Tech stack

PHP 8.3+, Laravel 13, Inertia.js 2, Vue 3, Vite, Chart.js, PostgreSQL 16 (local) / Neon (production), Ignav API, Telegram Bot API, Vercel (web app), GitHub Actions (scheduled collection, CI, weekly database backup).

## Try it locally (no credentials needed)

Requirements: PHP with the `xml`, `pgsql`, `mbstring` and `zip` extensions, Composer, Node.js and Docker.

```bash
cp .env.example .env
docker compose up -d postgres
composer install
npm install
php artisan key:generate
php artisan migrate
php artisan owner:create you@example.com --name="Your Name"
```

Then, in separate terminals:

```bash
php artisan serve
npm run dev
```

Open `http://127.0.0.1:8000`, sign in, create a search, and generate demo data with the fake provider (no network, no alerts):

```bash
php artisan flights:monitor --provider=fake
```

## Configuration

`.env` is local and must never be committed. Use `.env.example` as the reference, and keep tokens, keys, connection URLs and chat IDs out of commits, issues and public logs.

| Variable | Purpose |
| --- | --- |
| `APP_*`, `LOG_*` | App identity, URL, timezone and logging |
| `DB_*`, `DATABASE_URL`, `DATABASE_URL_UNPOOLED` | PostgreSQL connection (on Neon, use the direct URL for migrations) |
| `DB_EMULATE_PREPARES` | Compatibility with Neon's pooled connection |
| `SESSION_*`, `CACHE_STORE` | Session and cache |
| `QUEUE_CONNECTION`, `DB_QUEUE_*` | Queue driver (keep `sync` if there is no permanent worker) |
| `FLIGHT_PROVIDER`, `FLIGHT_MONITOR_TIMEZONE` | Active provider and monitoring timezone |
| `IGNAV_*` | API key, explicit opt-in for real requests, and consumption limits |
| `TELEGRAM_*` | Bot credentials and destination chat |
| `TELEGRAM_WEBHOOK_SECRET` | Secret used only by the authenticated Telegram command webhook |
| `FLIGHT_DAILY_DIGEST_TIME`, `FLIGHT_ALERT_COOLDOWN_HOURS` | Digest time and alert deduplication window |
| `FLIGHT_FAILURE_PAUSE_THRESHOLD` | Consecutive failures before a search is paused |
| `FLIGHT_PRICE_DETAIL_RETENTION_DAYS` | Days of detailed price observations retained before daily consolidation |

### Enabling real data

1. Set a valid Ignav key, explicitly enable real requests, and set a daily limit that matches your account.
2. Start a conversation with your Telegram bot and verify the setup:

   ```bash
   php artisan telegram:test --confirm
   ```

## Commands

```bash
# No network, nothing is written.
php artisan flights:monitor --dry-run

# Demo with fictional data; never sends alerts.
php artisan flights:monitor --provider=fake

# Real collection, with the digest sent automatically in the 06h window.
php artisan flights:monitor --provider=ignav --digest=auto

# Force a digest on a manual run.
php artisan flights:monitor --provider=ignav --digest=yes --force

# Queue a collection on the configured queue driver.
php artisan flights:monitor --provider=ignav --digest=auto --queued

# Conservatively reconcile old interrupted reservations.
php artisan flights:reconcile-budget

# Record the total shown in the Ignav dashboard for a given day.
php artisan flights:reconcile-provider-usage 42 --date=2026-11-23

# Consolidate old non-alert observations into daily price summaries.
php artisan flights:retain-history

# Quality checks.
composer lint
composer test
npm run build
```

> Do not interrupt a real collection with `Ctrl+C`: a call that already started may have been billed and stays reserved until reconciliation.

### Telegram commands

With `TELEGRAM_WEBHOOK_SECRET` configured, point the Bot API webhook to `/telegram/webhook` using that same secret token. The owner chat can then use `/status`, `/pesquisas`, `/pausar ID` and `/retomar ID`. Failed alert deliveries retry at most three times and never retry a message already marked as sent.

## Scheduling and queue

Scheduled events run in the configured timezone (`America/Sao_Paulo` by default):

| Time | Action |
| --- | --- |
| 05h, 11h, 17h | Reconcile pending reservations |
| 04h30 | Consolidate old detailed price observations |
| 00h, 06h, 12h, 18h | Collect flights (the 06h run also sends the daily digest) |

For continuous local execution use `php artisan schedule:work`, or a cron entry on a traditional server:

```cron
* * * * * cd /path/to/flight-monitor && php artisan schedule:run >> /dev/null 2>&1
```

In production, `.github/workflows/monitor-flights.yml` runs the collections (03h, 09h, 15h and 21h UTC, which is 00h, 06h, 12h and 18h in São Paulo at UTC-3) and notifies on Telegram if a run fails.

The queue is optional. To enable it, run the migrations, set `QUEUE_CONNECTION=database`, and keep a worker running:

```bash
php artisan queue:work --tries=2 --timeout=840
```

On Vercel and GitHub Actions keep `QUEUE_CONNECTION=sync` unless there is a persistent worker.

## Data model

| Tables | Purpose |
| --- | --- |
| `flight_searches`, `flight_search_origins` | Monitoring rules and their origins |
| `flight_itineraries`, `flight_search_results`, `flight_price_observations`, `flight_price_daily_summaries` | Offers, per-search results, detailed and consolidated price history |
| `api_budgets`, `provider_api_usages` | Daily budget and per-search/origin call audit |
| `monitoring_runs` | Status, metrics, failures and offer counts per cycle |
| `price_alerts`, `notification_logs` | Alert deduplication and message tracking |
| `jobs`, `failed_jobs` | Optional database queue |

The dashboard shows per-route consumption only for calls made after the migration that added the search/origin link; older records are preserved without that classification.

## Production: Neon, Vercel and GitHub Actions

1. Set the production variables on Vercel, including `APP_URL`, `APP_KEY`, `DATABASE_URL`, session, Ignav and Telegram.
2. For production migrations, use the manual `.github/workflows/migrate-production.yml` workflow and enter `MIGRATE` as confirmation. It uses Neon's direct connection and checks for pending migrations.
3. If needed, the equivalent local command uses Neon's direct connection:

   ```bash
   flight_monitor_direct_url="$(sed -n 's/^DATABASE_URL_UNPOOLED=//p' .env | head -n 1)"
   DATABASE_URL="$flight_monitor_direct_url" php artisan migrate --force
   ```

4. Add the secrets used by `.github/workflows/monitor-flights.yml`, plus `DATABASE_URL_UNPOOLED` for the weekly backup and migration workflow.
5. Deploy and confirm `/health`, login, the dashboard and a flight page before enabling new collections.

`.github/workflows/backup-database.yml` creates a weekly backup as a private artifact with short retention. Download and keep important copies somewhere safe.

## Testing

```bash
composer lint
composer test
npm run build
```

CI runs integration tests against an isolated PostgreSQL and a mocked Ignav, with no real credentials. They cover authentication, public links and revocation, the budget, reconciliation, and the provider response format.

## Known limitations

- GitHub Actions may delay or disable schedules after inactivity and has no cron SLA.
- The budget is deliberately conservative: interrupted calls do not return credits without provider confirmation.
- Public links use random tokens and can be revoked, but anyone who receives a link can view that flight while it is active.
- Availability and final prices must always be confirmed with the airline or agency.
- Two-factor authentication for GitHub, Vercel and Neon is an account-level manual step; enable it before relying on production automation.

<!-- TODO: add LICENSE -->
