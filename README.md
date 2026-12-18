# Fig & Olive Charcuterie website

Static HTML/CSS/JS front end + a small PHP backend for Stripe checkout and quote emails.
No framework, no Composer, no database. Runs on any PHP 8.1+ host with the curl extension (CyberPanel/OpenLiteSpeed is fine).

## Pages
- `index.html` Home
- `menu.html` Our Menu (cards are rendered from `assets/js/products.js`)
- `events.html` Events & Delivery
- `order.html` Booking & Contact (order form + live summary)
- `success.php` Shown after payment; verifies the Stripe session and emails the order (once) to you and the customer

## How ordering works
1. Customer picks an item (boards, cups with 10 minimum), date, time window, town, address, guests.
2. "Review booking details" validates the form, then "Continue to online payment" calls `api/checkout.php`.
3. The server recalculates the price from `api/config.php` (the browser can't change prices) and opens Stripe Checkout.
4. After payment Stripe returns to `success.php`, which confirms payment and emails the order.
5. Grazing tables and holiday/custom orders send a quote request email instead (`api/quote.php`). Reply with a Stripe Payment Link once you agree on a price.

Every paid order is also visible in the Stripe Dashboard (Payments), with all event details in the payment's metadata.

## Deploy (CyberPanel)
1. Create the website for `figandolivechar.com` in CyberPanel and issue SSL.
2. Upload everything in this folder to `public_html`.
3. Copy `api/config.sample.php` to `api/config.php` and fill in:
   - `stripe_secret_key` (start with `sk_test_...`)
   - `site_url` (https://figandolivechar.com)
   - `owner_email` / `from_email`
4. Make `api/data/` writable by the web server user (used for rate limiting and "email sent once" flags).
5. Create the mailbox `info@figandolivechar.com` in CyberPanel > Email, and set SPF, DKIM and DMARC DNS records so order emails don't land in spam.
6. Test with Stripe test card `4242 4242 4242 4242`, any future date, any CVC. Then switch to the live `sk_live_...` key.

## Changing prices or towns
Edit both `assets/js/products.js` (what customers see) and `api/config.php` (what is charged).
