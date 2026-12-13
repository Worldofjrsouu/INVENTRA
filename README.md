# INVENTRA: Gym Supplement Inventory Management System

**Smarter Inventory. Better Control.**

INVENTRA is a web-based **Gym Supplement Inventory Management System** built with Laravel and MySQL. It is designed strictly for **inventory management**—tracking supplement stock levels, suppliers, categories, expiration dates, stock-in/stock-out movements, physical stock adjustments, and acquisition-cost valuation—without Sales, POS, Customer, Order, or Payment modules.

---

## Project Objectives

- Centralize gym supplement catalog, category, and supplier records in a normalized MySQL database.
- Enforce atomic, race-condition-safe stock updates (`DB::transaction` + `lockForUpdate()`) with negative-stock prevention.
- Maintain a complete, auditable ledger of all stock movements (`inventory_transactions`).
- Provide role-based access control separating **Admin** and **Staff** responsibilities.
- Support inventory valuation (using `purchase_price`), low-stock alerts, 60-day shelf-life monitoring, and CSV/print reporting.

---

## Key Features (Inventory-Only)

- **Role-Based Authentication & Security:**
  - Public registration creates `inactive` Staff accounts pending Admin activation.
  - Admin registration is protected by single-use, expiring `AdminAuthorizationCode` tokens (SHA-256 hashed).
- **Product, Category & Supplier Management:**
  - Normalized `categories` and `suppliers` with controlled deletion & archiving (`SoftDeletes` preserves historical audit trails).
  - Product tracking with `purchase_price`, `stock_quantity`, `low_stock_threshold`, and `expiration_date`.
- **Inventory Operations (`InventoryService`):**
  - **Stock-In:** Record incoming deliveries and update stock atomically.
  - **Stock-Out:** Record dispatches with reason tracking and negative-stock blocking.
  - **Stock Adjustment:** Reconcile physical shelf counts against system records.
- **Reports & Exports:**
  - Filterable inventory reports by category, search term, and date range.
  - Acquisition-cost valuation (`stock_quantity * purchase_price`), replenishment lists, 60-day expiration alerts, print view, and formula-injection-safe CSV export.

---

## Roles & Permissions

| Capability | Admin | Staff |
| :--- | :---: | :---: |
| Dashboard & Stock Alerts | Yes | Yes (Staff Dashboard) |
| View Products & Suppliers | Yes (Full CRUD + Archive) | Yes (Read-Only) |
| Category Management | Yes (Full CRUD) | No |
| Stock-In / Stock-Out / Stock Adjustment | Yes | Yes (with required remarks/reason) |
| Reports & CSV Export | Yes | No |
| Staff Account Management | Yes | No |
| Gym Settings & Admin Auth Codes | Yes | Own Account Settings Only |

---

## Core Business Entities (5-Entity EER)

1. **`users`** — Admin and Staff accounts (`role`, `position`, `status`).
2. **`categories`** — Normalized supplement categories (`name`, `slug`, `description`).
3. **`suppliers`** — Supplement suppliers (`supplier_name`, `contact_person`, `phone_number`, `email`, `address`, `deleted_at`).
4. **`products`** — Supplement catalog items (`product_name`, `brand`, `category_id`, `supplier_id`, `purchase_price`, `stock_quantity`, `low_stock_threshold`, `expiration_date`, `deleted_at`).
5. **`inventory_transactions`** — Immutable audit log (`product_id`, `user_id`, `supplier_id`, `transaction_type`, `quantity`, `remarks`, `created_at`).

---

## Technology Stack

- **Backend:** PHP, Laravel
- **Database:** MySQL (InnoDB, foreign-key constraints, `CHECK (quantity > 0)`)
- **Frontend:** Laravel Blade, Vanilla JavaScript, Lucide Icons
- **Testing:** PHPUnit (in-memory SQLite)

---

## Local Setup & Installation

1. **Install PHP & Node dependencies:**
   ```bash
   composer install
   npm install
   ```

2. **Configure environment:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Update `.env` with your local MySQL credentials (`DB_DATABASE=gym_supplement_inventory`, `DB_USERNAME=root`, `DB_PASSWORD=`).

3. **Create the MySQL database & run migrations:**
   ```bash
   php artisan migrate
   ```
   *(Optional: run `php artisan db:seed` if you want to load any configured seeders.)*

4. **Run the application locally:**
   ```bash
   php artisan serve
   ```
   Open `http://127.0.0.1:8000` in your browser.

---

## Running the Test Suite

```bash
php artisan test
```
