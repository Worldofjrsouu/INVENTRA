<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>INVENTRA — Gym Supplement Inventory Management System</title>
    <link rel="icon" type="image/png" href="{{ asset('images/inventra-logo.png') }}">

    <script>
        (function () {
            const savedTheme = localStorage.getItem('gym_theme') || 'dark';
            if (savedTheme === 'dark') {
                document.documentElement.classList.add('dark');
                document.documentElement.setAttribute('data-theme', 'dark');
            } else {
                document.documentElement.classList.remove('dark');
                document.documentElement.setAttribute('data-theme', 'light');
            }
        })();
    </script>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, Roboto, Helvetica, Arial, sans-serif;
        }

        :root {
            --nf-bg: #F8FAFC;
            --nf-surface: #FFFFFF;
            --nf-surface-alt: #F1F5F9;
            --nf-text: #0F172A;
            --nf-text-muted: #475569;
            --nf-border: rgba(15, 23, 42, 0.10);
            --nf-blue: #2563EB;
            --nf-blue-hover: #1D4ED8;
            --nf-navy: #0F172A;
            --nf-divider: #E2E8F0;
        }

        html.dark,
        body.dark-mode {
            --nf-bg: #050811;
            --nf-surface: #0B1222;
            --nf-surface-alt: #0F172A;
            --nf-text: #FFFFFF;
            --nf-text-muted: #94A3B8;
            --nf-border: rgba(255, 255, 255, 0.10);
            --nf-divider: rgba(255, 255, 255, 0.08);
        }

        html.dark .inv-logo-light,
        body.dark-mode .inv-logo-light {
            display: none !important;
        }

        html.dark .inv-logo-dark,
        body.dark-mode .inv-logo-dark {
            display: block !important;
        }

        /* On hero overlay, always render the crisp white+blue transparent logo */
        .nf-hero-wrap .inv-logo-light {
            display: none !important;
        }
        .nf-hero-wrap .inv-logo-dark {
            display: block !important;
        }

        body {
            min-height: 100vh;
            background: var(--nf-bg);
            color: var(--nf-text);
            -webkit-font-smoothing: antialiased;
            overflow-x: hidden;
        }

        /* ==============================================================
           NETFLIX-INSPIRED FULL-BLEED CINEMATIC HERO
           ============================================================== */
        .nf-hero-wrap {
            position: relative;
            min-height: 86vh;
            display: flex;
            flex-direction: column;
            background:
                linear-gradient(180deg, rgba(5, 8, 17, 0.88) 0%, rgba(5, 8, 17, 0.48) 46%, rgba(5, 8, 17, 0.96) 94%, #050811 100%),
                radial-gradient(circle at 50% 35%, rgba(37, 99, 235, 0.24) 0%, transparent 62%),
                url('https://images.unsplash.com/photo-1534438327276-14e5300c3a48?auto=format&fit=crop&w=1800&q=80') center/cover no-repeat;
            color: #FFFFFF;
            border-bottom: 6px solid rgba(37, 99, 235, 0.35);
        }

        html:not(.dark) .nf-hero-wrap {
            background:
                linear-gradient(180deg, rgba(15, 23, 42, 0.86) 0%, rgba(15, 23, 42, 0.56) 50%, rgba(15, 23, 42, 0.92) 100%),
                url('https://images.unsplash.com/photo-1534438327276-14e5300c3a48?auto=format&fit=crop&w=1800&q=80') center/cover no-repeat;
        }

        .nf-topbar {
            width: 100%;
            max-width: 1320px;
            margin: 0 auto;
            padding: 24px 36px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }

        .nf-top-actions {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .nf-theme-btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 8px 14px;
            border-radius: 4px;
            border: 1px solid rgba(255, 255, 255, 0.28);
            background: rgba(15, 23, 42, 0.65);
            color: #FFFFFF;
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.16s ease, border-color 0.16s ease;
        }

        .nf-theme-btn:hover {
            background: rgba(37, 99, 235, 0.35);
            border-color: #60A5FA;
        }

        .nf-signin-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 9px 20px;
            border-radius: 4px;
            background: var(--nf-blue);
            color: #FFFFFF;
            font-size: 14.5px;
            font-weight: 700;
            text-decoration: none;
            transition: background 0.16s ease;
        }

        .nf-signin-btn:hover {
            background: var(--nf-blue-hover);
        }

        .nf-hero-body {
            flex: 1;
            max-width: 920px;
            margin: 0 auto;
            padding: 40px 28px 72px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
        }

        .nf-kicker {
            font-size: 13.5px;
            font-weight: 700;
            letter-spacing: 0.18em;
            text-transform: uppercase;
            color: #60A5FA;
            margin-bottom: 16px;
        }

        .nf-hero-title {
            font-size: clamp(2.6rem, 5.6vw, 4.4rem);
            font-weight: 900;
            letter-spacing: -0.03em;
            line-height: 1.06;
            color: #FFFFFF;
            margin-bottom: 18px;
        }

        .nf-hero-sub {
            font-size: clamp(1.1rem, 2vw, 1.45rem);
            font-weight: 500;
            color: #E2E8F0;
            margin-bottom: 12px;
        }

        .nf-hero-desc {
            font-size: 16.5px;
            line-height: 1.6;
            color: #CBD5E1;
            max-width: 660px;
            margin-bottom: 32px;
        }

        .nf-hero-cta {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 16px 34px;
            border-radius: 4px;
            background: var(--nf-blue);
            color: #FFFFFF;
            font-size: 19px;
            font-weight: 800;
            text-decoration: none;
            letter-spacing: 0.01em;
            transition: background 0.16s ease, transform 0.16s ease;
        }

        .nf-hero-cta:hover {
            background: var(--nf-blue-hover);
            transform: translateY(-1px);
        }

        .nf-hero-stats {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 32px;
            flex-wrap: wrap;
            margin-top: 40px;
            padding-top: 24px;
            border-top: 1px solid rgba(255, 255, 255, 0.14);
            width: 100%;
            max-width: 620px;
        }

        .nf-stat strong {
            display: block;
            font-size: 26px;
            font-weight: 800;
            color: #FFFFFF;
            line-height: 1.1;
        }

        .nf-stat span {
            font-size: 12.5px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #94A3B8;
        }

        /* ==============================================================
           NETFLIX POSTER RAIL — TRACKED SUPPLEMENTS
           ============================================================== */
        .nf-section {
            max-width: 1320px;
            margin: 0 auto;
            padding: 58px 36px;
        }

        .nf-section-border {
            border-top: 1px solid var(--nf-divider);
        }

        .nf-section-title {
            font-size: clamp(1.55rem, 2.4vw, 2rem);
            font-weight: 800;
            letter-spacing: -0.02em;
            color: var(--nf-text);
            margin-bottom: 8px;
        }

        .nf-section-sub {
            font-size: 15.5px;
            color: var(--nf-text-muted);
            margin-bottom: 26px;
        }

        .nf-rail {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 20px;
        }

        .nf-poster {
            position: relative;
            height: 270px;
            border-radius: 8px;
            overflow: hidden;
            background: #0F172A;
            border: 1px solid var(--nf-border);
            transition: transform 0.24s ease, border-color 0.24s ease;
        }

        .nf-poster:hover {
            transform: scale(1.03);
            border-color: var(--nf-blue);
        }

        .nf-poster img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            transition: transform 0.35s ease;
        }

        .nf-poster:hover img {
            transform: scale(1.06);
        }

        .nf-poster-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, rgba(5, 8, 17, 0.05) 30%, rgba(5, 8, 17, 0.92) 100%);
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            padding: 20px;
        }

        .nf-poster-tag {
            display: inline-block;
            align-self: flex-start;
            padding: 4px 10px;
            border-radius: 3px;
            background: var(--nf-blue);
            color: #FFFFFF;
            font-size: 11.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            margin-bottom: 8px;
        }

        .nf-poster-name {
            font-size: 18px;
            font-weight: 800;
            color: #FFFFFF;
            line-height: 1.25;
            margin-bottom: 4px;
        }

        .nf-poster-brand {
            font-size: 13.5px;
            color: #CBD5E1;
            font-weight: 500;
        }

        /* ==============================================================
           THREE WORKSPACES ROW (CLEAN NETFLIX REASON CARDS)
           ============================================================== */
        .nf-roles-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 20px;
        }

        .nf-role-card {
            background: var(--nf-surface);
            border: 1px solid var(--nf-border);
            border-top: 3px solid var(--nf-blue);
            border-radius: 8px;
            padding: 26px;
        }

        .nf-role-card h3 {
            font-size: 19px;
            font-weight: 800;
            color: var(--nf-text);
            margin-bottom: 10px;
        }

        .nf-role-card p {
            font-size: 15px;
            line-height: 1.6;
            color: var(--nf-text-muted);
        }

        /* ==============================================================
           MINIMAL FOOTER
           ============================================================== */
        .nf-footer {
            max-width: 1320px;
            margin: 0 auto;
            padding: 28px 36px 46px;
            border-top: 1px solid var(--nf-divider);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            font-size: 14px;
            color: var(--nf-text-muted);
        }

        @media (max-width: 960px) {
            .nf-rail,
            .nf-roles-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 600px) {
            .nf-topbar {
                padding: 18px 18px;
            }
            .nf-section {
                padding: 40px 18px;
            }
            .nf-footer {
                padding: 24px 18px 36px;
            }
            .nf-hero-cta {
                width: 100%;
            }
        }
    </style>
