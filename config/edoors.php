<?php

return [
    'version' => trim((string) @file_get_contents(base_path('VERSION'))) ?: '0.0.0-dev',

    // Limbi: româna fără prefix (URL-urile existente se păstrează), maghiara și engleza cu prefix.
    'locales' => ['ro' => 'Română', 'hu' => 'Magyar', 'en' => 'English'],
    'default_locale' => 'ro',
    'hreflang' => ['ro' => 'ro-RO', 'hu' => 'hu', 'en' => 'en'],

    'brand' => [
        'name' => 'eDoors',
        'assistant_name' => env('EDOORS_ASSISTANT_NAME', 'Edors'),
    ],

    // Valori observate public la 30.12.2026 — de confirmat cu proprietarul înainte de publicare (vezi docs/DECIZII.md).
    'contact_defaults' => [
        'phone_display' => '+40 743 152 110',
        'phone_e164' => '+40743152110',
        'email' => 'vanzari@edoors.ro',
        'showroom_address' => 'Strada Călărașilor nr. 100, Târgu Mureș',
        'legal_name' => 'EDOORS WORLD SRL',
        'facebook' => 'https://www.facebook.com/edoors.ro',
        'confirmed' => false,
    ],

    'leads' => [
        'recipient' => env('EDOORS_LEADS_RECIPIENT', 'vanzari@edoors.ro'),
        'consent_version' => '2027-01',
        'max_attempts' => 5,
        'retry_minutes' => [5, 15, 60, 240, 720],
        'stale_hours' => 24,
    ],

    'estimates' => [
        'link_ttl_minutes' => 60,
        'validity_days' => 14,
    ],

    'assistant' => [
        'enabled' => env('EDORS_ENABLED', true),
        'provider' => env('EDORS_PROVIDER', 'none'),      // none | anthropic
        'api_key' => env('EDORS_API_KEY'),
        'model' => env('EDORS_MODEL', 'claude-opus-5-6'),
        'timeout' => (int) env('EDORS_TIMEOUT', 12),
        'daily_message_limit' => (int) env('EDORS_DAILY_LIMIT', 800),
        'session_message_limit' => 30,
        'max_input_chars' => 600,
        'retention_days' => 30,
    ],

    'updates' => [
        // Chei publice Ed25519 (base64) de încredere. Cheia de TEST este acceptată numai când APP_ENV != production.
        'trusted_keys' => array_values(array_filter(array_map('trim', explode(',', (string) env('EDOORS_UPDATE_PUBLIC_KEYS', ''))))),
        'test_key' => 'PLACEHOLDER_TEST_KEY',
        'max_files' => 12000,
        'max_bytes' => 220 * 1024 * 1024,
        'max_ratio' => 60,
        'managed_paths' => ['app', 'bootstrap/app.php', 'bootstrap/providers.php', 'config', 'database/migrations', 'lang', 'resources', 'routes', 'vendor', 'public/build', 'public/index.php', 'public/.htaccess', 'public/img', 'artisan', 'composer.json', 'composer.lock', 'VERSION'],
    ],

    'analytics' => [
        'ga4_id' => env('EDOORS_GA4_ID'),
        'gtm_id' => env('EDOORS_GTM_ID'),
    ],

    'security' => [
        'csp_report_only' => env('EDOORS_CSP_REPORT_ONLY', true),
        'hsts' => env('EDOORS_HSTS', false),
        'admin_session_minutes' => 60,
        'mfa_reauth_minutes' => 10,
    ],
];
