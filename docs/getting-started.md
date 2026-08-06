# Getting started

## Requirements

- PHP 8.3+
- Laravel 11, 12, or 13
- [Laravel Horizon](https://laravel.com/docs/horizon) 5.x recommended (Redis queues)
- A database for Deck’s execution log
- Redis for queues and for cancel/block flags (typically the same instance as Horizon)

Deck works without Horizon for basic recording; Horizon unlocks workload snapshots, failed-job retry, and unprocessed-queue detection.

## Choosing a package

Deck ships as two installable packages — pick one per deployable:

| Install | You get | Local database? | Dashboard? |
| --- | --- | --- | --- |
| **`deck/deck`** | The full self-hosted app: `/deck` dashboard, durable local history, and an optional Deck Cloud connection | Yes | Yes |
| **`deck/cloud`** | A slim agent: streams job executions, worker snapshots, and remote commands to Deck Cloud only | No | No |

Both talk to Deck Cloud with the same `DECK_API_KEY`. Use `deck/deck` for a self-hosted dashboard; use `deck/cloud` on worker boxes (or any app) where you only use Deck Cloud and don't want a local dashboard or `deck_*` tables. (`deck/deck` already includes the agent, so you never install both.)

## Install (full app)

```bash
composer require deck/deck
php artisan deck:install
php artisan migrate
```

`deck:install` publishes `config/deck.php` and precompiled CSS to `public/vendor/deck`. Deck's migrations run from the package itself, so `php artisan migrate` creates the `deck_*` tables — nothing to publish.

Open `/deck` (prefix: `deck.route_prefix`).

## Install (slim agent, Deck Cloud only)

For an app or worker box that should stream to Deck Cloud without a local dashboard or database, install the agent instead of `deck/deck`:

```bash
composer require deck/cloud
```

No `deck:install`, no migration, no `deck_*` tables. Set your identity and API key (below) and the agent starts reporting. See [Deck Cloud](deck-cloud.md).

**Deck does not run queue workers.** Keep `php artisan horizon` or `php artisan queue:work` running — installing Deck only adds observability and controls on top of your existing queue.

### Dedicated database

For busy apps, use a separate connection — see [Production → Dedicated database](production.md#dedicated-database-recommended).

### Horizon authorization

By default Deck uses **the same authorization as Horizon** (`Horizon::auth()` / `viewHorizon` gate).

`deck:install` can add middleware so the first visit to `/horizon` offers **Deck** or **Horizon**. Set `DECK_HORIZON_PROMPT=false` to disable. Horizon’s runtime (`php artisan horizon`) is never affected.

### UI assets

The dashboard ships **precompiled Tailwind CSS** — no Vite setup in your app. Re-run `deck:install --force` after upgrading the package.

## Identity (recommended)

```env
DECK_PROJECT=billing-api
DECK_ENVIRONMENT=production
```

Stable values per deployable keep stats and history from colliding across apps and environments.

## Deck Cloud (optional)

```env
DECK_API_KEY=your-agent-token
```

See [Deck Cloud](deck-cloud.md). Overview: [deckapp.cloud](https://deckapp.cloud).

## Next steps

- [Usage](usage.md) — dashboard, cancel, block, retry
- [Production](production.md) — retention, Redis, security
- [Configuration](configuration.md) — environment variables
