# INVENTRA — Gym Supplement Inventory Management System

**Smarter Inventory. Better Control.**

INVENTRA is a web-based **Gym Supplement Inventory Management System** built with Laravel 13 and MySQL 8.0. It is designed strictly for **inventory management**—tracking supplement products, categories, suppliers, batch/lot-level expiration dates, FEFO stock movements, physical stock adjustments, weekly physical inventory reviews, replenishment requests, supplier delivery monitoring, discrepancy resolution, and acquisition-cost valuation.

INVENTRA intentionally excludes POS, sales transactions, checkout, customer management, customer orders, payment processing, revenue/profit tracking, e-commerce, and multi-warehouse management.

---

## Technology Stack

- **Backend:** PHP 8.4 (`^8.3`), Laravel 13
- **Database:** MySQL 8.0 (InnoDB, foreign keys, `CHECK` constraints, active product uniqueness)
- **Frontend:** Laravel Blade, Vite 8, Tailwind CSS 4, Lucide Icons
- **Testing:** PHPUnit 12 (SQLite in-memory + MySQL 8.0 migration verification)

---

## User Roles & Permissions

| Capability | Admin | Inventory Staff | Procurement Officer |
| :--- | :---: | :---: | :---: |
| Role-Scoped Dashboard & Action Queue | Yes | Yes | Yes |
| Products Catalog (View) | Full CRUD + Archive/Restore | Read-Only | Read-Only |
| Categories Management | Full CRUD | No | No |
| Suppliers Management | Full CRUD + Archive/Restore + Profile | Read-Only Directory & Profile | Read-Only Directory & Profile |
| Stock-In / Stock-Out / Stock Adjustment | Yes | Yes (with required reason/remarks) | No |
| Weekly Physical Inventory Reviews | Yes | Yes | No |
| Replenishment Requests | Review, Approve & Reject (reason required) | Submit & Track Own Requests | View Admin-Approved Requests Only |
| Supplier Deliveries | Oversight & Discrepancy Resolution | Physical Receipt Confirmation (Full, Partial & Zero-Unit) | Schedule & Update Open Deliveries |
| Reports & CSV Export | Yes (with print & formula-safe CSV) | No | Read-Only Reports & CSV Export |
| User Account Management & Auth Codes | Yes | Own Account Settings Only | Own Account Settings Only |
| System Settings & Expiration Alert Window | Yes (1–365 days, default 60) | No | No |

---

## Core Inventory & Workflow Business Rules

