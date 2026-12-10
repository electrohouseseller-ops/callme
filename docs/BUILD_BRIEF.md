# BUILD BRIEF: "CallMe", a COD Order Confirmation & Fulfillment Center

_Saved from the owner's original brief (2026-12-10) so every build session works from the same text._

## 0. Context for the developer
Owner: a Moroccan e-commerce seller who sells COD (cash-on-delivery) products through Facebook, TikTok and Instagram ads.
What CallMe does: it receives every order from his stores, lets his call-center agents confirm each one by phone or WhatsApp, sends confirmed orders to any delivery company through its API, prints shipping labels, follows each parcel until it is delivered or returned, and calculates real profit.
Who uses it: the owner's own team first. Later it will be sold to other sellers as a one-time purchase. Each buyer gets their own separate copy, installed and maintained by the owner.
The owner is not technical. Everything must be configurable from the admin panel, with no code edits needed.

## 1. Tech stack & hosting
- Hosting: Hostinger. It must run on standard Hostinger hosting.
- Backend: PHP 8.2+ with Laravel 11 and MySQL.
- Frontend: Blade, Tailwind CSS and Alpine.js (or Livewire). Fast and mobile-friendly, because agents work from their phones.
- Background jobs: the Laravel scheduler and a database queue, driven by a cron job that runs every minute (shared hosting has no supervisor).
- Languages: Arabic (RTL, using the Almarai font), French and English. The UI direction must switch correctly.
- Single-tenant: one installation per customer, each on its own subdomain or domain. An install script creates a new customer copy from a clean template.
- Secrets: API keys and tokens are stored encrypted in the database (Laravel encrypt()), never in code or committed files.

## 2. User roles & permissions
| Role | Can do |
|---|---|
| Owner | Everything: settings, integrations, costs, profit, users, deleting data |
| Admin / Manager | Everything except billing, license and user deletion |
| Confirmation Agent | Sees only their assigned queue and the follow-up list; can edit an order's offer, address and city, change its status, add notes and open WhatsApp. Cannot see costs or profit |
| Packer | Sees only orders that are confirmed and sent to delivery; prints labels; marks orders as "packed" |

Every action is written to an activity log: who did what, when, and the old and new values.

## 3. Order intake
Orders can arrive from many sources at the same time:
- Public REST endpoint: `POST /api/v1/orders`, authenticated with a per-store API key. Any landing page or store can send orders to it.
- Webhook connectors for common platforms: YouCan, Shopify, WooCommerce. Build them as plug-in adapters.
- Google Sheets import: poll a sheet on a schedule and import new rows.
- Manual entry by an admin.
- CSV import.

Fields captured for each order: store, external order ID; customer name, phone, city, address; product(s), offer chosen, quantity, total price; customer note; utm_source, utm_medium, utm_campaign, fbclid, ttclid; IP address, user agent, timestamp.

Traffic source detection: set the order's source to TikTok, Facebook, Instagram or Other, based on the UTM parameters and click IDs. Show it next to the store name, for example "Store X – TikTok".

Phone normalization: convert numbers to international format. Morocco is the default (06… / 07… becomes +2126… / +2127…). The default country can be changed per installation.

## 4. Fake & duplicate order protection
Each order gets a risk flag and is routed automatically:
- No UTM and no click ID (when the setting is on): goes to the "Fake orders" list, not the agents' queue.
- Duplicate: same phone and same product within X hours. The order is merged, or flagged as a duplicate.
- Invalid phone format: goes to the fake list.
- Blacklisted phone: customers who refused delivery several times. The limit can be configured.
- Rate limiting on the API and a honeypot field, to stop bots.

An admin can move any order back from the fake list to the main queue.

## 5. Products & offers
Each product has: internal name and display name (can be Arabic, e.g. "جل المفاصل"); SKU; color (shown as a colored bar on every order card); unit cost; weight; default delivery provider; priority order (used when sorting labels); active or inactive.

Offers / bundles per product: e.g. 1 unit for 149 MAD; 2 + 1 free for 249 MAD; 3 + 2 free for 349 MAD. Each offer stores quantity paid, quantity free, price.

Upsells / add-ons: e.g. "+ add product Y for 50 MAD".

Auto-generated order note: a short line showing only the offer and any add-on, e.g. `2 + 1 جل المفاصل – 249 درهم + كريم X`. Agents can edit it.

## 6. Confirmation center (the core screen)
The order queue:
- New orders appear in real time (polling or server-sent events).
- Order cards are sorted by creation time (newest or oldest first, configurable).
- Each card shows: the colored product bar, product display name, offer, price, city, source tag, number of call attempts, and how long the order has been waiting.
- Assignment: orders are spread across online agents in turn (round-robin), or agents pick them manually.
- Lock: while one agent has an order open, other agents cannot open it.

Order statuses (fully configurable labels and colors): new; no_answer_1, no_answer_2, no_answer_3, then no_answer_final once the maximum number of attempts is reached (configurable); call_back_later with a date and time (the order comes back to the queue at that time); confirmed; cancelled with a reason (price, no longer needed, wrong number, ordered by mistake, other); duplicate; fake.

