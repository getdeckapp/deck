<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Installation identity (Deck Cloud–ready)
    |--------------------------------------------------------------------------
    |
    | Identifies this app in a future multi-tenant dashboard. Use stable
    | values per deployable (e.g. billing-api, worker) and per environment.
    |
    */
    'project' => env('DECK_PROJECT', env('APP_NAME', 'laravel')),

    'environment' => env('DECK_ENVIRONMENT', env('APP_ENV', 'production')),

    /*
    |--------------------------------------------------------------------------
    | Database connection
    |--------------------------------------------------------------------------
    |
    | Deck stores its deck_* tables on a dedicated "deck" connection. When that
    | connection is not defined in config/database.php, Deck provides it by
    | cloning the application's default connection, so it works out of the box.
    |
    | Set DECK_DB_CONNECTION to store deck_* tables on a different Laravel
    | connection that you have already defined (for example, a separate
    | database). Deck's migrations always target this connection, so a plain
    | `php artisan migrate` is enough.
    |
    */
    'database_connection' => env('DECK_DB_CONNECTION'),

    /*
    |--------------------------------------------------------------------------
    | Database connection overrides
    |--------------------------------------------------------------------------
    |
    | When Deck auto-provisions its "deck" connection, it starts from a clone of
    | the application's default connection and overlays any of the values below
    | that are explicitly set. Each field falls back to the default connection's
    | value when its DECK_DB_* variable is unset, so you can point Deck at a
    | separate database without editing config/database.php — for example set
    | DECK_DB_DATABASE and DECK_DB_USERNAME and leave the rest to fall back.
    |
    | These overrides are ignored when a "deck" connection (or the connection
    | named by DECK_DB_CONNECTION) is already defined in config/database.php.
    |
    */
    'database' => [
        'driver' => env('DECK_DB_DRIVER'),
        'host' => env('DECK_DB_HOST'),
        'port' => env('DECK_DB_PORT'),
        'database' => env('DECK_DB_DATABASE'),
        'username' => env('DECK_DB_USERNAME'),
        'password' => env('DECK_DB_PASSWORD'),
        'unix_socket' => env('DECK_DB_UNIX_SOCKET'),
        'charset' => env('DECK_DB_CHARSET'),
        'prefix' => env('DECK_DB_PREFIX'),
        'schema' => env('DECK_DB_SCHEMA'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Deck Cloud (optional, opt-in)
    |--------------------------------------------------------------------------
    |
    | Opt-in via DECK_API_KEY. Set DECK_CLOUD_ENABLED=false to disable the agent
    | while keeping the key. Set DECK_CLOUD_PROMO=false to hide sidebar links
    | to deckapp.cloud when Cloud is off.
    |
    */
    'cloud' => [
        'enabled' => env('DECK_CLOUD_ENABLED'),
        'url' => env('DECK_CLOUD_URL'),
        'api_key' => env('DECK_API_KEY'),
        'timeout_seconds' => (int) env('DECK_CLOUD_TIMEOUT', 5),
        'promo' => env('DECK_CLOUD_PROMO', true),
        'retry_attempts' => (int) env('DECK_CLOUD_RETRY_ATTEMPTS', 3),
        'log_failures' => (bool) env('DECK_CLOUD_LOG_FAILURES', true),
        'workers' => [
            'enabled' => (bool) env('DECK_CLOUD_WORKERS_ENABLED', true),
            'interval_seconds' => (int) env('DECK_CLOUD_WORKERS_INTERVAL', 30),
        ],
        'commands' => [
            'enabled' => (bool) env('DECK_CLOUD_COMMANDS_ENABLED', true),
        ],
        'events' => [
            'enabled' => (bool) env('DECK_CLOUD_EVENTS_ENABLED', true),
            'send_exception_trace' => (bool) env('DECK_CLOUD_SEND_EXCEPTION_TRACE', true),
            'batch_size' => (int) env('DECK_CLOUD_EVENTS_BATCH_SIZE', 25),
        ],
    ],

    'route_prefix' => 'deck',

    'middleware' => ['web'],

    /*
    |--------------------------------------------------------------------------
    | Authorization
    |--------------------------------------------------------------------------
    |
    | When null, Deck uses Horizon's authorization callback when Horizon is
    | installed. Otherwise, provide a callable that receives the request.
    |
    */
    'auth' => null,

    'horizon' => [
        'prompt_on_visit' => env('DECK_HORIZON_PROMPT', true),
        'remember_choice' => env('DECK_HORIZON_REMEMBER_CHOICE', true),
        'banner' => env('DECK_HORIZON_BANNER', true),
    ],

    'retention_days' => (int) env('DECK_RETENTION_DAYS', 90),

    'cancel_ttl_seconds' => (int) env('DECK_CANCEL_TTL_SECONDS', 86_400),

    'cancel_cache_store' => env('DECK_CANCEL_CACHE_STORE'),

    'progress_ttl_seconds' => (int) env('DECK_PROGRESS_TTL_SECONDS', 86_400),

    'progress_cache_store' => env('DECK_PROGRESS_CACHE_STORE'),

    // How long a terminal/blocked execution-state marker is retained after a job
    // finishes. Only needs to outlive the trailing JobAttempted safety net, so it
    // is kept short to avoid cache key buildup on high-throughput queues.
    'timing_terminal_ttl_seconds' => (int) env('DECK_TIMING_TERMINAL_TTL_SECONDS', 300),

    /*
    |--------------------------------------------------------------------------
    | Job class blocker
    |--------------------------------------------------------------------------
    |
    | Blocked classes are intercepted at dispatch (never pushed to the queue)
    | and recorded in Deck with a "blocked" status. Jobs already on the queue
    | are removed when a worker picks them up. Uses the same cache store as cancellation
    | when block_cache_store is null.
    |
    */
    'block_release_seconds' => (int) env('DECK_BLOCK_RELEASE_SECONDS', 60),

    'block_cache_store' => env('DECK_BLOCK_CACHE_STORE'),

    'block_manual_ttl_seconds' => (int) env('DECK_BLOCK_MANUAL_TTL_SECONDS', 31_536_000),

    'block_reason_max_length' => (int) env('DECK_BLOCK_REASON_MAX_LENGTH', 500),

    /*
    |--------------------------------------------------------------------------
    | Defer Deck side effects during web requests
    |--------------------------------------------------------------------------
    |
    | When true, recording blocked dispatches and cancelling running jobs during
    | a block action run after the HTTP response is sent (Laravel defer()).
    | Queue workers and tests always run these immediately.
    |
    */
    'defer_side_effects' => (bool) env('DECK_DEFER_SIDE_EFFECTS', true),

    /*
    |--------------------------------------------------------------------------
    | Livewire polling intervals (seconds)
    |--------------------------------------------------------------------------
    |
    | How often Deck refreshes live views. The dashboard polls faster while
    | jobs are running. Execution detail/list views poll while jobs run or
    | cancellations are pending.
    |
    */
    'poll' => [
        'dashboard_seconds' => (int) env('DECK_POLL_DASHBOARD_SECONDS', 4),
        'dashboard_running_seconds' => (int) env('DECK_POLL_DASHBOARD_RUNNING_SECONDS', 2),
        'workers_seconds' => (int) env('DECK_POLL_WORKERS_SECONDS', 4),
        'activity_seconds' => (int) env('DECK_POLL_ACTIVITY_SECONDS', 3),
        'executions_seconds' => (int) env('DECK_POLL_EXECUTIONS_SECONDS', 2),
    ],

    'long_running_threshold_seconds' => (int) env('DECK_LONG_RUNNING_THRESHOLD_SECONDS', 300),

    'charts' => [
        'hours' => (int) env('DECK_CHART_HOURS', 24),
    ],

    'store_context' => (bool) env('DECK_STORE_CONTEXT', false),

    /*
    |--------------------------------------------------------------------------
    | Job payload capture
    |--------------------------------------------------------------------------
    |
    | Opt-in capture of a queued job's constructor arguments, transmitted to
    | Deck Cloud alongside each event. Off by default: arguments frequently
    | contain sensitive data, so nothing is captured or sent until you enable
    | it (and the receiving project also has capture enabled in Deck Cloud).
    |
    | Redaction of sensitive keys happens Cloud-side. `max_bytes` / `max_depth`
    | mirror the Cloud ingest limits so an oversized payload is dropped here
    | rather than rejected there (which would discard the whole event).
    |
    */
    'payload' => [
        'enabled' => (bool) env('DECK_STORE_PAYLOAD', false),
        'max_bytes' => (int) env('DECK_PAYLOAD_MAX_BYTES', 16_384),
        'max_depth' => (int) env('DECK_PAYLOAD_MAX_DEPTH', 8),
        'max_items' => (int) env('DECK_PAYLOAD_MAX_ITEMS', 100),
    ],

    /*
    |--------------------------------------------------------------------------
    | Recording diagnostics
    |--------------------------------------------------------------------------
    |
    | When true, failures while writing to deck_job_executions are logged so
    | silent drops (wrong DB connection, missing migrations, etc.) are visible.
    |
    */
    'log_recording_failures' => (bool) env('DECK_LOG_RECORDING_FAILURES', true),

    'exception_trace_bytes' => (int) env('DECK_EXCEPTION_TRACE_BYTES', 65_536),

    'tables' => [
        'job_class_stats' => 'deck_job_class_stats',
        'job_executions' => 'deck_job_executions',
    ],

    'alerts' => [
        'enabled' => (bool) env('DECK_ALERTS_ENABLED', false),
        'notification' => env('DECK_ALERTS_NOTIFICATION'),
        'notifiable' => env('DECK_ALERTS_NOTIFIABLE'),
        'stale_jobs' => [
            // 'App\\Jobs\\SyncInventory' => ['max_age_hours' => 24],
        ],
        'failure_rate_jobs' => [
            // 'App\\Jobs\\SyncInventory' => [
            //     'max_failure_rate' => 10,
            //     'window_hours' => 24,
            //     'min_samples' => 5,
            // ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Queue administration
    |--------------------------------------------------------------------------
    |
    | Allows clearing pending jobs from a Redis queue via the Workers page.
    | Reserved and in-flight payloads are not removed.
    |
    */
    'queue_admin' => [
        'enabled' => (bool) env('DECK_QUEUE_ADMIN_ENABLED', true),
        'allowed_connections' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Unprocessed queue detection (Horizon)
    |--------------------------------------------------------------------------
    |
    | Detect queues with pending jobs but no Horizon worker processes assigned.
    | Requires Horizon; without it, Deck does not report unprocessed queues.
    |
    */
    'unprocessed_queues' => [
        'enabled' => (bool) env('DECK_UNPROCESSED_QUEUES_ENABLED', true),
        'min_pending' => (int) env('DECK_UNPROCESSED_QUEUES_MIN_PENDING', 1),
        'include_alerts' => (bool) env('DECK_UNPROCESSED_QUEUES_ALERTS', true),
        'additional_queues' => [
            // 'redis:notifications',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Dispatch groups
    |--------------------------------------------------------------------------
    */
    'dispatch_groups' => [
        'enabled' => (bool) env('DECK_DISPATCH_GROUPS_ENABLED', true),
        'request_middleware' => (bool) env('DECK_DISPATCH_GROUPS_REQUEST_MIDDLEWARE', true),
        'lineage' => (bool) env('DECK_DISPATCH_GROUPS_LINEAGE', true),
        'artisan' => (bool) env('DECK_DISPATCH_GROUPS_ARTISAN', false),
        'request_id_header' => env('DECK_DISPATCH_GROUPS_REQUEST_ID_HEADER', 'X-Request-Id'),
        'request_id_attribute' => env('DECK_DISPATCH_GROUPS_REQUEST_ID_ATTRIBUTE', 'request_id'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Job lifecycle (queue wait, origin, parent job)
    |--------------------------------------------------------------------------
    */
    'lifecycle' => [
        'enabled' => (bool) env('DECK_LIFECYCLE_ENABLED', true),
        'origin_http' => (bool) env('DECK_LIFECYCLE_ORIGIN_HTTP', true),
        'origin_artisan' => (bool) env('DECK_LIFECYCLE_ORIGIN_ARTISAN', true),
        'parent_job' => (bool) env('DECK_LIFECYCLE_PARENT_JOB', true),
        'wait_analytics' => (bool) env('DECK_LIFECYCLE_WAIT_ANALYTICS', true),
    ],

];
