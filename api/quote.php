<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';

[$d, $err] = fo_read_order(true);
if ($err) fo_json(['error' => $err], 422);

$cfg = fo_config();
$item = $cfg['quote_items'][$d['item']];
$body = "New quote request from the website\n\n" . fo_summary_text($d, $item);
$sent = fo_mail($cfg['owner_email'], "Quote request: $item on {$d['date']} ({$d['name']})", $body, $d['email']);
if (!$sent) {
    error_log('Quote email failed: ' . $body);
    fo_json(['error' => 'We couldn’t send your request. Please call or text ' . $cfg['phone'] . '.'], 500);
}
fo_mail($d['email'], 'We received your request - ' . $cfg['business_name'],
    "Hi {$d['name']},\n\nThanks for reaching out! We've received your $item request for {$d['date']} and will reply soon with a quote and a secure payment link.\n\n" .
    fo_summary_text($d, $item) . "\n\n{$cfg['business_name']}\n{$cfg['phone']}");
fo_json(['message' => 'Thank you! Your request has been sent. We’ll reply by email with a quote and a secure payment link.']);