### 1. Transaction-Safe Inventory Operations (`InventoryService`)
- All stock-changing operations run inside `DB::transaction()` with row-level locking (`lockForUpdate()`).
- **Stock-In:** Creates a new `product_batches` lot record with its own `quantity_received`, `quantity_remaining`, and `expiration_date` (never overwriting existing batches' expiration dates).
- **FEFO Stock-Out:** Consumes active batches in **First-Expired, First-Out** order (dated batches earliest-expiration first, undated batches last, deterministic tie-breakers `received_at ASC, id ASC`). Removals with reason `Expired Stock` prioritize already-expired batches first. Negative stock is strictly prevented.
- **Stock Adjustments:** Recorded with distinct `transaction_type = 'adjustment'`, storing authoritative locked `quantity_before`, `quantity_after`, positive `quantity` delta, and audit remarks. Decreases consume batches via FEFO; increases create an `ADJUSTMENT` reconciliation batch.
- **Aggregate Synchronization:** After every stock movement, `products.stock_quantity` stays synchronized with `SUM(product_batches.quantity_remaining)` and `products.expiration_date` reflects the earliest active non-null batch expiry.

### 2. Weekly Physical Inventory Reviews (`inventory_reviews`)
- Authorized **Admin** and **Inventory Staff** users count active products against the locked system quantity.
- **Zero variance:** Saved with status `verified` (no unnecessary stock transaction created).
- **Nonzero variance:** Atomically invokes `InventoryService::adjustStock()`, links `inventory_transaction_id`, and sets status `adjusted`.

### 3. Replenishment & Supplier Delivery Lifecycle
1. **Staff** submits a replenishment request for an active product.
2. **Admin** approves (verifying product eligibility) or rejects (requiring decision notes).
3. **Procurement Officer** schedules one or more deliveries against the approved request using registered active suppliers.
4. **Staff** confirms physical receipt:
   - **Full receipt:** Stocks in full quantity, creates batch + `stock_in` transaction, marks `received`.
   - **Partial receipt:** Stocks in actual received units only, requires discrepancy notes, escalates `discrepancy_status = open`, releases unreceived balance for follow-up delivery.
   - **Zero-unit receipt (`0`):** Requires discrepancy notes, escalates `discrepancy_status = open`, does **not** increase stock, and does **not** create a zero-quantity transaction.
   - Over-delivery (`actual > expected`) and duplicate receipt confirmations are rejected.
5. **Admin** reviews and resolves escalated discrepancies with recorded resolution notes.

### 4. Product Archival & Duplicate Protection
- Archiving/deleting a product is blocked while `stock_quantity > 0`, pending replenishment requests exist, or outstanding deliveries (`pending`, `in_transit`, `delayed`) reference it.
- Active product uniqueness is enforced at the database level via `products.active_identity_key` (normalized name, brand, category, and supplier), while archived historical records hold `NULL` so audit trails remain intact.

### 5. Inventory Valuation & Configurable Expiration Monitoring
- **Acquisition Cost Valuation Only:** `SUM(purchase_price × stock_quantity)`. No retail value, revenue, profit, or selling-price calculations exist.
- **Configurable Alert Window:** Admins configure `gym_settings.expiration_alert_days` (`1–365`, default `60`).
- **Batch-Aware Classification:**
  - **Expired:** Active batches with `quantity_remaining > 0` and `expiration_date < today`.
  - **Expiring Soon:** Active batches with `quantity_remaining > 0` and `expiration_date` between `today` and `today + expiration_alert_days` (inclusive). Zero-stock items are excluded.

---

## Core Database Entities

1. `users` — Role-based accounts (`admin`, `staff`, `procurement`), structured name fields, `status` (`active`/`inactive`).
2. `categories` — Normalized supplement categories.
3. `suppliers` — Registered suppliers with `SoftDeletes` and dedicated Supplier Profile & Activity views.
4. `products` — Supplement catalog with `purchase_price`, `stock_quantity`, `low_stock_threshold`, `active_identity_key`, and `SoftDeletes`.
5. `product_batches` — Lot/batch-level quantities and independent expiration dates (`OPENING-BALANCE` backfill for pre-existing stock).
6. `inventory_transactions` — Immutable audit log (`stock_in`, `stock_out`, `adjustment`, `quantity_before`, `quantity_after`, `remarks`).
7. `inventory_reviews` — Weekly physical count records (`verified` / `adjusted`, linked to `inventory_transaction_id`).
8. `replenishment_requests` — Staff-initiated, Admin-reviewed restock requests.
9. `supplier_deliveries` — Procurement-scheduled deliveries with Staff physical receipt verification and Admin discrepancy resolution.
10. `gym_settings` & `admin_authorization_codes` — Gym profile, `expiration_alert_days`, and single-use expiring Admin registration codes.

---

## Local Setup, Environment & Provisioning

1. **Install dependencies:**
   ```bash
   composer install
   npm install
   ```
2. **Configure environment:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   - Set MySQL credentials (`DB_DATABASE=gym_supplement_inventory`, `DB_USERNAME`, `DB_PASSWORD`).
   - **Reverse Proxies (`TRUSTED_PROXIES`):** Leave blank locally so client-supplied `X-Forwarded-*` headers are never trusted. Set to explicit proxy IPs/CIDRs (or `*` only behind a managed edge proxy like Vercel that strips untrusted headers).
3. **Run database migrations:**
   ```bash
   php artisan migrate
   ```
4. **Secure Admin Provisioning (No Hardcoded Credentials):**
   - **Recommended (All Environments):**
     ```bash
     php artisan inventra:provision-admin
     ```
   - **Development-Only Seeding:** `AdminStaffSeeder` is disabled in `production`, never overwrites existing passwords (`firstOrCreate`), and only provisions accounts when `SEED_ADMIN_EMAIL` / `SEED_ADMIN_PASSWORD` (etc.) are explicitly set in `.env`.
5. **Build frontend assets & run locally:**
   ```bash
   npm run build
   php artisan serve
   ```

---

## Running Tests & Audits

```bash
php artisan test
composer validate --no-check-publish
composer audit
npm audit
npm run build
```