Agent actions: one-tap status buttons; edit the customer's details, the offer and the quantity, and recalculate the total; Call (tel: link); WhatsApp (wa.me link with a pre-filled message from a template with variables {customer_name}, {product_display_name}, {offer}, {total}, {city}, {store_name}, {delivery_eta}; each product has its own template); add an internal note.

Agent stats: calls per day, confirmation rate, average time per order.

## 7. Delivery company integration (provider-agnostic)
Adapter pattern. `DeliveryProvider` interface: `createShipment(Order)`, `getStatus(trackingNumber)`, `cancelShipment(trackingNumber)`, `getLabel(trackingNumber)`, `listCities()` / `listZones()`, `getFees(city, weight)` (optional), `handleWebhook(Request)`.
- Built-in adapters: start with YouCan Ship; add others as API docs become available.
- Generic configurable REST adapter (very important): base URL, auth type (API key header, Bearer, Basic) and credentials; endpoint + method for create / status / cancel / label; JSON field-mapping template and response paths for tracking number and label URL.
- Status mapping table per provider → in_transit, out_for_delivery, delivered, returned, refused, no_answer_courier, wrong_address, postponed, cancelled, lost_damaged.
- City mapping table with fuzzy matching plus manual fixes.
- Several providers active at once; choose provider per product, city or store via rules.

Sending: automatic mode (X minutes after confirmation, default 1, per product) or manual mode ("Ready to send" list, "ما تصيفطوش"), per product. Retries with backoff; errors shown in plain words. Status sync via webhooks and polling every 30–60 minutes.

## 8. Follow-up ("Suivi")
Undelivered orders (no_answer_courier, postponed, wrong_address, refused) go to a follow-up queue. Agent reschedules (pushed to provider if possible), updates address, or cancels/returns. Frequent refusers are tagged and fed into the blacklist.

## 9. Packing & labels
Packer view of sent, not-yet-packed orders. Bulk merged label PDF. Sort rules: product priority, multi-product orders last, then price ascending. Summary page on top (parcels per product and offer, total). Upload a provider label PDF and reorder its pages with the same rules. Optional Google Drive export of each day's labels. Mark as packed with timestamp.

## 10. Google Sheets sync (optional)
Two-way or one-way. "Commandes" tab and "Fake orders" tab. Columns: date, store, source; product, offer, price; customer, phone, city; confirmation status, agent; provider, tracking number, delivery status, last update. Every status change updates the row.

## 11. Dashboard & reports
Filters: date range, store, product, source, agent, city, provider. KPIs: orders received (real vs fake), confirmation rate, delivery rate, return/refusal rate, pending orders, revenue collected. Breakdowns by product, source, city, agent, provider; rankings; charts; CSV/PDF export.

## 12. Profit calculation
Inputs: unit cost × units shipped (free units included); delivery fee rules per provider (delivered only or all, return fee, COD %); packaging cost; confirmation cost (optional); ad spend per day per store/product/platform entered manually or by Meta/TikTok CSV. Outputs per day, product and store: revenue, costs, net profit, cost per delivered order, break-even max ad cost per order. Recalculated every 12 hours and on demand. Owner/Admin only.

## 13. Notifications
Sound + badge on new orders. Optional email/Telegram alerts (delivery API failure, stuck orders, daily summary). Room for a WhatsApp Business API connector later.

## 14. Settings (all from the admin panel)
Company name, logo, colors, default language, currency, default country code; stores and API keys, webhook connectors; products, offers, colors; delivery providers, status mapping, city mapping, routing rules; automation (auto-send delay, max call attempts, callback rules, fake-order rules, blacklist threshold); WhatsApp templates; Google Sheets/Drive; label sorting rules; users and roles.

## 15. Licensing & distribution
License key checked against a central server with offline grace period. Installer (command or web wizard). Update system (git pull + migrations or zip updater). Daily DB backup, keep 14 days.

## 16. Security
Hashed passwords; optional 2FA for Owner; CSRF, rate limiting, input validation; encrypted API credentials; role-based access on every route and query (agents never see costs or profit); no customer data on public URLs; activity log cannot be edited.

## 17. Main database tables
users, roles, stores, store_api_keys, products, product_offers, orders, order_items, order_status_history, call_attempts, customers, blacklist, delivery_providers, provider_status_map, provider_city_map, shipments, shipment_events, labels, ad_spend, cost_settings, whatsapp_templates, settings, activity_log, sheet_sync_log, license

## 18. Build phases (deliver and test each phase before starting the next)
1. **Core**: auth and roles, products and offers, order intake (API and manual), fake-order filtering, the confirmation queue with statuses and WhatsApp templates.
2. **Delivery**: provider interface, YouCan Ship adapter, generic REST adapter, status and city mapping, auto and manual sending, status sync.
3. **Operations**: follow-up queue, packer view, sorted label PDFs with summary page, Google Drive export.
4. **Data**: Google Sheets sync, dashboard and reports, profit calculator with ad-spend input.
5. **Product**: licensing, installer, updater, backups, three UI languages, final security review.

Acceptance test for every phase: use real sample orders; test from a mobile phone as an agent would; run start to finish: order in → confirm → ship → delivered → profit shown correctly.
