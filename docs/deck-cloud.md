# Deck Cloud

**One operations dashboard for every Laravel app — without replacing Horizon or moving your queues.**

Horizon and Redis stay on your infrastructure. A Deck **agent** in each app talks to [Deck Cloud](https://deckapp.cloud), where operators manage many services. You get that agent either way you install:

- **`deck/deck`** — the full self-hosted app *plus* the agent (local dashboard **and** Cloud).
- **`deck/cloud`** — a slim, agent-only install: streams to Cloud with no local dashboard or database. Ideal for worker boxes or apps that only use Deck Cloud.

Pick one per deployable — see [Choosing a package](getting-started.md#choosing-a-package). Everything below applies to both.

## What you get

| On each app (self-hosted) | On Deck Cloud (hosted) |
|---------------------------|-------------------------|
| `/deck` for local history and incidents | **One URL** for every project and environment |
| Horizon for workers and throughput | Worker snapshots and queue workload |
| Cancel/block flags in **your** Redis | **Remote commands** — cancel, block, drain |
| Per-app alerts and search | Cross-app signals (roadmap) |

## How it works

```text
  billing-api (prod) ──┐
  billing-api (staging)├──► Deck Cloud  ◄── you
  notifications (prod)─┘         ▲
                                 │ HTTPS (API key)
  Each app: deck package ────────┘   workers · commands · events
  Each app: Horizon / Redis (unchanged)
```

1. Install `deck/deck` (full app) or `deck/cloud` (slim agent) in each Laravel app.
2. Set stable `DECK_PROJECT` and `DECK_ENVIRONMENT` per deployable.
3. Add a **Deck Cloud API key** — the agent enables automatically.
4. Open Cloud, filter by project and environment, act on queues from one place.

With `deck/deck`, the in-app dashboard shows a **Cloud connection** indicator when linked; a `deck/cloud` agent has no local dashboard but reports and applies commands identically. Remote commands use the same primitives as locally: cooperative cancel, block class, cancel pending, and more.

## Connect an app

```env
DECK_PROJECT=billing-api
DECK_ENVIRONMENT=production
DECK_API_KEY=your-agent-token
```

That is enough for worker ingest, command polling, and execution event sync.

| Variable | Default | Purpose |
|----------|---------|---------|
| `DECK_API_KEY` | — | Agent token; enables Cloud when set |
| `DECK_CLOUD_URL` | `http://deck.test` (local) / `https://deckapp.cloud` | Cloud base URL |
| `DECK_CLOUD_ENABLED` | auto | Set `false` to disable while keeping the key |
| `DECK_CLOUD_WORKERS_ENABLED` | `true` | Push worker snapshots |
| `DECK_CLOUD_WORKERS_INTERVAL` | `30` | Sync throttle (seconds) |
| `DECK_CLOUD_COMMANDS_ENABLED` | `true` | Pull remote commands |
| `DECK_CLOUD_EVENTS_ENABLED` | `true` | Push execution events |
| `DECK_CLOUD_EVENTS_BATCH_SIZE` | `25` | Event batch size (1–100) |
| `DECK_CLOUD_PROMO` | `true` | Sidebar link to deckapp.cloud when Cloud is off |

Set `DECK_CLOUD_ENABLED=false` to turn the agent off without removing the API key.

## Agent API (summary)

When enabled with an API key:

1. **POST** `/api/v1/ingest/workers` — worker snapshots + optional queue workload (max 100 workers per request).
2. **GET** `/api/v1/agent/commands` — pull commands for this project + environment.
3. **POST** `/api/v1/agent/commands/ack` — acknowledge results.
4. **POST** `/api/v1/ingest/events` — batched execution events (max 100 per request).

Sync runs on Horizon `MasterSupervisorLooped` (when Horizon is installed), throttled `Queue::looping` (only when Horizon is **not** installed), and scheduled `deck:report-workers` / `deck:poll-commands`. If you use `queue:work` while the Horizon package is installed but Horizon is not running, rely on the scheduled commands or run `deck:report-workers` manually.

Remote commands map to `requestCancelExecution`, `forceCancelExecution`, `cancelPending`, `blockClass`, `unblockClass`, and `cancelAllRunningForClass`.
Learn more: **[deckapp.cloud](https://deckapp.cloud?utm_source=deck-oss&utm_medium=docs)**
