<?php
declare(strict_types=1);

function fo_config(): array {
    static $cfg = null;
    if ($cfg === null) {
        $file = __DIR__ . '/config.php';
        if (!is_file($file)) {
            fo_json(['error' => 'Online ordering is being set up. Please call (203) 940-9724 to order.'], 503);
        }
        $cfg = require $file;
    }
    return $cfg;
}

function fo_json(array $data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data);
    exit;
}

function fo_clean(string $v, int $max): string {
    $v = trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $v) ?? '');
    return mb_substr($v, 0, $max);
}

/** Reads and validates the order form. Returns [data, error]. */
function fo_read_order(bool $isQuote): array {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') fo_json(['error' => 'Method not allowed'], 405);
    $raw = file_get_contents('php://input', false, null, 0, 20000);
    $in = json_decode($raw ?: '', true);
    if (!is_array($in)) fo_json(['error' => 'Invalid request'], 400);
    if (!empty($in['company'])) fo_json(['message' => 'Thank you!']); // honeypot: silently accept bots

    fo_rate_limit();
    $cfg = fo_config();
    $d = [
        'name'    => fo_clean((string)($in['name'] ?? ''), 80),
        'email'   => fo_clean((string)($in['email'] ?? ''), 120),
        'phone'   => fo_clean((string)($in['phone'] ?? ''), 20),
        'date'    => fo_clean((string)($in['date'] ?? ''), 10),
        'time'    => fo_clean((string)($in['time'] ?? ''), 20),
        'guests'  => (int)($in['guests'] ?? 0),
        'item'    => fo_clean((string)($in['item'] ?? ''), 20),
        'qty'     => (int)($in['qty'] ?? 1),
        'address' => fo_clean((string)($in['address'] ?? ''), 160),
        'town'    => fo_clean((string)($in['town'] ?? ''), 40),
        'zip'     => fo_clean((string)($in['zip'] ?? ''), 5),
        'notes'   => fo_clean((string)($in['notes'] ?? ''), 1000),
    ];
    if ($d['name'] === '' || $d['address'] === '' || $d['time'] === '') return [$d, 'Please fill in all required fields.'];
    if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) return [$d, 'Please enter a valid email address.'];
    if (strlen(preg_replace('/\D/', '', $d['phone'])) < 10) return [$d, 'Please enter a valid phone number.'];
    if (!preg_match('/^\d{5}$/', $d['zip'])) return [$d, 'Please enter a 5-digit ZIP code.'];
    if (!in_array($d['town'], $cfg['towns'], true)) return [$d, 'Sorry, we only deliver to ' . implode(', ', $cfg['towns']) . '.'];
    if ($d['guests'] < 1 || $d['guests'] > 1000) return [$d, 'Please enter your guest count.'];

    $tz = new DateTimeZone('America/New_York');
    $date = DateTime::createFromFormat('!Y-m-d', $d['date'], $tz);
    $earliest = (new DateTime('today', $tz))->modify('+' . (int)$cfg['lead_days'] . ' days');
    if (!$date || $date < $earliest) return [$d, 'Please choose a date at least ' . (int)$cfg['lead_days'] . ' days from today.'];

    if ($isQuote) {
        if (!isset($cfg['quote_items'][$d['item']])) return [$d, 'Please choose a grazing table or custom order.'];
    } else {
        $p = $cfg['products'][$d['item']] ?? null;
        if (!$p) return [$d, 'Please choose an item from the menu.'];
        if ($d['qty'] < $p['min'] || $d['qty'] > 200) return [$d, 'Minimum order for this item is ' . $p['min'] . '.'];
    }
    return [$d, null];
}

/** Very small per-IP limiter: max 10 submissions per 10 minutes. */
function fo_rate_limit(): void {
    $dir = __DIR__ . '/data/rate';
    if (!is_dir($dir)) @mkdir($dir, 0700, true);
    $file = $dir . '/' . hash('sha256', $_SERVER['REMOTE_ADDR'] ?? 'x');
    $now = time();
    $hits = is_file($file) ? array_filter(array_map('intval', file($file) ?: []), fn($t) => $t > $now - 600) : [];
    if (count($hits) >= 10) fo_json(['error' => 'Too many attempts. Please wait a few minutes or call us.'], 429);
    $hits[] = $now;
    @file_put_contents($file, implode("\n", $hits), LOCK_EX);
}

function fo_summary_text(array $d, string $itemName, ?int $totalCents = null): string {
    $lines = [
        "Item: $itemName" . ($totalCents !== null ? " x {$d['qty']}" : ''),
        $totalCents !== null ? 'Total paid: $' . number_format($totalCents / 100, 2) : 'Type: Quote request',
        "Event date: {$d['date']}  ({$d['time']})",
        "Guests: {$d['guests']}",
        '',
        "Name: {$d['name']}",
        "Email: {$d['email']}",
        "Phone: {$d['phone']}",
        "Delivery address: {$d['address']}, {$d['town']}, CT {$d['zip']}",
        '',
        "Notes: " . ($d['notes'] !== '' ? $d['notes'] : '-'),
    ];
    return implode("\n", $lines);
}

function fo_mail(string $to, string $subject, string $body, ?string $replyTo = null): bool {
    $cfg = fo_config();
    $from = $cfg['from_email'];
    $name = '=?UTF-8?B?' . base64_encode($cfg['business_name']) . '?=';
    $headers = [
        "From: $name <$from>",
        'Reply-To: ' . ($replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL) ? $replyTo : $from),
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
    ];
    $subj = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    return @mail($to, $subj, $body, implode("\r\n", $headers), '-f' . $from);
}

function fo_stripe(string $method, string $path, array $params = []): array {
    $cfg = fo_config();
    $ch = curl_init('https://api.stripe.com/v1/' . $path . ($method === 'GET' && $params ? '?' . http_build_query($params) : ''));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_USERPWD => $cfg['stripe_secret_key'] . ':',
        CURLOPT_TIMEOUT => 20,
    ]);
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
    }
    $res = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $json = json_decode((string)$res, true) ?: [];
    if ($code >= 400 || !$json) {
        error_log('Stripe error: ' . $res);
        throw new RuntimeException('Payment service error');
    }
    return $json;
}
