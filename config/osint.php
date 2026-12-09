<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Sherlock executable
    |--------------------------------------------------------------------------
    |
    | A command name on PATH, or an absolute path. The username is never
    | concatenated into a shell string. If the binary is missing, the job
    | tries `python -m sherlock_project`.
    |
    */
    'binary' => env('SHERLOCK_BINARY', 'sherlock'),

    // Email checks. If empty, the holehe binary next to SHERLOCK_BINARY is used.
    'holehe_binary' => env('HOLEHE_BINARY', 'holehe'),

    'python' => env('SHERLOCK_PYTHON', 'python3'),

    // Whole-process limit. The queue worker --timeout must be higher than this.
    'process_timeout' => (int) env('OSINT_PROCESS_TIMEOUT', 150),

    // Per-site HTTP timeout passed to Sherlock as --timeout (seconds).
    'site_timeout' => (int) env('OSINT_SITE_TIMEOUT', 8),

    // How long a queued/running row may sit before a new search is allowed.
    'stale_seconds' => (int) env('OSINT_STALE_SECONDS', 240),

    'max_results' => 600,

];
