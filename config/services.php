<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],
    'openai' => [
        'api_key' => env('OPENAI_API_KEY'),
        'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
    ],

    'google_translate' => [
        'api_key' => env('GOOGLE_TRANSLATE_API_KEY'),
        // google = Google Cloud Translation (production), mymemory = free keyless API for local testing
        'driver' => env('TRANSLATE_DRIVER', 'google'),
    ],

    'nominatim' => [
        'base_url' => env('NOMINATIM_BASE_URL', 'https://nominatim.openstreetmap.org/search'),
        'user_agent' => env('NOMINATIM_USER_AGENT', 'crm-property-map/1.0 (admin@example.com)'),
        'default_city' => env('NOMINATIM_DEFAULT_CITY', 'Dubai'),
        'default_country' => env('NOMINATIM_DEFAULT_COUNTRY', 'UAE'),
        'retries' => env('NOMINATIM_RETRIES', 3),
        /** Comma-separated ISO 3166-1 alpha-2 (e.g. ae). Empty = no filter. */
        'countrycodes' => env('NOMINATIM_COUNTRYCODES', 'ae'),
        /** Cap geocode fallback attempts per map request (cache hits + optional sync). */
        'map_max_geocode_fallback_per_request' => (int) env('MAP_MAX_GEOCODE_FALLBACK', 40),
        /**
         * When false (default), map API only uses geocoding_caches — never calls Nominatim during the request.
         * Set true only for local debugging (slow, rate-limited).
         */
        'map_allow_sync_geocode' => filter_var(env('MAP_ALLOW_SYNC_GEOCODE', false), FILTER_VALIDATE_BOOLEAN),
    ],

    /*
    | Shared secrets for the public /website-lead(/wordpress) intake endpoints —
    | those routes have no auth (external sites post leads directly), so each
    | request must carry the matching secret or it's rejected. Generate with
    | `php artisan tinker --execute="echo Str::random(40);"` and put the same
    | value in the sending site's request (see IntegrationController for the
    | accepted header/field names).
    */
    'website_lead' => [
        'secret' => env('WEBSITE_LEAD_SECRET'),
    ],
    'wordpress_lead' => [
        'secret' => env('WORDPRESS_LEAD_SECRET'),
    ],

    /*
    | Kept so existing servers do not break. Assignment Web Push no longer
    | reads these values; any active CRM user can subscribe and be notified.
    */
    'lead_assignment_test' => [
        'enabled' => filter_var(env('PUSHER_LEAD_ASSIGNMENT_TEST_MODE', false), FILTER_VALIDATE_BOOLEAN),
        'user_id' => env('PUSHER_LEAD_ASSIGNMENT_TEST_USER_ID'),
    ],

    /*
    | Dubai New Lead stage watchers. Fired when a Dubai lead enters New Lead.
    */
    'dubai_new_lead_alert' => [
        'enabled' => filter_var(env('DUBAI_NEW_LEAD_ALERT_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'user_ids' => array_values(array_filter(array_map(
            'intval',
            explode(',', (string) env('DUBAI_NEW_LEAD_ALERT_USER_IDS', '1541,195'))
        ))),
    ],

    /*
    | Deal Converted OS Web Push. Fired once after a lead's first conversion.
    | Notifies only the configured Super Admin IDs (never all super_admins).
    | DEAL_CONVERTED_ALERT_USER_IDS takes precedence; USER_ID remains as fallback.
    */
    'deal_converted_alert' => [
        'enabled' => filter_var(env('DEAL_CONVERTED_ALERT_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'user_ids' => array_values(array_filter(array_map(
            'intval',
            explode(',', (string) env(
                'DEAL_CONVERTED_ALERT_USER_IDS',
                (string) env('DEAL_CONVERTED_ALERT_USER_ID', '1,30')
            ))
        ), fn (int $id) => $id > 0)),
        'user_id' => (int) env('DEAL_CONVERTED_ALERT_USER_ID', 1),
    ],

    /*
    | Zapier lead webhook. OIA leads entering one of these lead stages are POSTed
    | (id, phone, email, stage) to the URL. Empty URL = disabled.
    */
    'zapier_lead_webhook' => [
        'url' => env('ZAPIER_LEAD_WEBHOOK_URL'),
        'stages' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('ZAPIER_LEAD_WEBHOOK_STAGES', 'Qualified,Converted'))
        ))),
    ],

    /*
    | Web Push. The private key stays server-side. Any active user is eligible.
    */
    'web_push' => [
        'subject' => env('WEB_PUSH_VAPID_SUBJECT', 'mailto:admin@oiaproperties.com'),
        'public_key' => env('WEB_PUSH_VAPID_PUBLIC_KEY'),
        'private_key' => env('WEB_PUSH_VAPID_PRIVATE_KEY'),
    ],

    // Meta (Facebook lead ads). Read through config() so `config:cache` never blanks them.
    'meta' => [
        'app_id' => env('META_APP_ID'),
        'app_secret' => env('META_APP_SECRET'),
        'access_token' => env('META_ACCESS_TOKEN'),
        'webhook_verify_token' => env('META_WEBHOOK_VERIFY_TOKEN', 'oia777'),
    ],

];
