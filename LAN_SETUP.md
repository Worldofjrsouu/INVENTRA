# LAN Setup Guide (Laravel + Vite)

## 1. Environment (`.env`)

- Set `APP_URL=http://192.168.1.10:8000`
- Keep `DB_HOST=127.0.0.1` (only the server laptop talks to the database).

## 2. Windows Static IP Configuration

Configure IPv4 manually on each laptop:

- **Server laptop:** `192.168.1.10`
- **Client laptops:** `192.168.1.11` to `192.168.1.13`
- **Subnet mask:** `255.255.255.0`
- **Default gateway / DNS:** Leave blank (none)

Steps on Windows:
1. Open **Settings** → **Network & internet** → **Ethernet** (or **Wi-Fi**).
2. Click **Edit** next to **IP assignment** and choose **Manual**.
3. Toggle **IPv4** on, enter the IP address and subnet mask `255.255.255.0`, leave Gateway and DNS blank, and click **Save**.

## 3. Windows Firewall (Server Laptop)

Run PowerShell as **Administrator** on the server laptop and allow port `8000`:

```powershell
New-NetFirewallRule -DisplayName "App Ports" -Direction Inbound -Protocol TCP -LocalPort 8000 -Action Allow
```

## 4. Build Assets & Start the Server

On the server laptop, build the frontend assets so client laptops do not need the Vite dev server:

```powershell
npm run build
```

Start Laravel listening on all network interfaces:

```powershell
php artisan serve --host=0.0.0.0 --port=8000
```

## 5. Switch-Day Steps (Client Laptops)

1. Verify connectivity from a client laptop:
   ```powershell
   ping 192.168.1.10
   ```
2. Open a browser on the client laptop and navigate to:
   ```
   http://192.168.1.10:8000
   ```
