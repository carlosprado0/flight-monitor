# ✈️ Flight Monitor

[Leia em português](README.pt.md)

Personal, single-user flight-fare monitor. It collects real fares through Ignav, keeps a price history in BRL, and sends Telegram alerts when an opportunity matches the configured rules. It never purchases tickets; price and availability must always be confirmed at the booking provider.

## Highlights

- Flexible searches: multiple origins, fixed or monthly dates, stop limit, passengers and travel preferences.
- Per-search priority, selected collection windows, daily request limits and temporary alert muting.
- Price history with current, lowest, highest and recent-average price context.
- Telegram alerts for target price, percentage drop, new historical low and relevant itinerary changes.
- Dashboard, flight filters, booking links when supplied by the provider, and revocable public offer links.
- Budget protection, call audit, conservative reconciliation and automatic pause after repeated route failures.
- GitHub Actions for scheduled collection, CI, migrations and weekly private backup artifacts.

## Stack

PHP **8.4+**, Laravel 13, Inertia.js 2, Vue 3, Vite, Chart.js, PostgreSQL 16, Neon, Ignav API, Telegram Bot API, Vercel and GitHub Actions.

## Architecture

```mermaid
flowchart LR
    GH[GitHub Actions] --> MON[flights:monitor]
    MON --> BUD[Daily budget guard]
    BUD --> IGN[Ignav]
    MON --> DB[(PostgreSQL / Neon)]
    MON --> ALR[Alert evaluator]
    ALR --> TG[Telegram]
    DB --> WEB[Laravel + Inertia + Vue]
```

Scheduled production collections run at **00h, 06h, 12h and 18h** in `America/Sao_Paulo`. A search may restrict itself to one or more of those windows; otherwise it participates in every window.

## Local setup

Requirements: PHP 8.4+ with `xml`, `pgsql`, `mbstring` and `zip`; Composer; Node.js; Docker.

```bash
cp .env.example .env
docker compose up -d postgres
composer install
npm install
php artisan key:generate
php artisan migrate
php artisan owner:create you@example.com --name="Your Name"
```

Start the application in separate terminals:

```bash
php artisan serve
npm run dev
```

Use the offline provider to validate the entire local flow without spending API calls:

```bash
php artisan flights:monitor --provider=fake
```

## Configuration

Never commit `.env`. Use `.env.example` as the source of variable names.

| Variable group | Purpose |
| --- | --- |
| `APP_*`, `LOG_*` | App identity, URL, timezone and logging |
| `DB_*`, `DATABASE_URL`, `DATABASE_URL_UNPOOLED` | PostgreSQL/Neon connection; use the unpooled URL for migrations and backups |
| `SESSION_*`, `CACHE_STORE`, `QUEUE_CONNECTION` | Local/session/cache/queue behaviour |
| `FLIGHT_PROVIDER`, `FLIGHT_MONITOR_TIMEZONE` | Provider and monitoring timezone |
| `IGNAV_*` | Explicit real-query opt-in, API key, quota and timeout |
| `TELEGRAM_*` | Bot, destination chat and authenticated command webhook |
| `FLIGHT_DAILY_DIGEST_TIME`, `FLIGHT_ALERT_COOLDOWN_HOURS` | Digest window and alert deduplication cooldown |
| `FLIGHT_FAILURE_PAUSE_THRESHOLD`, `FLIGHT_MONITOR_LOCK_SECONDS` | Failure pause threshold and concurrent-run lock |
| `FLIGHT_HEALTH_MAX_LAST_SUCCESS_HOURS`, `FLIGHT_MONITOR_STALE_AFTER_HOURS` | Health and stale-collection thresholds |
| `FLIGHT_PRICE_DETAIL_RETENTION_DAYS` | Detailed-price retention before daily aggregation |
| `FLIGHT_BACKUP_LAST_SUCCESS_AT` | Optional manually verified backup timestamp |

### Real data

Enable real collection only after configuring the Ignav and Telegram variables. Then verify Telegram explicitly:

```bash
php artisan telegram:test --confirm
```

## Commands

```bash
# Safety and diagnostics: does not call Ignav.
php artisan flights:diagnose
php artisan flights:diagnose --telegram

# Monitoring.
php artisan flights:monitor --dry-run
php artisan flights:monitor --provider=fake
php artisan flights:monitor --provider=ignav --digest=auto
php artisan flights:monitor --provider=ignav --digest=yes --force

# Budget, retention and notification recovery.
php artisan flights:reconcile-budget
php artisan flights:reconcile-provider-usage 42 --date=YYYY-MM-DD
php artisan flights:retain-history
php artisan telegram:retry-failed

# Database and quality checks.
php artisan migrations:check
composer lint
composer test
npm run build
```

Do not interrupt a real collection with `Ctrl+C`: a request that already started can be billable and remains conservatively reserved until reconciliation.

## Alerts and collection rules

- A target-price alert is sent when the latest BRL fare is at or below the search target.
- A percentage-drop alert requires a valid previous price and respects the configured threshold.
- A historical-low alert is emitted only when the fare is strictly lower than previous observations for that result.
- An itinerary-change alert identifies a relevant change in stops, duration or airline codes.
- Alerts are deduplicated inside the cooldown window. `silent` or a future `muted_until` suppresses immediate alerts while collection continues.
- The planner distributes remaining daily quota over the remaining windows and favours searches with fewer calls today, then their explicit priority.

## Production

1. Configure the production environment variables in Vercel.
2. Store the required values as GitHub Actions repository secrets for monitor, migration and backup workflows.
3. Run `.github/workflows/migrate-production.yml` manually after every new migration; it requires the `MIGRATE` confirmation.
4. Confirm `/health`, login, Dashboard and a flight detail page after deployment.
5. Use `.github/workflows/monitor-flights.yml` for scheduled runs; GitHub Actions schedules are best-effort and may be delayed.

The weekly backup workflow creates a private artifact. Restore instructions are in [docs/BACKUP_RESTORE.md](docs/BACKUP_RESTORE.md).

## Testing

```bash
composer lint
composer test
npm run build

# Requires the local PostgreSQL configured in .env.
CACHE_STORE=array SESSION_DRIVER=array php vendor/bin/phpunit --no-configuration --bootstrap vendor/autoload.php --group integration tests
```

CI runs unit checks, an isolated PostgreSQL integration suite, the frontend build, migrations and formatting checks. No real Ignav request is made during CI.

## Operational limits

- The Ignav quota is intentionally protected conservatively.
- A provider timeout or temporary outage can still make one scheduled run fail; inspect Monitoring and the GitHub Actions run before forcing another collection.
- Public offer links are revocable but are visible to anyone holding an active link.
- Final price, baggage and availability are always confirmed at the airline or agency.
