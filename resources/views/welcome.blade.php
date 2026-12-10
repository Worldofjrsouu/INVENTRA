<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>INVENTRA: Gym Supplement Inventory Management System</title>

    <script>
        (function() {
            const savedTheme = localStorage.getItem('gym_theme') || 'light';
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
            font-family: 'Segoe UI', Arial, sans-serif;
        }

        :root {
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --primary-light: #eff6ff;
            --navy: #0f172a;
            --navy-light: #1e293b;
            --background: #f8fafc;
            --card-bg: #ffffff;
            --text-dark: #0f172a;
            --text-body: #334155;
            --text-muted: #64748b;
            --border: #e2e8f0;
            --badge-green: #dcfce7;
            --badge-green-text: #15803d;
            --badge-amber: #fef3c7;
            --badge-amber-text: #b45309;
        }

        html.dark, body.dark-mode {
            --background: #090d16;
            --card-bg: #131c2e;
            --text-dark: #f8fafc;
            --text-body: #cbd5e1;
            --text-muted: #94a3b8;
            --border: #223049;
            --navy: #060911;
            --navy-light: #0d1525;
            --primary-light: rgba(37, 99, 235, 0.2);
            background: #090d16 !important;
            color: #f8fafc !important;
        }

        body {
            background: var(--background);
            color: var(--text-dark);
            min-height: 100vh;
            line-height: 1.6;
            transition: background 0.25s ease, color 0.25s ease;
        }

        a {
            color: inherit;
            text-decoration: none;
        }

        /* NAVBAR */
        .landing-nav {
            position: sticky;
            top: 0;
            z-index: 1000;
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--border);
            padding: 16px 28px;
            transition: all 0.25s ease;
        }

        html.dark .landing-nav, body.dark-mode .landing-nav {
            background: rgba(19, 28, 46, 0.92) !important;
            border-color: #223049 !important;
        }

        .nav-container {
            max-width: 1480px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
        }

        .brand-logo {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 21px;
            font-weight: 800;
            letter-spacing: 0.5px;
            color: var(--text-dark);
        }

        .brand-icon {
            width: 42px;
            height: 42px;
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: white;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25);
        }

        .brand-logo span {
            color: #3b82f6;
        }

        .nav-menu {
            display: flex;
            align-items: center;
            gap: 26px;
        }

        .nav-link {
            font-size: 16px;
            font-weight: 600;
            color: var(--text-muted);
            transition: color 0.2s ease;
        }

        .nav-link:hover {
            color: #2563eb;
        }

        /* TOP RIGHT OPTIONS */
        .nav-actions {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .theme-btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 9px 15px;
            border-radius: 10px;
            border: 1px solid var(--border);
            background: var(--card-bg);
            color: var(--text-dark);
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.2s ease;
        }

        .theme-btn:hover {
            border-color: #2563eb;
            color: #2563eb;
        }

        .login-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 22px;
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: #ffffff !important;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 700;
            box-shadow: 0 4px 14px rgba(37, 99, 235, 0.25);
            transition: all 0.2s ease;
        }

        .login-btn:hover {
            background: linear-gradient(135deg, #1d4ed8, #1e40af);
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(37, 99, 235, 0.35);
        }

        .register-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 18px;
            background: transparent;
            color: var(--text-dark);
            border: 1px solid var(--border);
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.2s ease;
        }

        .register-btn:hover {
            border-color: #2563eb;
            color: #2563eb;
            background: var(--primary-light);
        }

        /* HERO SECTION */
        .hero-section {
            max-width: 1480px;
            margin: 0 auto;
            padding: 60px 28px 40px;
        }

        .hero-grid {
            display: grid;
            grid-template-columns: 1.15fr 0.85fr;
            align-items: center;
            gap: 50px;
        }

        .welcome-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
            padding: 7px 16px;
            border-radius: 30px;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 22px;
        }

        html.dark .welcome-badge, body.dark-mode .welcome-badge {
            background: rgba(37, 99, 235, 0.15) !important;
            border-color: rgba(37, 99, 235, 0.4) !important;
            color: #93c5fd !important;
        }

        .hero-title {
            font-size: 46px;
            font-weight: 900;
            line-height: 1.18;
            letter-spacing: -1px;
            color: var(--text-dark);
            margin-bottom: 20px;
        }

        .hero-title span {
            background: linear-gradient(135deg, #2563eb, #3b82f6);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .hero-subtitle {
            font-size: 17px;
            color: var(--text-muted);
            line-height: 1.7;
            margin-bottom: 32px;
            max-width: 600px;
        }

        .hero-cta-group {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 14px;
            margin-bottom: 36px;
        }

        .hero-card-preview {
            position: relative;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 24px;
            padding: 24px;
            box-shadow: 0 20px 45px rgba(15, 23, 42, 0.08);
            overflow: hidden;
        }

        html.dark .hero-card-preview, body.dark-mode .hero-card-preview {
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.45) !important;
        }

        .hero-image-wrapper {
            width: 100%;
            height: 380px;
            border-radius: 18px;
            overflow: hidden;
            position: relative;
        }

        .hero-image-wrapper img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            transition: transform 0.4s ease;
        }

        .hero-image-wrapper:hover img {
            transform: scale(1.03);
        }

        .hero-overlay-tag {
            position: absolute;
            bottom: 18px;
            left: 18px;
            background: rgba(15, 23, 42, 0.85);
            backdrop-filter: blur(8px);
            color: white;
            padding: 10px 16px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            border: 1px solid rgba(255, 255, 255, 0.15);
        }

        /* STATS BAR */
        .stats-banner {
            max-width: 1480px;
            margin: 20px auto 60px;
            padding: 0 28px;
        }

        .stats-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: 28px 36px;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.03);
        }

        .stat-item {
            text-align: center;
            padding: 8px 12px;
            border-right: 1px solid var(--border);
        }

        .stat-item:last-child {
            border-right: none;
        }

        .stat-number {
            font-size: 32px;
            font-weight: 800;
            color: #2563eb;
            margin-bottom: 4px;
        }

        .stat-label {
            font-size: 15px;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* SECTION STYLING */
        .section-container {
            max-width: 1480px;
            margin: 0 auto;
            padding: 60px 28px;
        }

        .section-header {
            text-align: center;
            margin-bottom: 45px;
        }

        .section-pill {
            display: inline-block;
            background: #eff6ff;
            color: #2563eb;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            padding: 5px 14px;
            border-radius: 20px;
            margin-bottom: 12px;
        }

        html.dark .section-pill, body.dark-mode .section-pill {
            background: rgba(37, 99, 235, 0.15) !important;
            color: #93c5fd !important;
        }

        .section-title {
            font-size: 34px;
            font-weight: 800;
            color: var(--text-dark);
            margin-bottom: 12px;
            letter-spacing: -0.5px;
        }

        .section-desc {
            font-size: 16px;
            color: var(--text-muted);
            max-width: 650px;
            margin: 0 auto;
        }

        /* SUPPLEMENTS SHOWCASE (PICTURES) */
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 28px;
        }

        .supplement-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 4px 18px rgba(15, 23, 42, 0.04);
            display: flex;
            flex-direction: column;
            transition: all 0.3s ease;
        }

        .supplement-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 16px 32px rgba(37, 99, 235, 0.12);
            border-color: #93c5fd;
        }

        .supplement-thumb-box {
            position: relative;
            width: 100%;
            height: 220px;
            background: #f1f5f9;
            overflow: hidden;
        }

        html.dark .supplement-thumb-box, body.dark-mode .supplement-thumb-box {
            background: #0b1120 !important;
        }

        .supplement-thumb-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            transition: transform 0.4s ease;
        }

        .supplement-card:hover .supplement-thumb-box img {
            transform: scale(1.07);
        }

        .category-chip {
            position: absolute;
            top: 14px;
            left: 14px;
            background: rgba(15, 23, 42, 0.85);
            backdrop-filter: blur(6px);
            color: #ffffff;
            font-size: 11px;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stock-badge-corner {
            position: absolute;
            top: 14px;
            right: 14px;
            padding: 4px 10px;
            border-radius: 8px;
            font-size: 11px;
            font-weight: 700;
        }

        .stock-in {
            background: var(--badge-green);
            color: var(--badge-green-text);
        }

        .stock-low {
            background: var(--badge-amber);
            color: var(--badge-amber-text);
        }

        .supplement-details {
            padding: 22px;
            display: flex;
            flex-direction: column;
            flex: 1;
        }

        .supplement-brand {
            font-size: 12px;
            font-weight: 700;
            color: #2563eb;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 6px;
        }

        .supplement-name {
            font-size: 18px;
            font-weight: 800;
            color: var(--text-dark);
            margin-bottom: 8px;
            line-height: 1.35;
        }

        .supplement-desc {
            font-size: 13px;
            color: var(--text-muted);
            margin-bottom: 18px;
            line-height: 1.5;
            flex: 1;
        }

        .supplement-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-top: 14px;
            border-top: 1px solid var(--border);
            margin-top: auto;
        }

        .supplement-price {
            font-size: 20px;
            font-weight: 800;
            color: #16a34a;
        }

        .supplement-action {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #eff6ff;
            color: #2563eb;
            padding: 7px 14px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 700;
            border: 1px solid #dbeafe;
            transition: all 0.2s ease;
        }

        html.dark .supplement-action, body.dark-mode .supplement-action {
            background: rgba(37, 99, 235, 0.15) !important;
            border-color: rgba(37, 99, 235, 0.3) !important;
            color: #93c5fd !important;
        }

        .supplement-action:hover {
            background: #2563eb;
            color: white !important;
        }

        /* CATEGORIES TILES */
        .categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 22px;
        }

        .category-tile {
            position: relative;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: 24px;
            overflow: hidden;
            transition: all 0.25s ease;
        }

        .category-tile:hover {
            transform: translateY(-4px);
            border-color: #2563eb;
            box-shadow: 0 10px 25px rgba(37, 99, 235, 0.1);
        }

        .category-icon-box {
            width: 50px;
            height: 50px;
            border-radius: 14px;
            background: #eff6ff;
            color: #2563eb;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            margin-bottom: 16px;
        }

        html.dark .category-icon-box, body.dark-mode .category-icon-box {
            background: rgba(37, 99, 235, 0.2) !important;
            color: #60a5fa !important;
        }

        .category-tile h3 {
            font-size: 17px;
            font-weight: 700;
            margin-bottom: 6px;
            color: var(--text-dark);
        }

        .category-tile p {
            font-size: 13px;
            color: var(--text-muted);
        }

        /* FEATURES SECTION */
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 24px;
        }

        .feature-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: 28px;
            transition: all 0.25s ease;
        }

        .feature-card:hover {
            border-color: #2563eb;
            box-shadow: 0 10px 30px rgba(37, 99, 235, 0.08);
        }

        .feature-icon {
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, #2563eb, #3b82f6);
            color: white;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
        }

        .feature-card h3 {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 10px;
            color: var(--text-dark);
        }

        .feature-card p {
            font-size: 14px;
            color: var(--text-muted);
            line-height: 1.6;
        }

        /* WELCOMING CTA BANNER */
        .cta-banner {
            max-width: 1480px;
            margin: 40px auto 80px;
            padding: 0 28px;
        }

        .cta-box {
            background: linear-gradient(135deg, #0f172a, #1e293b, #1d4ed8);
            border-radius: 24px;
            padding: 55px 45px;
            color: white;
            text-align: center;
            box-shadow: 0 20px 45px rgba(15, 23, 42, 0.15);
            position: relative;
            overflow: hidden;
        }

        .cta-box::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -30%;
            width: 100%;
            height: 200%;
            background: radial-gradient(circle, rgba(37, 99, 235, 0.25) 0%, transparent 60%);
            pointer-events: none;
        }

        .cta-box h2 {
            font-size: 34px;
            font-weight: 800;
            margin-bottom: 14px;
            letter-spacing: -0.5px;
        }

        .cta-box p {
            font-size: 16px;
            color: #cbd5e1;
            max-width: 620px;
            margin: 0 auto 30px;
        }

        .cta-btn-group {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 16px;
            flex-wrap: wrap;
        }

        .cta-login-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #2563eb;
            color: white !important;
            padding: 13px 30px;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 700;
            box-shadow: 0 6px 18px rgba(37, 99, 235, 0.4);
            transition: all 0.2s ease;
        }

        .cta-login-btn:hover {
            background: #1d4ed8;
            transform: translateY(-2px);
        }

        .cta-reg-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255, 255, 255, 0.12);
            color: white !important;
            border: 1px solid rgba(255, 255, 255, 0.25);
            padding: 13px 26px;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 600;
            backdrop-filter: blur(8px);
            transition: all 0.2s ease;
        }

        .cta-reg-btn:hover {
            background: rgba(255, 255, 255, 0.22);
        }

        /* FOOTER */
        .landing-footer {
            border-top: 1px solid var(--border);
            padding: 40px 28px;
            background: var(--card-bg);
            transition: background 0.25s ease;
        }

        .footer-content {
            max-width: 1480px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 20px;
            font-size: 13px;
            color: var(--text-muted);
        }

        /* RESPONSIVE */
        @media (max-width: 900px) {
            .hero > *,
            .hero-grid > *,
            .features-grid > *,
            .products-grid > * {
                min-width: 0;
            }

            .hero-grid {
                grid-template-columns: 1fr;
                gap: 40px;
            }

            .hero-title {
                font-size: 34px;
            }

            .nav-menu {
                display: none;
            }

            .stats-card {
                grid-template-columns: repeat(2, 1fr);
            }

            .stat-item:nth-child(2) {
                border-right: none;
            }

            .stat-item {
                border-bottom: 1px solid var(--border);
                padding-bottom: 16px;
            }
        }

        @media (max-width: 540px) {
            .landing-nav {
                padding: 14px 18px;
            }

            .stats-card {
                grid-template-columns: 1fr;
            }

            .stat-item {
                border-right: none;
            }

            .hero-title {
                font-size: 28px;
            }

            .cta-box {
                padding: 36px 20px;
            }
        }

        @media (max-width: 480px) {
            .landing-nav { padding: 12px 16px; }
            .nav-container { flex-wrap: wrap; gap: 10px; }
            .hero { padding: 32px 16px; grid-template-columns: 1fr; gap: 24px; }
            .hero-badge { max-width: 100%; white-space: normal; word-break: break-word; font-size: 12px; }
            .hero h1 { font-size: 28px; line-height: 1.2; word-break: break-word; }
            .hero p { font-size: 15px; max-width: 100%; word-break: break-word; }
            .hero-actions, .cta-btn-group { flex-wrap: wrap; width: 100%; }
            .hero-actions a, .cta-btn-group a { max-width: 100%; }
            .features-section, .catalog-section, .cta-banner, .landing-footer { padding-left: 16px; padding-right: 16px; }
            .features-grid, .products-grid { grid-template-columns: 1fr; }
            img { max-width: 100%; height: auto; }
        }

        @media (max-width: 400px) {
            .landing-nav {
                padding: 10px 12px;
            }

            .brand-text h2 {
                font-size: 15px;
            }

            .hero-buttons {
                flex-direction: column;
            }

            .hero-buttons .btn {
                width: 100%;
                justify-content: center;
            }

            .cta-box {
                padding: 24px 14px;
            }
        }
    </style>
