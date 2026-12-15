# INVENTRA — Free Cloud Deployment Guide (Render + TiDB Cloud Starter)

This guide covers deploying the `deploy/render-free` branch of **INVENTRA** (Laravel 13.39.0 / PHP 8.4) to **Render Free Web Service** using **TiDB Cloud Starter** (MySQL-compatible) at **\$0 cost**, while keeping your local MySQL installation untouched.

---

## 1. Free-Tier Limits & Zero-Charge Safeguards

### Render Free Web Service
- **Cost:** \$0/month (no credit card required for Free Web Services).
- **Resources:** 512 MB RAM, 0.1 CPU, 750 free instance hours/month.
- **Spin-down behavior:** Sleeps after **15 minutes of inactivity**; next request takes ~30–60 seconds to wake up.
- **Ephemeral filesystem:** Local container files reset on redeploy/restart (safe for INVENTRA because all data is in MySQL and CSV exports stream directly to the browser).
- **Safeguard in `render.yaml`:** `plan: free` and `autoDeploy: false` are explicitly set. Do **not** attach Render Persistent Disks or upgrade the plan.

### TiDB Cloud Starter (Serverless Free Tier)
- **Cost:** \$0/month (no credit card required when spending limit stays at \$0).
- **Free Quota:** 5 GiB row storage + 50 million Request Units (RUs) / month.
- **Mandatory TLS:** Connects on **port `4000`** with `MYSQL_ATTR_SSL_CA=/etc/ssl/certs/ca-certificates.crt`.
- **Safeguard:** Keep TiDB Cloud Starter's monthly spending limit set to **\$0** (default) so you cannot incur unexpected charges.

---

## 2. Step-by-Step Manual Setup (When You Approve Deployment)

### Step A — Push the Deployment Branch (Never `main` or `defense-ready`)
```powershell
git -C C:\Projects\INVENTRA-render-free-wt push -u inventra deploy/render-free
```

### Step B — Create a Free TiDB Cloud Starter Cluster
1. Sign up / log in at https://tidbcloud.com.
2. Click **Create Cluster** → choose **Starter** (\$0/month).
3. Select the region closest to your Render region (e.g., **Singapore** or **Oregon**).
4. Click **Connect** → **Generate Password** and save the credentials securely (never commit them):
   - `DB_HOST` (e.g., `gateway01.ap-southeast-1.prod.aws.tidbcloud.com`)
   - `DB_PORT` = `4000`
   - `DB_USERNAME` (format: `<prefix>.root`)
   - `DB_PASSWORD`
5. In the TiDB SQL Editor (or via `mysql` client), create the database:
   ```sql
   CREATE DATABASE IF NOT EXISTS gym_supplement_inventory CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

### Step C — Generate a Fresh Production `APP_KEY`
Run locally (prints to terminal only; does **not** touch local `.env`):
```powershell
php -C C:\Projects\INVENTRA-render-free-wt\artisan key:generate --show
```

### Step D — Create the Render Free Web Service
1. Sign up / log in at https://dashboard.render.com and connect your GitHub account.
2. Click **New +** → **Web Service** → select `Worldofjrsouu/INVENTRA`.
3. Configure:
   - **Branch:** `deploy/render-free`
   - **Runtime:** `Docker`
   - **Instance Type:** **Free (\$0/month)**
   - **Health Check Path:** `/up`
4. Add the environment variables from `.env.render.example` in **Environment → Environment Variables**:
   - Fill in `APP_KEY`, `APP_URL` (your `https://<service>.onrender.com` URL), `DB_HOST`, `DB_DATABASE=gym_supplement_inventory`, `DB_USERNAME`, `DB_PASSWORD`.
   - Keep `MYSQL_ATTR_SSL_CA=/etc/ssl/certs/ca-certificates.crt`, `DB_PORT=4000`, `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=sync`, `LOG_CHANNEL=stderr`.
5. Click **Create Web Service**.

---

## 3. Safe Database Migration / Import Plan (Local DB Preserved)

### Always Back Up Your Local MySQL First (Read-Only)
```powershell
mkdir C:\Projects\inventra-backups -Force
mysqldump -u root --single-transaction --routines --triggers gym_supplement_inventory > C:\Projects\inventra-backups\gym_supplement_inventory_backup.sql
```
*(Your local `gym_supplement_inventory` database and `C:\Projects\gym-supplement-inventory\.env` remain completely untouched.)*

### Option 1 — Fresh Cloud Schema (Recommended First)
- Temporarily set `RUN_MIGRATIONS=true` in Render Environment Variables for the initial deploy, let Render run `php artisan migrate --force`, then set `RUN_MIGRATIONS=false` again.
- Register the initial Administrator account at `https://<your-app>.onrender.com/register`.

### Option 2 — Copy Existing Local Records to TiDB Cloud
1. Run migrations first (Option 1) so TiDB has the exact schema.
2. Export data-only from local MySQL (excluding ephemeral `sessions`, `cache`, `cache_locks`, `jobs`, `failed_jobs`, `migrations`):
   ```powershell
   mysqldump -u root --no-create-info --single-transaction --skip-triggers `
     --ignore-table=gym_supplement_inventory.migrations `
     --ignore-table=gym_supplement_inventory.sessions `
     --ignore-table=gym_supplement_inventory.cache `
     --ignore-table=gym_supplement_inventory.cache_locks `
     --ignore-table=gym_supplement_inventory.jobs `
     --ignore-table=gym_supplement_inventory.job_batches `
     --ignore-table=gym_supplement_inventory.failed_jobs `
     gym_supplement_inventory > C:\Projects\inventra-backups\inventra_data_only.sql
   ```
3. Import into TiDB Cloud over TLS:
   ```powershell
   mysql --ssl-mode=VERIFY_IDENTITY -h <DB_HOST> -P 4000 -u <DB_USERNAME> -p gym_supplement_inventory < C:\Projects\inventra-backups\inventra_data_only.sql
   ```
4. Verify record counts in TiDB Cloud and delete temporary `.sql` files if no longer needed (never commit them).

---

## 4. Pre-Defense Verification Checklist
- [ ] `GET /up` returns HTTP 200.
- [ ] Landing page & Login load with compiled CSS/fonts (no broken assets, HTTPS enforced).
- [ ] Admin, Procurement, and Staff login and role-based route protection work.
- [ ] Stock-In, Stock-Out, Stock Adjustment, and Transaction History persist in TiDB Cloud.
- [ ] Expiration Monitoring, Replenishment Requests, Supplier Recommendations, and Deliveries work.
- [ ] CSV Inventory Report Export downloads cleanly.
- [ ] Local app at `http://127.0.0.1:8000` still runs offline against local MySQL independently.
