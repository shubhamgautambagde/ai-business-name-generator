<?php
// Copy to config.php (or run /install). Never commit real secrets.
return [
    'site_name' => 'NameForge AI',
    'site_url' => '',                 // e.g. https://example.com  (no trailing slash)
    'support_email' => '',            // owner-supplied; empty hides contact email
    'timezone' => 'Asia/Kolkata',
    'currency' => 'INR',
    'locale' => 'en_IN',
    'brand_color' => '#4f46e5',
    'free_daily_limit' => 20,         // generations per owner/IP per day (server-enforced)
    'premium_daily_limit' => 200,
    'plans' => [                      // owner-editable; no payment gateway is bundled
        ['id' => 'free',    'name' => 'Free',    'price' => 0,    'period' => 'forever', 'features' => ['20 name generations/day', 'Favorites & shortlist', 'Domain RDAP checks', 'CSV export']],
        ['id' => 'premium', 'name' => 'Premium', 'price' => 999,  'period' => 'month',   'features' => ['200 generations/day', 'Premium naming report', 'Priority styles', 'Email support']],
    ],
    'db' => [
        'host' => '127.0.0.1', 'port' => 3306, 'name' => '', 'user' => '', 'pass' => '',
        // Leave name/user empty to run in clearly-labelled session demo mode (no persistence/accounts).
    ],
    'ai' => [
        // Optional owner-selected OpenAI-compatible chat endpoint. Empty = built-in generator only.
        // Verify the provider's current docs, pricing, terms and rate limits before enabling.
        'endpoint' => '', 'api_key' => '', 'model' => '',
    ],
    'mail' => ['enabled' => false, 'from' => ''], // password-reset email via PHP mail()
    'debug' => false,
];
