<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard') | INVENTRA</title>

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
            --background: #f1f5f9;
            --white: #ffffff;
            --card-bg: #ffffff;
            --text: #0f172a;
            --text-dark: #0f172a;
            --text-muted: #64748b;
            --border: #e2e8f0;
            --input-bg: #ffffff;
        }

        /* DARK MODE PALETTE */
        html.dark, body.dark-mode {
            --background: #090d16;
            --white: #131c2e;
            --card-bg: #131c2e;
            --text: #f8fafc;
            --text-dark: #f8fafc;
            --text-muted: #94a3b8;
            --border: #223049;
            --navy: #060911;
            --navy-light: #0d1525;
            --primary-light: rgba(37, 99, 235, 0.2);
            --input-bg: #1e293b;
            color-scheme: dark;
            background: #090d16 !important;
            color: #f8fafc !important;
        }

        body {
            background: var(--background);
            color: var(--text-dark);
            min-height: 100vh;
            display: flex;
            font-size: 16px;
            line-height: 1.5;
            transition: background 0.2s ease, color 0.2s ease;
        }

        /* TYPOGRAPHY STANDARDS */
        h1, .page-title h1 {
            font-size: 30px;
            font-weight: 700;
            letter-spacing: -0.5px;
            color: var(--text-dark);
        }

        h2, .section-heading h2, .section-title, .panel-header h2 {
            font-size: 22px;
            font-weight: 700;
            color: var(--text-dark);
        }

        h3, .stat-card h3, .card h3 {
            font-size: 15px;
            font-weight: 600;
            color: var(--text-muted);
        }

        table {
            font-size: 16px;
        }

        th {
            font-size: 14px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--text-muted);
        }

        td {
            font-size: 16px;
            color: var(--text-dark);
        }

        .badge, .status, .stock-badge, .category-badge, .dup-badge {
            font-size: 13px;
            font-weight: 700;
        }

        /* SIDEBAR */
        .app-sidebar {
            width: 250px;
            min-width: 250px;
            background: var(--navy);
            color: white;
            padding: 24px 18px;
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
            transition: background 0.2s ease;
        }

        .app-brand {
            font-size: 20px;
            font-weight: 700;
            letter-spacing: 0.5px;
            margin-bottom: 28px;
            padding: 0 8px;
        }

        .app-brand span {
            color: #3b82f6;
        }

        .app-sidebar.staff-sidebar {
            background: #0F172A !important;
            padding: 25px 18px;
            font-family: 'Segoe UI', Arial, sans-serif;
        }

        .app-sidebar.staff-sidebar * {
            font-family: 'Segoe UI', Arial, sans-serif;
        }

        .app-sidebar.staff-sidebar .app-brand {
            margin-bottom: 35px;
        }

        .app-sidebar.staff-sidebar .app-nav-link {
            padding: 13px 15px;
        }

        .app-nav-label {
            color: #94a3b8;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            padding: 0 8px;
            margin-bottom: 10px;
        }

        .app-nav {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .app-nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            color: #cbd5e1;
            text-decoration: none;
            padding: 12px 14px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .app-nav-link:hover {
            background: var(--navy-light);
            color: white;
        }

        .app-nav-link.active {
            background: linear-gradient(135deg, #2563eb, #3b82f6);
            color: white;
        }

        .app-nav-icon {
            width: 20px;
            height: 20px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .app-nav-icon svg,
        .app-nav-link svg {
            width: 18px;
            height: 18px;
            stroke-width: 2;
        }

        .app-sidebar-footer {
            margin-top: auto;
            padding: 18px 8px 0;
            border-top: 1px solid #334155;
            font-size: 11px;
            color: #94a3b8;
            line-height: 1.5;
        }

        /* MAIN */
        .app-main {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
            background: var(--background);
        }

        /* TOPBAR */
        .app-topbar {
            background: var(--card-bg);
            padding: 16px 28px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            border-bottom: 1px solid var(--border);
            transition: background 0.2s ease, border-color 0.2s ease;
        }

        .app-topbar-title {
            font-size: 13px;
            font-weight: 600;
            color: var(--text-muted);
        }

        .app-user-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .theme-toggle-btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 8px 14px;
            border-radius: 8px;
            border: 1px solid var(--border);
            background: var(--white);
            color: var(--text-dark);
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.2s ease;
        }

        .theme-toggle-btn:hover {
            border-color: var(--primary);
            color: var(--primary);
        }

        .app-user-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: var(--primary-light);
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 14px;
        }

        .app-user-name {
            font-size: 13px;
            font-weight: 600;
            color: var(--text-dark);
            margin: 0;
        }

        .app-user-role {
            font-size: 11px;
            color: var(--text-muted);
            text-transform: capitalize;
        }

        .app-logout-btn {
            background: #fee2e2;
            color: #dc2626;
            padding: 9px 15px;
            border: 1px solid #fecaca;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 12px;
            transition: 0.2s;
        }

        .app-logout-btn:hover {
            background: #dc2626;
            color: white;
        }

        /* CONTENT */
        .app-content {
            flex: 1;
            min-width: 0;
        }
        .app-content h1 { font-size: 28px; font-weight: 700; }
        .app-content h2 { font-size: 18px; font-weight: 700; }
        .app-content table td { font-size: 14px; }
        .app-content table th { font-size: 12px; font-weight: 700; }
        .app-content label { font-size: 14px; font-weight: 600; }
        .app-content input, .app-content select { font-size: 15px; }
        .app-content button, .app-content .btn { font-size: 14px; font-weight: 600; }

        /* UNIVERSAL DARK MODE CARD & ELEMENT STYLES */
        html.dark .card,
        body.dark-mode .card,
        html.dark .status-section,
        body.dark-mode .status-section {
            background: #131c2e !important;
            border-color: #223049 !important;
            color: #f8fafc !important;
        }

        html.dark .card h1, body.dark-mode .card h1,
        html.dark .card h2, body.dark-mode .card h2,
        html.dark .card h3, body.dark-mode .card h3,
        html.dark .card h4, body.dark-mode .card h4,
        html.dark .card .number, body.dark-mode .card .number,
        html.dark .card .stat-value, body.dark-mode .card .stat-value,
        html.dark .stat-card h2, body.dark-mode .stat-card h2,
        html.dark .stat-card .number, body.dark-mode .stat-card .number,
        html.dark .stat-card .stat-value, body.dark-mode .stat-card .stat-value,
        html.dark .status-label, body.dark-mode .status-label,
        html.dark .section-title, body.dark-mode .section-title,
        html.dark .stock-number, body.dark-mode .stock-number,
        html.dark .product-name, body.dark-mode .product-name {
            color: #f8fafc !important;
        }

        html.dark input,
        body.dark-mode input,
        html.dark select,
        body.dark-mode select,
        html.dark textarea,
        body.dark-mode textarea {
            background: #1e293b !important;
            color: #f8fafc !important;
            border-color: #475569 !important;
            color-scheme: dark;
        }

        html.dark select option,
        body.dark-mode select option {
            background: #0f172a;
            color: #f8fafc;
        }

        html.dark input::placeholder,
        body.dark-mode input::placeholder,
        html.dark textarea::placeholder,
        body.dark-mode textarea::placeholder {
            color: #94a3b8;
        }

        html.dark input:disabled,
        body.dark-mode input:disabled,
        html.dark select:disabled,
        body.dark-mode select:disabled,
        html.dark textarea:disabled,
        body.dark-mode textarea:disabled {
            opacity: 0.65;
            color: #94a3b8 !important;
        }

        html.dark input:focus,
        body.dark-mode input:focus,
        html.dark select:focus,
        body.dark-mode select:focus,
        html.dark textarea:focus,
        body.dark-mode textarea:focus {
            border-color: #3b82f6 !important;
        }

        html.dark table,
        body.dark-mode table {
            background: #131c2e !important;
            color: #f8fafc !important;
        }

        html.dark th,
        body.dark-mode th {
            background: #0b1120 !important;
            color: #94a3b8 !important;
            border-color: #223049 !important;
        }

        html.dark td,
        body.dark-mode td {
            color: #e2e8f0 !important;
            border-color: #223049 !important;
        }

        html.dark tr:hover td,
        body.dark-mode tr:hover td {
            background: #1b263d !important;
        }

        /* PAGINATION & SVG SIZING FIXES */
        nav[role="navigation"] svg,
        .custom-pagination-container svg,
        .inventory-pagination svg,
        .pagination svg {
            width: 14px !important;
            height: 14px !important;
            max-width: 14px !important;
            max-height: 14px !important;
            display: inline-block !important;
            vertical-align: middle !important;
            flex-shrink: 0 !important;
        }

        /* Prevent unstyled tailwind duplicate flex containers */
        nav[role="navigation"] > div:first-child:not(:only-child) {
            display: none !important;
        }

        html.dark nav[role="navigation"] a,
        body.dark-mode nav[role="navigation"] a,
        html.dark nav[role="navigation"] span,
        body.dark-mode nav[role="navigation"] span {
            border-color: #223049 !important;
            color: #f8fafc !important;
        }

        html.dark nav[role="navigation"] span[aria-current="page"],
        body.dark-mode nav[role="navigation"] span[aria-current="page"] {
            background: #2563eb !important;
            color: #ffffff !important;
            border-color: #2563eb !important;
        }

        /* NOTIFICATIONS BAR & DROPDOWN */
        .notification-bar-banner {
            background: linear-gradient(90deg, #eff6ff, #f8fafc);
            border-bottom: 1px solid #bfdbfe;
            color: #0f172a;
            padding: 10px 24px;
            font-size: 13px;
        }

        html.dark .notification-bar-banner, body.dark-mode .notification-bar-banner {
            background: linear-gradient(90deg, #0d1525, #080c14) !important;
            border-color: #1e293b !important;
            color: #ffffff !important;
        }

        .notification-bar-content {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
        }

        .notification-pulse-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background: rgba(239, 68, 68, 0.2);
            color: #ef4444;
        }

        .notif-pill {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 700;
            margin-right: 4px;
        }

        .notif-pill-danger {
            background: #fee2e2;
            color: #dc2626;
        }

        .notif-pill-warning {
            background: #fef3c7;
            color: #b45309;
        }

        .notif-desc-text {
            color: #475569;
            margin-left: 6px;
        }

        html.dark .notif-desc-text, body.dark-mode .notif-desc-text {
            color: #cbd5e1;
        }

        .notif-action-link {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: #2563eb;
            color: white;
            padding: 5px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            transition: 0.2s;
        }

        .notif-action-link:hover {
            background: #1d4ed8;
        }

        .notif-dismiss-btn {
            background: transparent;
            border: none;
            color: #64748b;
            cursor: pointer;
            padding: 4px;
            border-radius: 4px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: 0.2s;
        }

        .notif-dismiss-btn:hover {
            color: #0f172a;
            background: rgba(15, 23, 42, 0.08);
        }

        html.dark .notif-dismiss-btn, body.dark-mode .notif-dismiss-btn {
            color: #94a3b8;
        }

        html.dark .notif-dismiss-btn:hover, body.dark-mode .notif-dismiss-btn:hover {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.1);
        }

        /* NOTIFICATION BELL */
        .notification-bell-btn {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 38px;
            height: 38px;
            border-radius: 8px;
            border: 1px solid var(--border);
            background: var(--white);
            color: var(--text-dark);
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .notification-bell-btn:hover {
            border-color: var(--primary);
            color: var(--primary);
        }

        .notification-counter-badge {
            position: absolute;
            top: -4px;
            right: -4px;
            min-width: 18px;
            height: 18px;
            padding: 0 4px;
            border-radius: 10px;
            background: #dc2626;
            color: white;
            font-size: 10px;
            font-weight: 800;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid var(--card-bg);
        }

        /* NOTIFICATION DROPDOWN */
        .notification-dropdown-menu {
            display: none;
            position: absolute;
            top: 48px;
            right: 0;
            width: 340px;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.12);
            z-index: 1000;
            overflow: hidden;
        }

        .notification-dropdown-menu.show {
            display: block;
        }

        .notif-dropdown-header {
            padding: 12px 16px;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: rgba(37, 99, 235, 0.04);
        }

        .notif-dropdown-body {
            max-height: 300px;
            overflow-y: auto;
        }

        .notif-dropdown-item {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 12px 16px;
            border-bottom: 1px solid var(--border);
            text-decoration: none;
            color: var(--text-dark);
            transition: background 0.2s;
        }

        .notif-dropdown-item:last-child {
            border-bottom: none;
        }

        .notif-dropdown-item:hover {
            background: rgba(37, 99, 235, 0.05);
        }

        .notif-dropdown-item.danger .notif-item-icon {
            color: #dc2626;
            background: #fee2e2;
        }

        .notif-dropdown-item.warning .notif-item-icon {
            color: #b45309;
            background: #fef3c7;
        }

        .notif-item-icon {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .notif-item-title {
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 2px;
        }

        .notif-item-text {
            font-size: 11px;
            color: var(--text-muted);
            line-height: 1.4;
        }

        /* RESPONSIVE */
        html, body {
            width: 100%;
            max-width: 100%;
            overflow-x: hidden;
        }

        .app-main {
            flex: 1;
            min-width: 0;
            width: 100%;
            max-width: 100%;
            display: flex;
            flex-direction: column;
            background: var(--background);
            overflow-x: hidden;
        }

        .app-content {
            flex: 1;
            min-width: 0;
            width: 100%;
            max-width: 100%;
        }

        @media (max-width: 480px) {
            .app-topbar {
                padding: 12px 16px;
                flex-wrap: wrap;
                gap: 10px;
            }
            .app-content .container {
                padding: 16px !important;
            }
            .app-content h1 {
                font-size: 22px !important;
            }
            .app-content table {
                display: block;
                width: 100%;
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
            .app-content input,
            .app-content select,
            .app-content button,
            .app-content .btn {
                min-height: 42px;
                font-size: 15px;
            }
        }

        @media (max-width: 900px) {
            body {
                flex-direction: column;
            }

            .app-sidebar {
                width: 100%;
                min-width: 0;
                padding: 14px 16px;
            }

            .app-brand {
                margin-bottom: 12px;
            }

            .app-sidebar.staff-sidebar {
            background: #0F172A !important;
            padding: 25px 18px;
            font-family: 'Segoe UI', Arial, sans-serif;
        }

        .app-sidebar.staff-sidebar * {
            font-family: 'Segoe UI', Arial, sans-serif;
        }

        .app-sidebar.staff-sidebar .app-brand {
            margin-bottom: 35px;
        }

        .app-sidebar.staff-sidebar .app-nav-link {
            padding: 13px 15px;
        }

        .app-nav-label {
                display: none;
            }

            .app-nav {
                flex-direction: row;
                overflow-x: auto;
                padding-bottom: 6px;
                gap: 8px;
                -webkit-overflow-scrolling: touch;
            }

            .app-nav-link {
                flex-shrink: 0;
                padding: 10px 14px;
                min-height: 44px;
                font-size: 16px;
            }

            .app-sidebar-footer {
                display: none;
            }

            .app-topbar {
                padding: 14px 18px;
            }

            h1, .page-title h1 {
                font-size: 26px;
            }

            h2, .section-heading h2, .section-title, .panel-header h2 {
                font-size: 20px;
            }
        }

        @media (max-width: 680px) {
            .container {
                padding-left: 16px !important;
                padding-right: 16px !important;
                margin-top: 18px !important;
                margin-bottom: 24px !important;
            }

            .card {
                padding: 20px 16px !important;
            }

            .notification-bar-banner {
                padding: 10px 16px;
            }

            .notification-bar-content {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }

            .notification-bar-content > div:last-child {
                width: 100%;
                justify-content: space-between;
            }
        }

        @media (max-width: 480px) {
            .app-topbar {
                flex-direction: column;
                align-items: stretch;
                gap: 12px;
                padding: 12px 14px;
            }

            .app-user-info {
                width: 100%;
                justify-content: space-between;
                flex-wrap: wrap;
                gap: 8px;
            }

            .notification-dropdown-menu {
                width: calc(100vw - 28px) !important;
                max-width: 330px !important;
                right: -8px !important;
                left: auto !important;
            }

            .container {
                padding-left: 12px !important;
                padding-right: 12px !important;
                margin-top: 14px !important;
                margin-bottom: 20px !important;
            }

            .card {
                padding: 16px 12px !important;
                border-radius: 10px !important;
            }

            .theme-toggle-btn {
                padding: 8px 10px;
                font-size: 12px;
                min-height: 40px;
            }

            .app-logout-btn {
                padding: 8px 12px;
                font-size: 12px;
                min-height: 40px;
            }

            /* Responsive fluid form grids */
            [style*="grid-template-columns: 1fr 1fr"],
            [style*="grid-template-columns: 2fr 1fr 1fr"],
            [style*="grid-template-columns: repeat(auto-fit, minmax(250px, 1fr))"],
            [style*="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr))"],
            [style*="grid-template-columns: repeat(auto-fit, minmax(210px, 1fr))"] {
                grid-template-columns: 1fr !important;
                gap: 14px !important;
            }

            /* Responsive tables within content */
            div[style*="overflow-x: auto"] {
                -webkit-overflow-scrolling: touch;
                margin-left: -4px;
                margin-right: -4px;
            }
        }

        @media (max-width: 360px) {
            .app-sidebar {
                padding: 10px 10px;
            }

            .app-topbar {
                padding: 10px 10px;
            }

            .app-user-name {
                max-width: 80px;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }

            .container {
                padding-left: 8px !important;
                padding-right: 8px !important;
            }

            .card {
                padding: 14px 10px !important;
            }

            .notification-dropdown-menu {
                width: calc(100vw - 16px) !important;
                max-width: 300px !important;
                right: -4px !important;
            }
        }
    </style>
    <link rel="stylesheet" href="{{ asset('css/inventra-theme.css') }}">
</head>
<body>

    <aside class="app-sidebar {{ auth()->check() && auth()->user()->role !== 'admin' ? 'staff-sidebar' : '' }}">
        <div class="app-brand">
            <x-inventra-logo size="sm" :showTagline="true" />
        </div>

        @if(auth()->check())
            <div class="inv-sidebar-profile">
                <div class="inv-sidebar-avatar">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </div>
                <span class="inv-sidebar-welcome">Welcome Back,</span>
                <span class="inv-sidebar-username">{{ auth()->user()->name }}</span>
                <span class="inv-sidebar-role">{{ auth()->user()->roleLabel() }}</span>
            </div>
        @endif

        @if(auth()->check() && auth()->user()->role === 'admin')
            <div class="app-nav-label">Admin Menu</div>
            <nav class="app-nav">
                <a href="{{ route('dashboard') }}" class="app-nav-link {{ request()->routeIs('dashboard') || request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                    <i data-lucide="layout-dashboard" class="app-nav-icon"></i> <span>Dashboard</span>
                </a>
                <a href="{{ route('products.index') }}" class="app-nav-link {{ request()->routeIs('products.*') ? 'active' : '' }}">
                    <i data-lucide="package" class="app-nav-icon"></i> <span>Products</span>
                </a>
                <a href="{{ route('categories.index') }}" class="app-nav-link {{ request()->routeIs('categories.*') ? 'active' : '' }}">
                    <i data-lucide="tags" class="app-nav-icon"></i> <span>Categories</span>
                </a>
                <a href="{{ route('suppliers.index') }}" class="app-nav-link {{ request()->routeIs('suppliers.*') ? 'active' : '' }}">
                    <i data-lucide="truck" class="app-nav-icon"></i> <span>Suppliers</span>
                </a>
                <a href="{{ route('inventory.index') }}" class="app-nav-link {{ request()->routeIs('inventory.index') ? 'active' : '' }}">
                    <i data-lucide="boxes" class="app-nav-icon"></i> <span>Inventory</span>
                </a>
                <a href="{{ route('admin.deliveries.index') }}" class="app-nav-link {{ request()->routeIs('admin.deliveries.*') ? 'active' : '' }}">
                    <i data-lucide="package-check" class="app-nav-icon"></i> <span>Deliveries</span>
                </a>
                <a href="{{ route('admin.replenishment-requests.index') }}" class="app-nav-link {{ request()->routeIs('admin.replenishment-requests.*') ? 'active' : '' }}">
                    <i data-lucide="clipboard-check" class="app-nav-icon"></i> <span>Replenishment</span>
                </a>
                <a href="{{ route('reports.index') }}" class="app-nav-link {{ request()->routeIs('reports.index') ? 'active' : '' }}">
                    <i data-lucide="bar-chart-3" class="app-nav-icon"></i> <span>Reports</span>
                </a>
                <a href="{{ route('admin.staff.index') }}" class="app-nav-link {{ request()->routeIs('admin.staff.*') ? 'active' : '' }}">
                    <i data-lucide="users" class="app-nav-icon"></i> <span>User Accounts</span>
                </a>
                <a href="{{ route('settings.index') }}" class="app-nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}">
                    <i data-lucide="settings" class="app-nav-icon"></i> <span>Settings</span>
                </a>
            </nav>
        @elseif(auth()->check() && auth()->user()->role === 'procurement')
            <div class="app-nav-label">Procurement Menu</div>
            <nav class="app-nav">
                <a href="{{ route('procurement.dashboard') }}" class="app-nav-link {{ request()->routeIs('procurement.dashboard') ? 'active' : '' }}">
                    <i data-lucide="layout-dashboard" class="app-nav-icon"></i> <span>Dashboard</span>
                </a>
                <a href="{{ route('procurement.products.index') }}" class="app-nav-link {{ request()->routeIs('procurement.products.*') ? 'active' : '' }}">
                    <i data-lucide="package" class="app-nav-icon"></i> <span>Products</span>
                </a>
                <a href="{{ route('procurement.suppliers.index') }}" class="app-nav-link {{ request()->routeIs('procurement.suppliers.*') ? 'active' : '' }}">
                    <i data-lucide="truck" class="app-nav-icon"></i> <span>Suppliers</span>
                </a>
                <a href="{{ route('procurement.replenishment-requests.index') }}" class="app-nav-link {{ request()->routeIs('procurement.replenishment-requests.*') ? 'active' : '' }}">
                    <i data-lucide="clipboard-check" class="app-nav-icon"></i> <span>Approved Requests</span>
                </a>
                <a href="{{ route('procurement.deliveries.index') }}" class="app-nav-link {{ request()->routeIs('procurement.deliveries.*') ? 'active' : '' }}">
                    <i data-lucide="package-check" class="app-nav-icon"></i> <span>Deliveries</span>
                </a>
                <a href="{{ route('procurement.reports.index') }}" class="app-nav-link {{ request()->routeIs('procurement.reports.*') ? 'active' : '' }}">
                    <i data-lucide="bar-chart-3" class="app-nav-icon"></i> <span>Reports</span>
                </a>
                <a href="{{ route('procurement.account.index') }}" class="app-nav-link {{ request()->routeIs('procurement.account.*') || request()->routeIs('procurement.settings.*') ? 'active' : '' }}">
                    <i data-lucide="user-cog" class="app-nav-icon"></i> <span>Own Account</span>
                </a>
            </nav>
        @else
            <div class="app-nav-label">Staff Workspace</div>
            <nav class="app-nav">
                <a href="{{ route('staff.dashboard') }}" class="app-nav-link {{ request()->routeIs('staff.dashboard') ? 'active' : '' }}">
                    <i data-lucide="layout-dashboard" class="app-nav-icon"></i> <span>Dashboard</span>
                </a>
                <a href="{{ route('staff.products.index') }}" class="app-nav-link {{ request()->routeIs('staff.products.*') ? 'active' : '' }}">
                    <i data-lucide="package" class="app-nav-icon"></i> <span>Products</span>
                </a>
                <a href="{{ route('staff.inventory.index') }}" class="app-nav-link {{ request()->routeIs('staff.inventory.*') ? 'active' : '' }}">
                    <i data-lucide="boxes" class="app-nav-icon"></i> <span>Inventory</span>
                </a>
                <a href="{{ route('staff.deliveries.index') }}" class="app-nav-link {{ request()->routeIs('staff.deliveries.*') ? 'active' : '' }}">
                    <i data-lucide="package-check" class="app-nav-icon"></i> <span>Deliveries</span>
                </a>
                <a href="{{ route('staff.replenishment-requests.index') }}" class="app-nav-link {{ request()->routeIs('staff.replenishment-requests.*') ? 'active' : '' }}">
                    <i data-lucide="clipboard-list" class="app-nav-icon"></i> <span>Replenishment</span>
                </a>
                <a href="{{ route('staff.suppliers.index') }}" class="app-nav-link {{ request()->routeIs('staff.suppliers.*') ? 'active' : '' }}">
                    <i data-lucide="truck" class="app-nav-icon"></i> <span>Suppliers</span>
                </a>
                <a href="{{ route('staff.settings.index') }}" class="app-nav-link {{ request()->routeIs('staff.settings.*') || request()->routeIs('staff.account.*') ? 'active' : '' }}">
                    <i data-lucide="settings" class="app-nav-icon"></i> <span>Settings</span>
                </a>
            </nav>
        @endif

        @if(auth()->check())
            <form action="{{ route('logout') }}" method="POST" class="inv-sidebar-logout-form">
                @csrf
                <button type="submit" class="inv-sidebar-logout-btn">
                    <i data-lucide="log-out" style="width: 17px; height: 17px;"></i>
                    <span>Log Out</span>
                </button>
            </form>
        @endif

        <div class="app-sidebar-footer" style="margin-top: 12px; border-top: none; padding-top: 8px;">
            INVENTRA<br>
            Management System
        </div>
    </aside>

    <div class="app-main">
        <header class="app-topbar">
            <div>
                <span class="app-topbar-title">
                    @if(auth()->check() && auth()->user()->role === 'admin')
                        Administrator Workspace
                    @elseif(auth()->check() && auth()->user()->role === 'procurement')
                        Procurement Officer Workspace
                    @else
                        Staff Workspace
                    @endif
                </span>
            </div>

            <div class="app-user-info">
                <!-- NOTIFICATIONS BELL & DROPDOWN -->
                <div class="notification-wrapper" style="position: relative;">
                    <button type="button" class="notification-bell-btn" onclick="toggleNotificationDropdown()" id="notifBellBtn" title="View Notifications">
                        <i data-lucide="bell" style="width: 18px; height: 18px;"></i>
                        @if(isset($globalAlerts) && $globalAlerts['total'] > 0)
                            <span class="notification-counter-badge">{{ $globalAlerts['total'] }}</span>
                        @endif
                    </button>

                    <div class="notification-dropdown-menu" id="notifDropdownMenu">
                        <div class="notif-dropdown-header">
                            <div>
                                <h4 style="margin: 0; font-size: 13px; font-weight: 700; color: var(--text-dark);">Inventory Notifications</h4>
                                <span style="font-size: 11px; color: var(--text-muted);">{{ isset($globalAlerts) ? $globalAlerts['total'] : 0 }} Active Alerts</span>
                            </div>
                            @if(auth()->check() && auth()->user()->role === 'admin')
                                <a href="{{ route('inventory.index') }}" style="font-size: 11px; color: #2563eb; font-weight: 600; text-decoration: none;">View All</a>
                            @elseif(auth()->check() && auth()->user()->role === 'procurement')
                                <a href="{{ route('procurement.reports.index') }}" style="font-size: 11px; color: #2563eb; font-weight: 600; text-decoration: none;">View All</a>
                            @else
                                <a href="{{ route('staff.inventory.index') }}" style="font-size: 11px; color: #2563eb; font-weight: 600; text-decoration: none;">View All</a>
                            @endif
                        </div>

                        <div class="notif-dropdown-body">
                            @if(isset($globalAlerts) && count($globalAlerts['items']) > 0)
                                @foreach($globalAlerts['items'] as $item)
                                    <a href="{{ $item['link'] }}" class="notif-dropdown-item {{ $item['level'] }}">
                                        <div class="notif-item-icon">
                                            @if($item['level'] === 'danger')
                                                <i data-lucide="alert-circle" style="width: 16px; height: 16px;"></i>
                                            @else
                                                <i data-lucide="alert-triangle" style="width: 16px; height: 16px;"></i>
                                            @endif
                                        </div>
                                        <div style="flex: 1;">
                                            <div class="notif-item-title">{{ $item['title'] }}</div>
                                            <div class="notif-item-text">{{ $item['text'] }}</div>
                                        </div>
                                    </a>
                                @endforeach
                            @else
                                <div style="padding: 24px 16px; text-align: center; color: var(--text-muted); font-size: 13px;">
                                    <i data-lucide="check-circle" style="width: 28px; height: 28px; color: #16a34a; margin: 0 auto 8px; display: block;"></i>
                                    All supplements are at optimal stock levels.
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- THEME TOGGLE BUTTON -->
                <button type="button" class="theme-toggle-btn" onclick="toggleAppTheme()" id="topbarThemeBtn" title="Switch between White and Dark Mode">
                    <i data-lucide="moon" id="topbarThemeIcon" style="width: 16px; height: 16px;"></i>
                    <span id="topbarThemeText">Dark Mode</span>
                </button>

                @if(auth()->check())
                    <div class="app-user-avatar">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    </div>
                    <div>
                        <p class="app-user-name">{{ auth()->user()->name }}</p>
                        <span class="app-user-role">{{ auth()->user()->roleLabel() }}</span>
                    </div>

                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="app-logout-btn">
                            Logout
                        </button>
                    </form>
                @endif
            </div>
        </header>

        <!-- TOP NOTIFICATIONS BAR -->
        @if(isset($globalAlerts) && $globalAlerts['total'] > 0)
            <div id="systemNotificationBar" class="notification-bar-banner">
                <div class="notification-bar-content">
                    <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                        <span class="notification-pulse-icon">
                            <i data-lucide="bell" style="width: 15px; height: 15px;"></i>
                        </span>
                        <div>
                            <strong>Inventory Alerts:</strong>
                            @if($globalAlerts['outOfStock'] > 0)
                                <span class="notif-pill notif-pill-danger">{{ $globalAlerts['outOfStock'] }} Out of Stock</span>
                            @endif
                            @if($globalAlerts['lowStock'] > 0)
                                <span class="notif-pill notif-pill-warning">{{ $globalAlerts['lowStock'] }} Low Stock</span>
                            @endif
                            @if($globalAlerts['expired'] > 0)
                                <span class="notif-pill notif-pill-danger">{{ $globalAlerts['expired'] }} Expired</span>
                            @endif
                            <span class="notif-desc-text">Supplements require attention in stock management.</span>
                        </div>
                    </div>

                    <div style="display: flex; align-items: center; gap: 10px;">
                        <a href="{{ auth()->check() && auth()->user()->role === 'staff' ? route('staff.inventory.index') : (auth()->check() && auth()->user()->role === 'procurement' ? route('procurement.reports.index') : route('inventory.index')) }}" class="notif-action-link">
                            <span>{{ auth()->check() && auth()->user()->role === 'procurement' ? 'View Replenishment' : 'Audit Inventory' }}</span>
                            <i data-lucide="arrow-right" style="width: 13px; height: 13px;"></i>
                        </a>
                        <button type="button" onclick="dismissNotificationBar()" class="notif-dismiss-btn" title="Dismiss notification bar">
                            <i data-lucide="x" style="width: 15px; height: 15px;"></i>
                        </button>
                    </div>
                </div>
            </div>
        @endif

        <main class="app-content">
            @yield('content')
        </main>
    </div>

    <!-- Lucide Icons -->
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

            const themeText = document.getElementById('topbarThemeText');
            const themeIcon = document.getElementById('topbarThemeIcon');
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

        function setAppTheme(theme) {
            applyAppTheme(theme);
        }

        function toggleNotificationDropdown() {
            const menu = document.getElementById('notifDropdownMenu');
            if (menu) {
                menu.classList.toggle('show');
            }
        }

        function dismissNotificationBar() {
            const bar = document.getElementById('systemNotificationBar');
            if (bar) {
                bar.style.display = 'none';
                sessionStorage.setItem('dismissed_notif_bar', 'true');
            }
        }

        document.addEventListener('click', function(e) {
            const wrapper = document.querySelector('.notification-wrapper');
            const menu = document.getElementById('notifDropdownMenu');
            if (wrapper && menu && !wrapper.contains(e.target)) {
                menu.classList.remove('show');
            }
        });

        document.addEventListener('DOMContentLoaded', function() {
            if (sessionStorage.getItem('dismissed_notif_bar') === 'true') {
                const bar = document.getElementById('systemNotificationBar');
                if (bar) bar.style.display = 'none';
            }
            const current = localStorage.getItem('gym_theme') || 'light';
            applyAppTheme(current);
            if (window.lucide) {
                lucide.createIcons();
            }
        });
    </script>
</body>
</html>