</head>
<body>

<div class="nf-hero-wrap">
    <header class="nf-topbar">
        <a href="{{ route('home') }}" style="text-decoration: none; display: inline-flex; align-items: center;" aria-label="INVENTRA Home">
            <x-inventra-logo size="md" :showTagline="true" />
        </a>

        <div class="nf-top-actions">
            <button type="button" class="nf-theme-btn" onclick="toggleLandingTheme()" id="landingThemeBtn" title="Switch White / Dark Mode">
                <i data-lucide="sun" id="landingThemeIcon" style="width: 15px; height: 15px;"></i>
                <span id="landingThemeText">White Mode</span>
            </button>

            @if(auth()->check())
                @php
                    $dashRoute = auth()->user()->role === 'procurement'
                        ? route('procurement.dashboard')
                        : (auth()->user()->role === 'staff' ? route('staff.dashboard') : route('dashboard'));
                @endphp
                <a href="{{ $dashRoute }}" id="topNavLoginBtn" class="nf-signin-btn">
                    Open Workspace
                </a>
            @else
                <a href="{{ route('login') }}" id="topNavLoginBtn" class="nf-signin-btn">
                    Sign In
                </a>
            @endif
        </div>
    </header>

    <section class="nf-hero-body">
        <div class="nf-kicker">Welcome to INVENTRA</div>
        <h1 class="nf-hero-title">Smarter Inventory.<br>Better Control.</h1>
        <p class="nf-hero-sub">Gym Supplement Inventory Management System</p>
        <p class="nf-hero-desc">
            Track every tub, scoop, expiration date, replenishment request, and supplier delivery across Admin, Inventory Staff, and Procurement workspaces.
        </p>

        @if(auth()->check())
            <a href="{{ $dashRoute }}" class="nf-hero-cta">
                <span>Enter Workspace</span>
                <i data-lucide="chevron-right" style="width: 22px; height: 22px;"></i>
            </a>
        @else
            <a href="{{ route('login') }}" class="nf-hero-cta">
                <span>Get Started</span>
                <i data-lucide="chevron-right" style="width: 22px; height: 22px;"></i>
            </a>
        @endif

        <div class="nf-hero-stats">
            <div class="nf-stat">
                <strong>{{ $totalProducts ?? 0 }}</strong>
                <span>Supplements</span>
            </div>
            <div class="nf-stat">
                <strong>{{ $totalBrands ?? 0 }}</strong>
                <span>Brands</span>
            </div>
            <div class="nf-stat">
                <strong>{{ $totalCategories ?? 0 }}</strong>
                <span>Categories</span>
            </div>
        </div>
    </section>
