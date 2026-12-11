<?php

/**
 * AI Intelligence module. Isolated from lead scoring and CRM writes.
 * Disabled unless OPENAI_ENABLED=true. The key is read only on the server.
 */
return [
    'enabled' => filter_var(env('OPENAI_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
    'api_key' => env('OPENAI_API_KEY'),
    'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
    'timeout' => (int) env('OPENAI_TIMEOUT', 40),
    'prompt_version' => 'v1',
    'batch_size' => max(1, (int) env('AI_INTELLIGENCE_BATCH_SIZE', 8)),
    'max_leads' => max(1, (int) env('AI_INTELLIGENCE_MAX_LEADS', 1500)),
    'max_span_days' => 366,
    'comment_limit' => 12,
    'activity_limit' => 8,
    'history_limit' => 12,
    'text_limit' => 500,
    // Dedicated queue so these jobs do not sit in front of CRM work on "default".
    'queue' => env('AI_INTELLIGENCE_QUEUE', 'ai-intelligence'),
    // Optional. Used only to show an estimate. Never treated as an invoice.
    'input_usd_per_million' => env('AI_INTELLIGENCE_INPUT_USD_PER_MILLION'),
    'output_usd_per_million' => env('AI_INTELLIGENCE_OUTPUT_USD_PER_MILLION'),
];
