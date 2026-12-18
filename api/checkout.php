<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';

[$d, $err] = fo_read_order(false);
if ($err) fo_json(['error' => $err], 422);

$cfg = fo_config();
$p = $cfg['products'][$d['item']];
$site = rtrim($cfg['site_url'], '/');

$params = [
    'mode' => 'payment',
    'customer_email' => $d['email'],
    'success_url' => $site . '/success.php?session_id={CHECKOUT_SESSION_ID}',
    'cancel_url' => $site . '/order.html?item=' . urlencode($d['item']) . '&cancelled=1',
    'line_items' => [[
        'quantity' => $d['qty'],
        'price_data' => [
            'currency' => 'usd',
            'unit_amount' => $p['cents'],
            'product_data' => [
                'name' => $p['name'],
                'description' => 'Delivery ' . $d['date'] . ' (' . $d['time'] . ') to ' . $d['town'] . ', CT',
            ],
        ],
    ]],
    'metadata' => [
        'item' => $d['item'], 'qty' => (string)$d['qty'], 'name' => $d['name'], 'phone' => $d['phone'],
        'date' => $d['date'], 'time' => $d['time'], 'guests' => (string)$d['guests'],
        'address' => $d['address'], 'town' => $d['town'], 'zip' => $d['zip'],
        'notes' => mb_substr($d['notes'], 0, 490),
    ],
];
if ((int)$cfg['delivery_fee_cents'] > 0) {
    $params['line_items'][] = [
        'quantity' => 1,
        'price_data' => ['currency' => 'usd', 'unit_amount' => (int)$cfg['delivery_fee_cents'], 'product_data' => ['name' => 'Local delivery']],
    ];
}

try {
    $session = fo_stripe('POST', 'checkout/sessions', $params);
    fo_json(['url' => $session['url']]);
} catch (Throwable $e) {
    fo_json(['error' => 'We couldn’t open checkout right now. Please try again or call ' . $cfg['phone'] . '.'], 502);
}