</div>

<main>
    <section class="nf-section">
        <h2 class="nf-section-title">Featured Supplement Catalog</h2>
        <p class="nf-section-sub">Live monitored gym supplement inventory tracked inside INVENTRA.</p>

        @php
            $showcaseItems = (isset($featuredProducts) && $featuredProducts->count() > 0)
                ? $featuredProducts->take(3)
                : collect([
                    (object) [
                        'name' => 'Gold Standard 100% Whey Protein',
                        'brand' => 'Optimum Nutrition',
                        'category_name' => 'Protein',
                        'image_url' => 'https://images.unsplash.com/photo-1593095948071-474c5cc2989d?auto=format&fit=crop&w=900&q=80',
                    ],
                    (object) [
                        'name' => 'Micronized Creatine Monohydrate',
                        'brand' => 'Performance Series',
                        'category_name' => 'Creatine',
                        'image_url' => 'https://images.unsplash.com/photo-1579722821273-0f6c7d44362f?auto=format&fit=crop&w=900&q=80',
                    ],
                    (object) [
                        'name' => 'Pre-Workout Energy Formula',
                        'brand' => 'Pro Strength Lab',
                        'category_name' => 'Pre-Workout',
                        'image_url' => 'https://images.unsplash.com/photo-1517836357463-d25dfeac3438?auto=format&fit=crop&w=900&q=80',
                    ],
                ]);
        @endphp

        <div class="nf-rail">
            @foreach($showcaseItems as $item)
                @php
                    $imgSrc = !empty($item->image)
                        ? asset('storage/' . $item->image)
                        : ($item->image_url ?? 'https://images.unsplash.com/photo-1593095948071-474c5cc2989d?auto=format&fit=crop&w=900&q=80');
                    $catLabel = $item->category->name ?? $item->category_name ?? 'Supplement';
                @endphp
                <article class="nf-poster">
                    <img src="{{ $imgSrc }}" alt="{{ $item->name }}">
                    <div class="nf-poster-overlay">
                        <span class="nf-poster-tag">{{ $catLabel }}</span>
                        <div class="nf-poster-name">{{ $item->name }}</div>
                        <div class="nf-poster-brand">{{ $item->brand ?? 'INVENTRA Tracked' }}</div>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    <section class="nf-section nf-section-border">
        <h2 class="nf-section-title">One Platform. Three Role Workspaces.</h2>
        <p class="nf-section-sub">Strict separation of duties from replenishment request to physical stock confirmation.</p>

        <div class="nf-roles-grid">
            <article class="nf-role-card">
                <h3>Admin / Owner</h3>
                <p>Oversees user accounts, catalog setup, replenishment approvals, discrepancy resolutions, inventory reports, and system settings.</p>
            </article>
            <article class="nf-role-card">
                <h3>Inventory Staff</h3>
                <p>Handles physical stock checks, stock-in, stock-out, documented adjustments, replenishment requests, and delivery receipt verification.</p>
            </article>
            <article class="nf-role-card">
                <h3>Procurement Officer</h3>
                <p>Maintains supplier records, coordinates approved replenishment requests, schedules supplier deliveries, and monitors overdue shipments.</p>
            </article>
        </div>
    </section>