</head>
<body>

    <!-- TOP NAVIGATION BAR WITH LOG IN OPTIONS ON TOP RIGHT -->
    <header class="landing-nav">
        <div class="nav-container">
            <a href="{{ route('home') }}" class="brand-logo">
                <x-inventra-logo size="md" :showTagline="true" />
            </a>

            <nav class="nav-menu">
                <a href="#supplements" class="nav-link">Supplements</a>
                <a href="#categories" class="nav-link">Categories</a>
                <a href="#features" class="nav-link">System Features</a>
                <a href="#about" class="nav-link">About</a>
            </nav>

            <!-- TOP RIGHT CORNER: LOG IN OPTIONS & THEME TOGGLE -->
            <div class="nav-actions">
                <button type="button" class="theme-btn" onclick="toggleAppTheme()" id="landingThemeBtn" title="Switch White / Dark Mode">
                    <i data-lucide="moon" id="landingThemeIcon" style="width: 16px; height: 16px;"></i>
                    <span id="landingThemeText">Dark Mode</span>
                </button>

                @auth
                    @if(auth()->user()->role === 'admin')
                        <a href="{{ route('dashboard') }}" class="login-btn">
                            <i data-lucide="layout-dashboard" style="width: 16px; height: 16px;"></i>
                            <span>Admin Workspace</span>
                        </a>
                    @else
                        <a href="{{ route('staff.dashboard') }}" class="login-btn">
                            <i data-lucide="layout-dashboard" style="width: 16px; height: 16px;"></i>
                            <span>Staff Workspace</span>
                        </a>
                    @endif
                @else
                    <!-- PRIMARY TOP RIGHT LOG IN BUTTON -->
                    <a href="{{ route('login') }}" class="login-btn" id="topNavLoginBtn" title="Proceed to Login Form">
                        <i data-lucide="log-in" style="width: 16px; height: 16px;"></i>
                        <span>Log In</span>
                    </a>

                    <a href="{{ route('register') }}" class="register-btn" id="topNavRegisterBtn" title="Create an Account">
                        <span>Sign Up</span>
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <!-- WELCOMING HERO SECTION -->
    <section class="hero-section">
        <div class="hero-grid">
            <div>
                <div class="welcome-badge">
                    <i data-lucide="sparkles" style="width: 15px; height: 15px;"></i>
                    <span>Welcome to INVENTRA — Smarter Inventory. Better Control.</span>
                </div>

                <h1 class="hero-title">
                    Powering Fitness Performance & <span>Smart Inventory</span>
                </h1>

                <p class="hero-subtitle">
                    Welcome! Our all-in-one supplement inventory management solution helps gym managers, staff, and fitness retailers track stocks, monitor expiration dates, manage suppliers, and oversee daily supplement operations effortlessly.
                </p>

                <div class="hero-cta-group">
                    <a href="{{ route('login') }}" class="login-btn" style="padding: 13px 26px; font-size: 15px;">
                        <span>Log In to Workspace</span>
                        <i data-lucide="arrow-right" style="width: 18px; height: 18px;"></i>
                    </a>

                    <a href="#supplements" class="register-btn" style="padding: 13px 22px; font-size: 15px;">
                        <i data-lucide="package-search" style="width: 18px; height: 18px;"></i>
                        <span>Browse Supplements</span>
                    </a>

                    <a href="{{ route('register') }}" class="nav-link" style="padding: 10px 14px; font-size: 14px; text-decoration: underline;">
                        Create an account →
                    </a>
                </div>

                <div style="display: flex; align-items: center; gap: 18px; font-size: 13px; color: var(--text-muted);">
                    <div style="display: flex; align-items: center; gap: 6px;">
                        <i data-lucide="shield-check" style="width: 18px; height: 18px; color: #16a34a;"></i>
                        <span>Role-Based Portals</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 6px;">
                        <i data-lucide="zap" style="width: 18px; height: 18px; color: #f59e0b;"></i>
                        <span>Real-Time Stock Tracking</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 6px;">
                        <i data-lucide="bell" style="width: 18px; height: 18px; color: #2563eb;"></i>
                        <span>Stock Alerts</span>
                    </div>
                </div>
            </div>

            <!-- HERO SUPPLEMENT SHOWCASE IMAGE -->
            <div>
                <div class="hero-card-preview">
                    <div class="hero-image-wrapper">
                        <img 
                            src="https://images.unsplash.com/photo-1579722820308-d74e571900a9?auto=format&fit=crop&w=900&q=80" 
                            alt="Gym Protein Supplements and Shakers"
                            loading="lazy"
                        >
                        <div class="hero-overlay-tag">
                            <i data-lucide="check-circle-2" style="width: 16px; height: 16px; color: #22c55e;"></i>
                            <span>Premium Supplements Cataloged in Real Time</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- STATS COUNTER -->
    <div class="stats-banner">
        <div class="stats-card">
            <div class="stat-item">
                <div class="stat-number">{{ $totalProducts > 0 ? $totalProducts : '25+' }}</div>
                <div class="stat-label">Total Supplements</div>
            </div>
            <div class="stat-item">
                <div class="stat-number">{{ $totalBrands > 0 ? $totalBrands : '8' }}</div>
                <div class="stat-label">Top Brands Tracked</div>
            </div>
            <div class="stat-item">
                <div class="stat-number">{{ $totalCategories > 0 ? $totalCategories : '6' }}</div>
                <div class="stat-label">Product Categories</div>
            </div>
            <div class="stat-item">
                <div class="stat-number">100%</div>
                <div class="stat-label">Stock Accuracy</div>
            </div>
        </div>
    </div>

    <!-- PICTURES OF SUPPLEMENTS SECTION -->
    <section class="section-container" id="supplements">
        <div class="section-header">
            <span class="section-pill">Catalog Highlights</span>
            <h2 class="section-title">Featured Gym Supplements</h2>
            <p class="section-desc">
                High-quality workout supplements available in our inventory database. Staff and administrators can manage stock quantities, prices, and customer sales.
            </p>
        </div>

        <div class="products-grid">

            <!-- SUPPLEMENT 1: WHEY PROTEIN -->
            <div class="supplement-card">
                <div class="supplement-thumb-box">
                    <img 
                        src="https://images.unsplash.com/photo-1579722820308-d74e571900a9?auto=format&fit=crop&w=600&q=80" 
                        alt="Whey Protein Powder"
                        loading="lazy"
                    >
                    <span class="category-chip">Protein</span>
                    <span class="stock-badge-corner stock-in">25 in stock</span>
                </div>
                <div class="supplement-details">
                    <div class="supplement-brand">Optimum Nutrition</div>
                    <h3 class="supplement-name">Gold Standard 100% Whey Protein</h3>
                    <p class="supplement-desc">Ultra-filtered whey protein isolate to support muscle growth, accelerated recovery, and post-workout repair.</p>
                    <div class="supplement-footer">
                        <div class="supplement-price">₱2,500.00</div>
                        <a href="{{ route('login') }}" class="supplement-action">
                            <span>Manage Stock</span>
                            <i data-lucide="arrow-right" style="width: 14px; height: 14px;"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- SUPPLEMENT 2: CREATINE MONOHYDRATE -->
            <div class="supplement-card">
                <div class="supplement-thumb-box">
                    <img 
                        src="https://images.unsplash.com/photo-1593095948071-474c5cc2989d?auto=format&fit=crop&w=600&q=80" 
                        alt="Creatine Monohydrate Powder"
                        loading="lazy"
                    >
                    <span class="category-chip">Strength</span>
                    <span class="stock-badge-corner stock-in">15 in stock</span>
                </div>
                <div class="supplement-details">
                    <div class="supplement-brand">MuscleTech</div>
                    <h3 class="supplement-name">Platinum 100% Micronized Creatine</h3>
                    <p class="supplement-desc">Pure micronized creatine powder that increases cellular ATP production, raw strength, and muscle power.</p>
                    <div class="supplement-footer">
                        <div class="supplement-price">₱1,200.00</div>
                        <a href="{{ route('login') }}" class="supplement-action">
                            <span>Manage Stock</span>
                            <i data-lucide="arrow-right" style="width: 14px; height: 14px;"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- SUPPLEMENT 3: BCAA POWDER -->
            <div class="supplement-card">
                <div class="supplement-thumb-box">
                    <img 
                        src="https://images.unsplash.com/photo-1517838277536-f5f99be501cd?auto=format&fit=crop&w=600&q=80" 
                        alt="BCAA Recovery Powder"
                        loading="lazy"
                    >
                    <span class="category-chip">Recovery</span>
                    <span class="stock-badge-corner stock-low">3 low stock</span>
                </div>
                <div class="supplement-details">
                    <div class="supplement-brand">Xtend Elite</div>
                    <h3 class="supplement-name">BCAA 7G Branched Chain Amino Acids</h3>
                    <p class="supplement-desc">Electrolytes and clinically researched 2:1:1 BCAA blend to prevent muscle breakdown during intense training.</p>
                    <div class="supplement-footer">
                        <div class="supplement-price">₱1,500.00</div>
                        <a href="{{ route('login') }}" class="supplement-action">
                            <span>Manage Stock</span>
                            <i data-lucide="arrow-right" style="width: 14px; height: 14px;"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- SUPPLEMENT 4: PRE-WORKOUT -->
            <div class="supplement-card">
                <div class="supplement-thumb-box">
                    <img 
                        src="https://images.unsplash.com/photo-1584820927498-cfe5211fd8bf?auto=format&fit=crop&w=600&q=80" 
                        alt="Pre-Workout Energy Powder"
                        loading="lazy"
                    >
                    <span class="category-chip">Pre-Workout</span>
                    <span class="stock-badge-corner stock-in">12 in stock</span>
                </div>
                <div class="supplement-details">
                    <div class="supplement-brand">Cellucor C4</div>
                    <h3 class="supplement-name">C4 Original Explosive Pre-Workout</h3>
                    <p class="supplement-desc">High-potency formula with Beta-Alanine, Creatine Nitrate, and Caffeine for extreme energy and focus.</p>
                    <div class="supplement-footer">
                        <div class="supplement-price">₱1,800.00</div>
                        <a href="{{ route('login') }}" class="supplement-action">
                            <span>Manage Stock</span>
                            <i data-lucide="arrow-right" style="width: 14px; height: 14px;"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- SUPPLEMENT 5: MASS GAINER -->
            <div class="supplement-card">
                <div class="supplement-thumb-box">
                    <img 
                        src="https://images.unsplash.com/photo-1546483875-ad9014c88eba?auto=format&fit=crop&w=600&q=80" 
                        alt="Mass Gainer Protein Powder"
                        loading="lazy"
                    >
                    <span class="category-chip">Mass Gainer</span>
                    <span class="stock-badge-corner stock-in">10 in stock</span>
                </div>
                <div class="supplement-details">
                    <div class="supplement-brand">Serious Mass</div>
                    <h3 class="supplement-name">Serious Mass High Calorie Weight Gainer</h3>
                    <p class="supplement-desc">1,250 calories per serving with 50g protein and complex carbs formulated for packing serious muscle mass.</p>
                    <div class="supplement-footer">
                        <div class="supplement-price">₱2,800.00</div>
                        <a href="{{ route('login') }}" class="supplement-action">
                            <span>Manage Stock</span>
                            <i data-lucide="arrow-right" style="width: 14px; height: 14px;"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- SUPPLEMENT 6: MULTIVITAMINS & WELLNESS -->
            <div class="supplement-card">
                <div class="supplement-thumb-box">
                    <img 
                        src="https://images.unsplash.com/photo-1584308666744-24d5c474f2ae?auto=format&fit=crop&w=600&q=80" 
                        alt="Vitamins and Essential Health Supplements"
                        loading="lazy"
                    >
                    <span class="category-chip">Wellness</span>
                    <span class="stock-badge-corner stock-in">20 in stock</span>
                </div>
                <div class="supplement-details">
                    <div class="supplement-brand">Animal Pak</div>
                    <h3 class="supplement-name">Comprehensive Athlete Multivitamin Complex</h3>
                    <p class="supplement-desc">Daily micronutrient vitamins, minerals, antioxidants, and digestive enzymes designed for hard-training lifters.</p>
                    <div class="supplement-footer">
                        <div class="supplement-price">₱950.00</div>
                        <a href="{{ route('login') }}" class="supplement-action">
                            <span>Manage Stock</span>
                            <i data-lucide="arrow-right" style="width: 14px; height: 14px;"></i>
                        </a>
                    </div>
                </div>
            </div>

        </div>
    </section>

    <!-- SUPPLEMENT CATEGORIES SECTION -->
    <section class="section-container" id="categories" style="background: rgba(37, 99, 235, 0.02); border-top: 1px solid var(--border); border-bottom: 1px solid var(--border);">
        <div class="section-header">
            <span class="section-pill">Categories</span>
            <h2 class="section-title">Explore By Supplement Type</h2>
            <p class="section-desc">
                Organized supplement categories to streamline gym stocking and inventory replenishment.
            </p>
        </div>

        <div class="categories-grid">
            <div class="category-tile">
                <div class="category-icon-box">
                    <i data-lucide="flame"></i>
                </div>
                <h3>Protein & Muscle Growth</h3>
                <p>Whey Isolate, Concentrate, Micellar Casein, and Plant Proteins for post-workout repair.</p>
            </div>

            <div class="category-tile">
                <div class="category-icon-box">
                    <i data-lucide="zap"></i>
                </div>
                <h3>Pre-Workout & Energy</h3>
                <p>Formulas enriched with Beta-Alanine, Citrulline Malate, and Caffeine for pump and endurance.</p>
            </div>

            <div class="category-tile">
                <div class="category-icon-box">
                    <i data-lucide="shield-plus"></i>
                </div>
                <h3>Strength & Creatine</h3>
                <p>Creapure and Micronized Creatine Monohydrate powders designed for maximal power output.</p>
            </div>

            <div class="category-tile">
                <div class="category-icon-box">
                    <i data-lucide="heart-pulse"></i>
                </div>
                <h3>Health & Recovery</h3>
                <p>Essential amino acids (BCAA/EAA), Omega-3 Fish Oils, and performance multivitamins.</p>
            </div>
        </div>
    </section>

    <!-- SYSTEM CORE FEATURES -->
    <section class="section-container" id="features">
        <div class="section-header">
            <span class="section-pill">System Features</span>
            <h2 class="section-title">Built For Gyms & Supplement Retailers</h2>
            <p class="section-desc">
                Everything you need to manage supplement stocks, inventory movements, suppliers, and staff operations in one unified system.
            </p>
        </div>

        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">
                    <i data-lucide="boxes" style="width: 24px; height: 24px;"></i>
                </div>
                <h3>Real-Time Stock Auditing</h3>
                <p>Track quantities, monitor low-stock thresholds, and verify expiration dates across all stored supplement products.</p>
            </div>

            <div class="feature-card">
                <div class="feature-icon">
                    <i data-lucide="clipboard-list" style="width: 24px; height: 24px;"></i>
                </div>
                <h3>Stock Ledger & Adjustments</h3>
                <p>Track incoming supplier shipments, monitor stock adjustments, and maintain a complete inventory audit trail.</p>
            </div>

            <div class="feature-card">
                <div class="feature-icon">
                    <i data-lucide="users" style="width: 24px; height: 24px;"></i>
                </div>
                <h3>Staff & Admin Portals</h3>
                <p>Clear role separation guaranteeing authorized access to administrative settings, inventory reports, and staff management.</p>
            </div>

            <div class="feature-card">
                <div class="feature-icon">
                    <i data-lucide="line-chart" style="width: 24px; height: 24px;"></i>
                </div>
                <h3>Valuation & Expiration Analytics</h3>
                <p>Comprehensive inventory reporting, asset valuation summaries, and shelf-life monitoring to prevent stock write-offs.</p>
            </div>
        </div>
    </section>

    <!-- WELCOMING CALL TO ACTION (CTA) -->
    <div class="cta-banner" id="about">
        <div class="cta-box">
            <h2>Ready to Access Your Supplement Workspace?</h2>
            <p>
                Welcome aboard! Sign in with your Staff or Administrator account to access the catalog, monitor stock levels, and manage inventory operations.
            </p>
            <div class="cta-btn-group">
                <a href="{{ route('login') }}" class="cta-login-btn">
                    <i data-lucide="log-in" style="width: 18px; height: 18px;"></i>
                    <span>Log In to System</span>
                </a>

                <a href="{{ route('register') }}" class="cta-reg-btn">
                    <i data-lucide="user-plus" style="width: 18px; height: 18px;"></i>
                    <span>Create New Account</span>
                </a>
            </div>
        </div>
    </div>

    <!-- FOOTER -->
    <footer class="landing-footer">
        <div class="footer-content">
            <div style="display: flex; align-items: center; gap: 10px;">
                <div class="brand-icon" style="width: 32px; height: 32px; border-radius: 8px;">
                    <i data-lucide="dumbbell" style="width: 16px; height: 16px;"></i>
                </div>
                <strong style="color: var(--text-dark);">INVENTRA: GYM SUPPLEMENT INVENTORY MANAGEMENT SYSTEM</strong>
            </div>

            <div style="display: flex; gap: 20px; align-items: center; flex-wrap: wrap;">
                <a href="{{ route('login', ['role' => 'staff']) }}" class="nav-link">Staff Login</a>
                <a href="{{ route('login', ['role' => 'admin']) }}" class="nav-link">Admin Login</a>
                <a href="{{ route('register') }}" class="nav-link">Register</a>
            </div>

            <div>
                &copy; {{ date('Y') }} INVENTRA: Gym Supplement Inventory Management System. All rights reserved.
            </div>
        </div>
    </footer>

    <!-- Lucide Icons & Theme Script -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <script>
        function applyAppTheme(theme) {
            const isDark = theme === 'dark';
            if (isDark) {
                document.documentElement.classList.add('dark');
                document.body.classList.add('dark-mode');
                document.documentElement.setAttribute('data-theme', 'dark');
                localStorage.setItem('gym_theme', 'dark');
            } else {
                document.documentElement.classList.remove('dark');
                document.body.classList.remove('dark-mode');
                document.documentElement.setAttribute('data-theme', 'light');
                localStorage.setItem('gym_theme', 'light');
            }

            const themeText = document.getElementById('landingThemeText');
            const themeIcon = document.getElementById('landingThemeIcon');
            if (themeText && themeIcon) {
                themeText.textContent = isDark ? 'White Mode' : 'Dark Mode';
                themeIcon.setAttribute('data-lucide', isDark ? 'sun' : 'moon');
            }

            if (window.lucide) {
                lucide.createIcons();
            }
        }

        function toggleAppTheme() {
            const current = localStorage.getItem('gym_theme') || 'light';
            applyAppTheme(current === 'dark' ? 'light' : 'dark');
        }

        document.addEventListener('DOMContentLoaded', function() {
            const current = localStorage.getItem('gym_theme') || 'light';
            applyAppTheme(current);
            if (window.lucide) {
                lucide.createIcons();
            }
        });
    </script>
</body>
</html>
