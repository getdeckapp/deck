# Package boundaries

Deck ships as **three Composer packages** built around a single event seam. The
split lets you run a slim, database-free agent on worker boxes while the full
self-hosted dashboard remains a one-package install.

| Package | Namespace | Responsibility | Has DB? | Has HTTP/cloud? | Requires |
| --- | --- | --- | --- | --- | --- |
| `deck/core` | `Deck\Core\` | Producer/kernel. Hooks the queue, records lifecycle transitions, fires `JobExecutionRecorded`, owns the cache-based control primitives (cancellation/blocking/progress) and Horizon read helpers. | No | No | Laravel only |
| `deck/cloud` | `Deck\Cloud\` | Cloud sink + agent. Subscribes to `JobExecutionRecorded` and ships executions to Deck Cloud; reports workers; polls and applies remote commands. Database-free. | No | Yes | `deck/core` |
| `deck/deck` | `Deck\Deck\` | Database sink + dashboard UI. Subscribes to `JobExecutionRecorded` and persists it; renders the Livewire/Blade dashboard; owns migrations, models, and maintenance commands; provides cloud backfill. | Yes | via `deck/cloud` | `deck/core`, `deck/cloud` |

Deployment modes fall out of **composition**, not configuration:

- `require deck/deck` — the full experience (kernel + database + dashboard +
  cloud connection). Pulls core and cloud transitively; unchanged for existing
  users.
- `require deck/cloud` — a slim agent (kernel + cloud). No database, no
  dashboard; records and streams to Deck Cloud only. Pulls core transitively.

The seam between the packages is the `JobExecutionRecorded` event carrying the
`Deck\Core\Data\JobExecutionRecord` DTO. That DTO (with `ObservabilitySnapshot`
and `QueuedJobMetadata`) is the **cross-package contract** — version it
deliberately.

## Namespaces

The kernel was re-prefixed from `Deck\Deck\` to `Deck\Core\` at the split, and
the old `Core\` support directory became `Deck\Core\Support\`. The cloud agent
moved from `Deck\Deck\Cloud\` to `Deck\Cloud\`. `deck/deck` keeps the `Deck\Deck\`
namespace, so the `Deck` facade and the app-layer classes are unchanged. Kernel
FQCNs (the recorded event, the record DTO, the recorder contract) moved to
`Deck\Core\` — see `UPGRADING.md`.

## The DB-free command agent

Remote commands (cancel / force-cancel / cancel-pending / block / unblock /
cancel-all-for-class / retry) are applied by `deck/cloud`'s `CommandApplicator`
entirely through `deck/core` cache/queue primitives — never a local database
lookup. The execution context each command needs (`uuid`, `attempt`,
`connection`, `queue`, `job_class`, and `targets` for class-wide cancellation)
is carried on the Deck Cloud command payload; a command missing required context
is acked `failed` rather than guessed. `retry_execution` works off a
storage-free `Deck\Core\Data\JobExecutionRetryContext` and retries via Horizon /
the queue failer / redispatch. This is what lets the agent keep every remote
feature with no database.

## Cross-package edges

- **Backfill reads the database.** `Deck\Deck\Cloud\Events\CloudExecutionBackfillPayload`
  and `deck:cloud-backfill` live in `deck/deck` (they read local history) and
  depend on `deck/cloud` for transport and the shared observability serializer
  `Deck\Cloud\Events\CloudObservabilityIngestFields::fromSnapshot()`.
- **The dashboard renders cloud connection status.** `Deck\Deck\Livewire\Dashboard`
  reads `Deck\Cloud\Connection\CloudConnectionProbe`. This is a `deck/deck ->
  deck/cloud` edge, which is fine because `deck/deck` requires `deck/cloud`.

## Service providers

Each package registers its own provider (auto-discovered):

- `Deck\Core\DeckCoreServiceProvider` — queue instrumentation, dispatcher,
  payload stamping, dispatch-group middleware, the recorder->event listeners,
  and the `JobExecutionRecorder` binding. No sinks.
- `Deck\Cloud\DeckCloudServiceProvider` — the agent wiring, the HTTP sink's
  `JobExecutionRecorded` subscription, worker/command scheduling, and the
  `deck.cloud.*` config slice.
- `Deck\Deck\DeckServiceProvider` — the database sink's `JobExecutionRecorded`
  subscription, Livewire components, routes, views, assets, migrations, and the
  dashboard/maintenance commands.

## Configuration

All three packages merge their slice under the single `deck.*` config key and
keep the `DECK_*` env variables, so configuration is identical regardless of
which packages are installed. The slices own disjoint top-level keys (core: base
/ dispatch / lifecycle / cache; cloud: `cloud.*`; deck: database / routes /
dashboard / alerts), so the shallow config merge never clobbers. `deck/deck`
publishes the full user-facing `config/deck.php`.
