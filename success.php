<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Thank you | Fig & Olive Charcuterie</title>
<meta name="description" content="Your Fig & Olive Charcuterie order is confirmed.">
<meta property="og:title" content="Thank you | Fig & Olive Charcuterie">
<meta property="og:description" content="Your Fig & Olive Charcuterie order is confirmed.">
<meta property="og:image" content="assets/img/og.jpg">
<meta property="og:type" content="website">
<meta name="theme-color" content="#3a533a">
<link rel="icon" href="assets/img/favicon.svg" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>
<div class="topbar">Local delivery across Greater Waterbury, Connecticut &nbsp;•&nbsp; Order online</div>
<header class="site-header">
  <div class="container header-inner">
    <a class="logo" href="index.html" aria-label="Fig &amp; Olive Charcuterie home">
      <span class="logo-name">Fig &amp; Olive</span>
      <span class="logo-sub">CHARCUTERIE</span>
    </a>
    <nav class="main-nav" id="main-nav" aria-label="Main">
      <ul>
        <li><a href="index.html">Home</a></li>
        <li><a href="menu.html">Our Menu</a></li>
        <li><a href="events.html">Events &amp; Delivery</a></li>
        <li><a href="order.html">Contact</a></li>
      </ul>
    </nav>
    <a class="btn btn-primary header-cta" href="order.html">Order now</a>
    <button class="nav-toggle" aria-label="Open menu" aria-expanded="false" aria-controls="main-nav"><span></span><span></span><span></span></button>
  </div>
</header>
<main id="main">
<?php
require __DIR__ . '/api/lib.php';
$ok = false; $name = ''; $date = ''; $item = '';
$sid = (string)($_GET['session_id'] ?? '');
if (is_file(__DIR__ . '/api/config.php') && preg_match('/^cs_[A-Za-z0-9_]{10,200}$/', $sid)) {
    try {
        $cfg = fo_config();
        $s = fo_stripe('GET', 'checkout/sessions/' . $sid);
        if (($s['payment_status'] ?? '') === 'paid') {
            $ok = true;
            $m = $s['metadata'] ?? [];
            $name = $m['name'] ?? ''; $date = $m['date'] ?? '';
            $item = $cfg['products'][$m['item'] ?? '']['name'] ?? 'Charcuterie order';
            // Email once per paid session
            $flagDir = __DIR__ . '/api/data/orders';
            if (!is_dir($flagDir)) @mkdir($flagDir, 0700, true);
            $flag = $flagDir . '/' . hash('sha256', $sid);
            if (!is_file($flag) && @file_put_contents($flag, (string)time(), LOCK_EX) !== false) {
                $d = $m + ['email' => $s['customer_details']['email'] ?? ($s['customer_email'] ?? ''), 'qty' => $m['qty'] ?? '1'];
                $text = fo_summary_text($d, $item, (int)$s['amount_total']);
                fo_mail($cfg['owner_email'], "PAID order: $item x {$d['qty']} on {$d['date']} ({$d['name']})", "New paid order from the website\n\n$text\n\nStripe session: $sid", $d['email']);
                fo_mail($d['email'], 'Your order is confirmed - ' . $cfg['business_name'],
                    "Hi {$d['name']},\n\nThank you for your order! Your payment was received and your delivery is booked.\n\n$text\n\nQuestions? Call or text {$cfg['phone']}.\n\n{$cfg['business_name']}");
            }
        }
    } catch (Throwable $e) { $ok = false; }
}
$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
?>
<div class="container">
  <div class="notice-card">
<?php if ($ok): ?>
    <p class="eyebrow">Order confirmed</p>
    <h1>Thank you<?= $name ? ', ' . $h(explode(' ', $name)[0]) : '' ?>!</h1>
    <p>Your payment was received and your <strong><?= $h($item) ?></strong> is booked for delivery on <strong><?= $h($date) ?></strong>. A confirmation email is on its way.</p>
<?php else: ?>
    <p class="eyebrow">Almost there</p>
    <h1>We’re checking your order</h1>
    <p>We couldn’t confirm your payment on this page. If you were charged, your order is safe and we’ll be in touch. Questions? Call or text <a href="tel:+12039409724">(203) 940-9724</a>.</p>
<?php endif; ?>
    <a class="btn btn-primary" href="index.html">Back to home</a>
  </div>
</div>
</main>
<footer class="site-footer">
  <div class="container footer-inner">
    <a class="logo" href="index.html"><span class="logo-name">Fig &amp; Olive</span><span class="logo-sub">CHARCUTERIE</span></a>
    <div>
      <h4>Get in touch</h4>
      <p><a href="tel:+12039409724">(203) 940-9724</a><br><a href="mailto:info@figandolivechar.com">info@figandolivechar.com</a></p>
    </div>
    <div>
      <h4>Follow us</h4>
      <p><a href="https://www.instagram.com/figandolivechar/" target="_blank" rel="noopener">Instagram</a> &nbsp;•&nbsp; <a href="https://www.facebook.com/figandolivechar" target="_blank" rel="noopener">Facebook</a> &nbsp;•&nbsp; <a href="https://www.tiktok.com/@figandolivechar" target="_blank" rel="noopener">TikTok</a><br>@Figandolivechar</p>
    </div>
  </div>
</footer>
<div class="footer-bottom"><div class="container"><span>© <span id="year">2026</span> Fig &amp; Olive Charcuterie</span><span>Delivery only • Online payments only</span><span>Greater Waterbury, CT</span></div></div>
<script src="assets/js/products.js"></script>
<script src="assets/js/main.js"></script>

</body>
</html>
