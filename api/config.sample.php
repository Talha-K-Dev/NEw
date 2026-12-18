<?php
// Copy this file to config.php and fill in your real values.
// config.php must never be shared or committed to a public repository.
return [
    // Stripe secret key: Stripe Dashboard > Developers > API keys. Use sk_test_... until you go live.
    'stripe_secret_key' => 'sk_test_REPLACE_ME',

    // Public URL of the site, no trailing slash.
    'site_url' => 'https://figandolivechar.com',

    // Where new orders and quote requests are sent.
    'owner_email' => 'info@figandolivechar.com',
    // "From" address for emails. Must be a mailbox on your own domain so mail isn't flagged as spam.
    'from_email' => 'info@figandolivechar.com',
    'business_name' => 'Fig & Olive Charcuterie',
    'phone' => '(203) 940-9724',

    // Keep these in sync with assets/js/products.js
    'delivery_fee_cents' => 0,
    'lead_days' => 2,
    'towns' => ['Waterbury', 'Watertown', 'Wolcott', 'Middlebury', 'Southbury'],

    // Prices that are actually charged (in cents). The browser can't change these.
    'products' => [
        'small'  => ['name' => 'Small board (serves 2-4)',        'cents' => 7500,  'min' => 1],
        'medium' => ['name' => 'Medium board (serves 4-6)',       'cents' => 15000, 'min' => 1],
        'large'  => ['name' => 'Large board (serves 8-10)',       'cents' => 19000, 'min' => 1],
        'xl'     => ['name' => 'Extra large board (serves 12-16)', 'cents' => 23000, 'min' => 1],
        'cups'   => ['name' => 'Charcuterie cup',                  'cents' => 1200,  'min' => 10],
    ],
    'quote_items' => [
        'grazing' => 'Grazing table',
        'custom'  => 'Holiday & custom order',
    ],
];