</main>

<footer class="nf-footer">
    <span><strong>INVENTRA</strong> — Smarter Inventory. Better Control.</span>
    <span>Gym Supplement Inventory Management System</span>
</footer>

<script src="https://unpkg.com/lucide@latest"></script>
<script>
    function applyLandingTheme(theme) {
        const isDark = theme === 'dark';
        document.documentElement.classList.toggle('dark', isDark);
        document.body.classList.toggle('dark-mode', isDark);
        document.documentElement.setAttribute('data-theme', isDark ? 'dark' : 'light');
        localStorage.setItem('gym_theme', isDark ? 'dark' : 'light');

        const txt = document.getElementById('landingThemeText');
        const ico = document.getElementById('landingThemeIcon');
        if (txt && ico) {
            txt.textContent = isDark ? 'White Mode' : 'Dark Mode';
            ico.setAttribute('data-lucide', isDark ? 'sun' : 'moon');
        }
        if (window.lucide) lucide.createIcons();
    }

    function toggleLandingTheme() {
        const cur = localStorage.getItem('gym_theme') || 'dark';
        applyLandingTheme(cur === 'dark' ? 'light' : 'dark');
    }

    document.addEventListener('DOMContentLoaded', function () {
        applyLandingTheme(localStorage.getItem('gym_theme') || 'dark');
    });
</script>
</body>
</html>
