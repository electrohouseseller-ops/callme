# CallMe – COD order confirmation & fulfillment

Laravel 13 + MySQL app. Arabic (RTL), French and English. Built in phases (see `../docs/BUILD_BRIEF.md`).

## Phase 1 – what is in this version

- Sign-in and roles: **owner**, **admin/manager**, **confirmation agent**, **packer**. Agents and packers never see costs.
- Products with color, SKU, cost, weight, priority; offers (e.g. 2 + 1 for 249); add-ons; a WhatsApp message per product.
- Stores with API keys (shown once, stored hashed). Orders arrive at `POST /api/v1/orders` or are typed in by an admin.
- Phone numbers turned into international format (Morocco by default, changeable).
- Traffic source detected from UTM / fbclid / ttclid: TikTok, Facebook, Instagram, Other.
- Fake-order protection: no tracking (switchable), invalid phone, blacklist, duplicates within X hours (flag or merge), honeypot field, rate limiting.
- Confirmation queue: live updates with sound, round-robin or self-pick, order locking, one-tap results
  (confirmed, no answer 1…N → final, call back later, cancelled with reason), edit customer/offer/add-ons with automatic total and note,
  Call and WhatsApp buttons, internal notes, history, agent stats.
- Activity log that cannot be edited.
- Everything configurable from **Settings** (statuses' names and colors, attempts, lock time, fake rules, currency, country, language…).

## Install (Hostinger or any PHP 8.3+ host)

1. Create a MySQL database in hPanel.
2. Upload this folder; point the domain's document root to `public/`.
3. Copy `.env.example` to `.env` and fill in `APP_URL` and the `DB_*` lines.
4. In the terminal (SSH):
   ```bash
   composer install --no-dev --optimize-autoloader
   php artisan key:generate
   php artisan migrate --seed --force
   php artisan callme:create-owner
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   ```
5. Add a cron job (hPanel → Advanced → Cron Jobs), every minute:
   `cd /home/USER/domains/DOMAIN/callme-app && php artisan schedule:run >> /dev/null 2>&1`

The built CSS/JS is already in `public/build`, so Node is not needed on the server.

Try it with sample data: `php artisan db:seed --class=DemoSeeder` (prints demo logins and a store API key).

## Sending an order from a landing page

```
POST /api/v1/orders
X-Api-Key: cm_xxxxxxxx
Content-Type: application/json

{ "external_id": "1001", "customer_name": "Hassan", "phone": "0612345678",
  "city": "Casablanca", "address": "...", "sku": "GEL-01", "quantity": 2,
  "utm_source": "tiktok", "ttclid": "...", "ip": "customer IP", "website": "" }
```
Several products: `"items": [{"sku": "GEL-01", "offer_id": 2}, {"sku": "CRM-01", "quantity": 1}]`.
Answer: `201 {"id": "CM000123", "status": "new"}`. Sending the same `external_id` again does not create a second order.

## Development

```bash
composer install && npm install
cp .env.example .env   # set DB_CONNECTION=sqlite for a quick local try
php artisan key:generate && php artisan migrate --seed
npm run build && php artisan serve
php artisan test
```
