
@extends('layouts.app')

@section('title', 'Staff Dashboard')

@section('content')
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;

        }

        body {
            background: #F1F5F9;
            color: #1E293B;
            font-size: 16px;
            line-height: 1.5;
            transition: background 0.2s ease, color 0.2s ease;
        }

        html.dark, body.dark-mode {
            background: #090d16 !important;
            color: #f8fafc !important;
        }

        html.dark .topbar, body.dark-mode .topbar {
            background: #131c2e !important;
            border-color: #223049 !important;
            color: #f8fafc !important;
        }

        html.dark .topbar h1, body.dark-mode .topbar h1,
        html.dark .user-name, body.dark-mode .user-name {
            color: #f8fafc !important;
        }

        html.dark .card, body.dark-mode .card,
        html.dark .status-section, body.dark-mode .status-section {
            background: #131c2e !important;
            border-color: #223049 !important;
            color: #f8fafc !important;
        }

        /* FIX: card headings and numbers visible in dark mode */
        html.dark .card h3, body.dark-mode .card h3,
        html.dark .status-label, body.dark-mode .status-label,
        html.dark .section-title, body.dark-mode .section-title,
        html.dark .welcome h2, body.dark-mode .welcome h2,
        html.dark .topbar h1, body.dark-mode .topbar h1 {
            color: #f8fafc !important;
        }

        /* FIX: card body text and muted text */
        html.dark .card p, body.dark-mode .card p,
        html.dark .welcome p, body.dark-mode .welcome p,
        html.dark .user-role, body.dark-mode .user-role {
            color: #94a3b8 !important;
        }

        /* FIX: card-action links stay blue */
        html.dark .card-action, body.dark-mode .card-action {
            color: #60a5fa !important;
        }

        /* FIX: card icon background in dark mode */
        html.dark .card-icon, body.dark-mode .card-icon {
            background: rgba(37, 99, 235, 0.25) !important;
            color: #60a5fa !important;
        }

        /* FIX: card itself has hardcoded color: #1E293B — override */
        html.dark .card, body.dark-mode .card {
            color: #f8fafc !important;
        }

        /* FIX: theme toggle button hardcoded inline white bg */
        html.dark #staffThemeBtn, body.dark-mode #staffThemeBtn {
            background: #1e293b !important;
            color: #f8fafc !important;
            border-color: #334155 !important;
        }

        /* FIX: status row separator */
        html.dark .status-row, body.dark-mode .status-row {
            border-color: #223049 !important;
        }

        html.dark .notice, body.dark-mode .notice {
            background: #172554 !important;
            border-color: #1e40af !important;
            color: #bfdbfe !important;
        }

        html.dark .status-section [style*="color: #64748b"],
        body.dark-mode .status-section [style*="color: #64748b"] {
            color: #94a3b8 !important;
        }

        /* STAFF DASHBOARD NOTIFICATION BAR (White Mode + Dark Mode) */
        .staff-notif-bar {
            background: linear-gradient(90deg, #eff6ff, #f8fafc);
            border: 1px solid #bfdbfe;
            color: #0f172a;
        }

        .staff-notif-title {
            color: #0f172a;
            font-size: 13px;
        }

        .staff-notif-text {
            color: #475569;
            font-size: 12px;
        }

        .staff-notif-close {
            background: transparent;
            border: none;
            color: #64748b;
            cursor: pointer;
            padding: 4px;
            border-radius: 4px;
            display: inline-flex;
            align-items: center;
        }

        .staff-notif-close:hover {
            color: #0f172a;
            background: rgba(15, 23, 42, 0.08);
        }

        html.dark .staff-notif-bar, body.dark-mode .staff-notif-bar {
            background: linear-gradient(90deg, #0f172a, #1e293b) !important;
            border-color: #334155 !important;
            color: #f8fafc !important;
        }

        html.dark .staff-notif-title, body.dark-mode .staff-notif-title {
            color: #f8fafc !important;
        }

        html.dark .staff-notif-text, body.dark-mode .staff-notif-text {
            color: #94a3b8 !important;
        }

        html.dark .staff-notif-close, body.dark-mode .staff-notif-close {
            color: #94a3b8 !important;
        }

        html.dark .staff-notif-close:hover, body.dark-mode .staff-notif-close:hover {
            color: #ffffff !important;
            background: rgba(255, 255, 255, 0.1);
        }

        .layout {
            display: flex;
            min-height: 100vh;
        }

        /* SIDEBAR */
        .sidebar {
            width: 250px;
            flex-shrink: 0;
            background: #0F172A;
            color: white;
            padding: 25px 18px;
            display: flex;
            flex-direction: column;
        }

        .brand {
            font-size: 20px;
            font-weight: bold;
            margin-bottom: 35px;
            letter-spacing: 0.5px;
        }

        .brand span {
            color: #3B82F6;
        }

        .sidebar-label {
            font-size: 11px;
            color: #94A3B8;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 12px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 13px 15px;
            margin-bottom: 8px;
            border-radius: 8px;
            color: #CBD5E1;
            text-decoration: none;
            font-size: 16px;
            transition: 0.2s;
        }

        .nav-link:hover {
            background: #1E293B;
            color: white;
        }

        .nav-link.active {
            background: linear-gradient(135deg, #2563EB, #3B82F6);
            color: white;
        }

        .nav-icon {
            width: 22px;
            text-align: center;
            font-size: 17px;
        }

        .sidebar-footer {
            margin-top: auto;
            padding-top: 25px;
            font-size: 12px;
            color: #94A3B8;
            line-height: 1.7;
        }

        /* MAIN */
        .main {
            flex: 1;
            min-width: 0;
        }

        /* TOPBAR */
        .topbar {
            background: white;
            padding: 20px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            border-bottom: 1px solid #E2E8F0;
        }

        .topbar h1 {
            font-size: 30px;
            font-weight: 700;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #DBEAFE;
            color: #2563EB;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }

        .user-name {
            font-size: 14px;
            font-weight: bold;
        }

        .user-role {
            font-size: 12px;
            color: #64748B;
            margin-top: 3px;
        }

        .logout-btn {
            border: none;
            background: #FEE2E2;
            color: #DC2626;
            padding: 10px 14px;
            border-radius: 7px;
            cursor: pointer;
            font-weight: bold;
        }

        .logout-btn:hover {
            background: #FECACA;
        }

        /* CONTENT */
        .content {
            padding: 30px;
        }

        .welcome {
            margin-bottom: 25px;
        }

        .welcome h2 {
            font-size: 22px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .welcome p {
            color: #64748B;
            font-size: 14px;
            line-height: 1.6;
        }

        .notice {
            background: #EFF6FF;
            border: 1px solid #BFDBFE;
            border-radius: 10px;
            padding: 16px 20px;
            margin-bottom: 28px;
            color: #1D4ED8;
            font-size: 14px;
            line-height: 1.6;
        }

        .section-title {
            font-size: 22px;
            font-weight: 700;
            margin-bottom: 18px;
        }

        /* WORKSPACE CARDS */
        .cards {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .card {
            display: block;
            background: white;
            padding: 24px;
            border-radius: 12px;
            border: 1px solid #E2E8F0;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.03);
            text-decoration: none;
            color: #1E293B;
            transition: 0.2s ease;
        }

        .card:hover {
            transform: translateY(-4px);
            border-color: #93C5FD;
            box-shadow: 0 8px 20px rgba(37, 99, 235, 0.08);
        }

        .card-icon {
            width: 48px;
            height: 48px;
            border-radius: 10px;
            background: #DBEAFE;
            color: #2563EB;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            margin-bottom: 18px;
        }

        .card h3 {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .card p {
            font-size: 14px;
            color: #64748B;
            line-height: 1.6;
            margin-bottom: 18px;
        }

        .card-action {
            font-size: 14px;
            font-weight: bold;
            color: #2563EB;
        }

        /* ACCOUNT STATUS */
        .status-section {
            background: white;
            border: 1px solid #E2E8F0;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.03);
        }

        .status-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            padding: 16px 0;
            border-bottom: 1px solid #F1F5F9;
        }

        .status-row:last-child {
            border-bottom: none;
        }

        .status-label {
            font-size: 15px;
            font-weight: bold;
        }

        .status-badge {
            background: #DCFCE7;
            color: #15803D;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: bold;
        }

        /* RESPONSIVE */
        html, body {
            width: 100%;
            max-width: 100%;
            overflow-x: hidden;
        }

        .layout {
            display: flex;
            min-height: 100vh;
            width: 100%;
            max-width: 100%;
            overflow-x: hidden;
        }

        .main {
            flex: 1;
            min-width: 0;
            width: 100%;
            max-width: 100%;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
        }

        @media (max-width: 1100px) {
            .cards {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 768px) {
            .layout {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
                min-width: 0;
                padding: 14px 16px;
                display: flex;
                flex-direction: row;
                flex-wrap: wrap;
                gap: 8px;
                align-items: center;
            }

            .sidebar .brand {
                width: 100%;
                margin-bottom: 10px;
                padding-bottom: 8px;
                border-bottom: 1px solid #1e293b;
            }

            .sidebar-label {
                display: none;
            }

            .sidebar .nav-link {
                flex-shrink: 0;
                padding: 9px 14px;
                font-size: 15px;
                min-height: 42px;
            }

            .sidebar-footer {
                display: none;
            }

            .topbar {
                padding: 16px 18px;
                flex-wrap: wrap;
                gap: 12px;
            }

            .content {
                padding: 20px 16px;
            }

            .welcome h2 {
                font-size: 20px;
            }

            .section-title {
                font-size: 20px;
            }

            .topbar h1 {
                font-size: 26px;
            }
        }

        @media (max-width: 580px) {
            .cards {
                grid-template-columns: 1fr;
            }

            .topbar {
                padding: 12px 14px;
                flex-direction: column;
                align-items: stretch;
                gap: 12px;
            }

            .topbar h1 {
                font-size: 24px;
            }

            .user-info {
                width: 100%;
                justify-content: space-between;
                flex-wrap: wrap;
                gap: 8px;
            }

            .content {
                padding: 14px 10px;
            }

            .card {
                padding: 18px 14px;
            }

            .status-section {
                padding: 18px 14px;
            }

            .status-row {
                align-items: flex-start;
                flex-direction: column;
                gap: 8px;
            }
        }

        @media (max-width: 360px) {
            .sidebar {
                padding: 10px 8px;
            }

            .topbar {
                padding: 10px 8px;
            }

            .content {
                padding: 10px 6px;
            }

            .card {
                padding: 14px 10px;
            }
        }
    </style>

        <!-- DASHBOARD CONTENT -->
        <section class="content">

            <div class="welcome">
                <h2>Welcome, {{ auth()->user()->name }}!</h2>

                <p>
                    Welcome to your staff workspace. Manage your daily supplement inventory operations here.
                </p>
            </div>

            @if(session('success'))
                <div style="background: #ecfdf5; border: 1px solid #a7f3d0; color: #047857; border-radius: 10px; padding: 14px 18px; margin-bottom: 20px; font-size: 14px; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                    <i data-lucide="check-circle" style="width: 16px; height: 16px; flex-shrink: 0;"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if(session('error') || (isset($errors) && $errors->any()))
                <div style="background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; border-radius: 10px; padding: 14px 18px; margin-bottom: 20px; font-size: 14px; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                    <i data-lucide="alert-circle" style="width: 16px; height: 16px; flex-shrink: 0;"></i>
                    <span>{{ session('error') ?? $errors->first() }}</span>
                </div>
            @endif

            <div class="notice">
                <strong>Staff Access:</strong>
                You are logged in as a Staff member. You can view inventory, record Stock-In, Stock-Out, and Stock Adjustments, and review transaction history. Administrative functions are restricted to authorized Admin accounts.
            </div>

            @php
                $stTotal = max(0, (int) ($totalProducts ?? 0));
                $stLow = max(0, (int) ($lowStockProducts ?? 0));
                $stOut = max(0, (int) ($outOfStockProducts ?? 0));
                $stHealthy = max(0, $stTotal - $stLow - $stOut);
                $stDenom = max(1, $stTotal);
                $stPctHealthy = round(($stHealthy / $stDenom) * 100);
                $stPctLow = round(($stLow / $stDenom) * 100);
                $stPctOut = round(($stOut / $stDenom) * 100);
                $stRingC = 2 * pi() * 48;
                $stLenHealthy = ($stHealthy / $stDenom) * $stRingC;
                $stLenLow = ($stLow / $stDenom) * $stRingC;
                $stLenOut = ($stOut / $stDenom) * $stRingC;
            @endphp

            <section class="bento-hero">
                <div class="bento-hero-left">
                    <h1 class="bento-greeting">Inventory Staff Dashboard</h1>
                    <div class="bento-prop-strip">
                        <div class="bento-prop-seg" style="flex: {{ max(18, $stPctHealthy) }};">
                            <span class="bento-prop-lbl">In Stock</span>
                            <div class="bento-prop-pill is-dark">{{ $stPctHealthy }}%</div>
                        </div>
                        <div class="bento-prop-seg" style="flex: {{ max(14, $stPctLow) }};">
                            <span class="bento-prop-lbl">Low Stock</span>
                            <div class="bento-prop-pill is-blue">{{ $stPctLow }}%</div>
                        </div>
                        <div class="bento-prop-seg" style="flex: {{ max(14, $stPctOut) }};">
                            <span class="bento-prop-lbl">Out of Stock</span>
                            <div class="bento-prop-pill is-striped">{{ $stPctOut }}%</div>
                        </div>
                        <div class="bento-prop-seg">
                            <span class="bento-prop-lbl">Expired</span>
                            <div class="bento-prop-pill is-outline">{{ $expiredProducts ?? 0 }}</div>
                        </div>
                    </div>
                </div>

                <div class="bento-big-metrics">
                    <div class="bento-big-stat">
                        <span class="bento-big-num"><i data-lucide="package"></i> {{ number_format($totalProducts ?? 0) }}</span>
                        <span class="bento-big-lbl">Products</span>
                    </div>
                    <div class="bento-big-stat">
                        <span class="bento-big-num"><i data-lucide="boxes"></i> {{ number_format($totalStockUnits ?? 0) }}</span>
                        <span class="bento-big-lbl">Units On Hand</span>
                    </div>
                    <div class="bento-big-stat">
                        <span class="bento-big-num"><i data-lucide="alert-triangle"></i> {{ number_format(($lowStockProducts ?? 0) + ($outOfStockProducts ?? 0)) }}</span>
                        <span class="bento-big-lbl">Need Restock</span>
                    </div>
                </div>
            </section>

            @include('partials.action_queue', ['queue' => $actionQueue ?? null])

            <div class="inv-dash-grid">
                <div class="inv-dash-main">
                    <!-- LIVE STOCK SUMMARY & QUICK OPERATIONS -->
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
                        <h2 class="section-title" style="margin-bottom: 0;">Inventory Overview &amp; Operations</h2>
                        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                            <button type="button" onclick="openStaffStockInModal()" style="background: #16a34a; color: white; border: none; padding: 10px 16px; border-radius: 9px; font-weight: 700; font-size: 13.5px; cursor: pointer;">+ Stock In</button>
                            <button type="button" onclick="openStaffStockOutModal()" style="background: #dc2626; color: white; border: none; padding: 10px 16px; border-radius: 9px; font-weight: 700; font-size: 13.5px; cursor: pointer;">- Stock Out</button>
                            <button type="button" onclick="openStaffAdjustModal()" style="background: #2563eb; color: white; border: none; padding: 10px 16px; border-radius: 9px; font-weight: 700; font-size: 13.5px; cursor: pointer;">⇄ Stock Adjustment</button>
                        </div>
                    </div>

                    <div class="inv-kpi-grid">
                        <div class="inv-kpi-card is-blue">
                            <div class="inv-kpi-top">
                                <span class="inv-kpi-label">Total Products</span>
                                <span class="inv-kpi-icon"><i data-lucide="package" style="width: 17px; height: 17px;"></i></span>
                            </div>
                            <div class="inv-kpi-value">{{ number_format($totalProducts ?? 0) }}</div>
                            <div class="inv-kpi-sub">Cataloged supplements</div>
                        </div>
                        <div class="inv-kpi-card is-navy">
                            <div class="inv-kpi-top">
                                <span class="inv-kpi-label">Total Stock Units</span>
                                <span class="inv-kpi-icon"><i data-lucide="layers" style="width: 17px; height: 17px;"></i></span>
                            </div>
                            <div class="inv-kpi-value">{{ number_format($totalStockUnits ?? 0) }}</div>
                            <div class="inv-kpi-sub">Available units on hand</div>
                        </div>
                        <div class="inv-kpi-card is-amber">
                            <div class="inv-kpi-top">
                                <span class="inv-kpi-label">Low Stock</span>
                                <span class="inv-kpi-icon"><i data-lucide="alert-triangle" style="width: 17px; height: 17px;"></i></span>
                            </div>
                            <div class="inv-kpi-value" style="color: #b45309;">{{ number_format($lowStockProducts ?? 0) }}</div>
                            <div class="inv-kpi-sub">At or below threshold</div>
                        </div>
                        <div class="inv-kpi-card is-slate">
                            <div class="inv-kpi-top">
                                <span class="inv-kpi-label">Out of Stock</span>
                                <span class="inv-kpi-icon" style="background: rgba(220,38,38,0.12); color: #dc2626;"><i data-lucide="x-circle" style="width: 17px; height: 17px;"></i></span>
                            </div>
                            <div class="inv-kpi-value" style="color: #dc2626;">{{ number_format($outOfStockProducts ?? 0) }}</div>
                            <div class="inv-kpi-sub">Requires restocking</div>
                        </div>
                    </div>

                    <!-- LOW STOCK INDICATORS -->
                    <div class="status-section">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
                            <h2 class="section-title" style="margin-bottom: 0;">Low-Stock &amp; Out-of-Stock</h2>
                            <a href="{{ route('staff.inventory.index') }}" class="inv-rail-link">View All →</a>
                        </div>
                        @forelse($lowStockList ?? [] as $item)
                            <div class="status-row">
                                <div>
                                    <span class="status-label">{{ $item->product_name }}</span>
                                    <div style="font-size: 12px; color: #64748b;">{{ $item->category?->name ?? 'Uncategorized' }} · Threshold: {{ $item->low_stock_threshold }}</div>
                                </div>
                                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                    <span class="status-badge" style="{{ $item->stock_quantity <= 0 ? 'background:#FEE2E2;color:#DC2626;' : 'background:#FEF3C7;color:#B45309;' }}">
                                        {{ $item->stock_quantity <= 0 ? 'Out of Stock (0)' : 'Low (' . $item->stock_quantity . ' left)' }}
                                    </span>
                                    <a href="{{ route('staff.replenishment-requests.create', ['product_id' => $item->id]) }}" style="font-size: 12px; font-weight: 700; color: #2563eb; text-decoration: none; padding: 5px 10px; border-radius: 7px; border: 1px solid #bfdbfe; background: #eff6ff;">
                                        Request Replenishment
                                    </a>
                                </div>
                            </div>
                        @empty
                            <p style="font-size: 14px; color: #64748b; padding: 12px 0;">All supplement stock levels are healthy.</p>
                        @endforelse
                    </div>

                    <h2 class="section-title" style="margin-bottom: 0;">Your Workspace</h2>

                    <!-- CLICKABLE WORKSPACE CARDS -->
                    <div class="cards staff-workspace-grid" style="grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; margin-bottom: 0;">

                        <a href="{{ route('staff.products.index') }}" class="card">
                            <div class="card-icon"><i data-lucide="package" style="width: 24px; height: 24px;"></i></div>
                            <h3>Product Catalog</h3>
                            <p>Browse and search supplement products available in the system.</p>
                            <span class="card-action">View Products →</span>
                        </a>

                        <a href="{{ route('staff.inventory.index') }}" class="card">
                            <div class="card-icon"><i data-lucide="boxes" style="width: 24px; height: 24px;"></i></div>
                            <h3>Inventory Operations</h3>
                            <p>Record Stock-In, Stock-Out, Stock Adjustments, and view inventory history.</p>
                            <span class="card-action">Open Inventory →</span>
                        </a>

                        <a href="{{ route('staff.suppliers.index') }}" class="card">
                            <div class="card-icon"><i data-lucide="truck" style="width: 24px; height: 24px;"></i></div>
                            <h3>Supplier Directory</h3>
                            <p>View supplier information and details for supplement products.</p>
                            <span class="card-action">View Suppliers →</span>
                        </a>

                        <a href="{{ route('staff.settings.index') }}" class="card">
                            <div class="card-icon"><i data-lucide="settings" style="width: 24px; height: 24px;"></i></div>
                            <h3>Staff Settings</h3>
                            <p>Configure staff workstation preferences, appearance, and personal security.</p>
                            <span class="card-action">Manage Settings →</span>
                        </a>

                    </div>
                </div>

                <!-- RIGHT SUMMARY RAIL -->
                <aside class="inv-dash-rail">
                    <div class="inv-rail-card">
                        <div class="inv-rail-header">
                            <div>
                                <h3>Stock Health</h3>
                                <p>Current catalog distribution</p>
                            </div>
                            <a href="{{ route('staff.inventory.index') }}" class="inv-rail-link">Inventory</a>
                        </div>

                        <div class="inv-donut-layout">
                            <div class="inv-donut-ring">
                                <svg viewBox="0 0 120 120" aria-label="Staff stock health distribution">
                                    <circle cx="60" cy="60" r="48" fill="none" stroke="var(--inv-border)" stroke-width="12" />
                                    @if($stHealthy > 0)
                                        <circle cx="60" cy="60" r="48" fill="none" stroke="#2563EB" stroke-width="12"
                                            stroke-dasharray="{{ number_format($stLenHealthy, 2, '.', '') }} {{ number_format($stRingC, 2, '.', '') }}"
                                            stroke-dashoffset="0" stroke-linecap="butt" />
                                    @endif
                                    @if($stLow > 0)
                                        <circle cx="60" cy="60" r="48" fill="none" stroke="#F59E0B" stroke-width="12"
                                            stroke-dasharray="{{ number_format($stLenLow, 2, '.', '') }} {{ number_format($stRingC, 2, '.', '') }}"
                                            stroke-dashoffset="-{{ number_format($stLenHealthy, 2, '.', '') }}" stroke-linecap="butt" />
                                    @endif
                                    @if($stOut > 0)
                                        <circle cx="60" cy="60" r="48" fill="none" stroke="#DC2626" stroke-width="12"
                                            stroke-dasharray="{{ number_format($stLenOut, 2, '.', '') }} {{ number_format($stRingC, 2, '.', '') }}"
                                            stroke-dashoffset="-{{ number_format($stLenHealthy + $stLenLow, 2, '.', '') }}" stroke-linecap="butt" />
                                    @endif
                                </svg>
                                <div class="inv-donut-center">
                                    <span>Total</span>
                                    <strong>{{ $stTotal }}</strong>
                                </div>
                            </div>

                            <div class="inv-donut-legend">
                                <div class="inv-legend-row">
                                    <div class="inv-legend-top">
                                        <span>In Stock</span>
                                        <strong>{{ $stPctHealthy }}% ({{ $stHealthy }})</strong>
                                    </div>
                                    <div class="inv-legend-bar"><span style="width: {{ $stPctHealthy }}%; background: #2563EB;"></span></div>
                                </div>
                                <div class="inv-legend-row">
                                    <div class="inv-legend-top">
                                        <span>Low Stock</span>
                                        <strong>{{ $stPctLow }}% ({{ $stLow }})</strong>
                                    </div>
                                    <div class="inv-legend-bar"><span style="width: {{ $stPctLow }}%; background: #F59E0B;"></span></div>
                                </div>
                                <div class="inv-legend-row">
                                    <div class="inv-legend-top">
                                        <span>Out of Stock</span>
                                        <strong>{{ $stPctOut }}% ({{ $stOut }})</strong>
                                    </div>
                                    <div class="inv-legend-bar"><span style="width: {{ $stPctOut }}%; background: #DC2626;"></span></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="inv-rail-card">
                        <div class="inv-rail-header">
                            <div>
                                <h3>Recent Activity</h3>
                                <p>Latest stock movements</p>
                            </div>
                            <a href="{{ route('staff.inventory.index') }}" class="inv-rail-link">Full History</a>
                        </div>

                        <div class="inv-recent-list">
                            @forelse($recentTransactions ?? [] as $tx)
                                <div class="inv-recent-item">
                                    <div class="inv-recent-left">
                                        <div class="inv-recent-badge" style="{{ $tx->transaction_type === 'stock_in' ? 'background:rgba(22,163,74,0.14);color:#16a34a;' : 'background:rgba(220,38,38,0.14);color:#dc2626;' }}">
                                            {{ $tx->transaction_type === 'stock_in' ? '+' : '-' }}
                                        </div>
                                        <div class="inv-recent-meta">
                                            <span class="inv-recent-title">{{ $tx->product?->product_name ?? 'Product' }}</span>
                                            <span class="inv-recent-sub">
                                                {{ $tx->user?->name ?? 'System' }} · {{ $tx->created_at ? $tx->created_at->format('M d, h:i A') : '' }}
                                            </span>
                                        </div>
                                    </div>
                                    <div class="inv-recent-right">
                                        <span class="inv-recent-metric" style="color: {{ $tx->transaction_type === 'stock_in' ? '#16a34a' : '#dc2626' }};">
                                            {{ $tx->transaction_type === 'stock_in' ? '+' : '-' }}{{ $tx->quantity }}
                                        </span>
                                    </div>
                                </div>
                            @empty
                                <p style="font-size: 13px; color: var(--inv-text-muted); padding: 10px 0;">No inventory transactions recorded yet.</p>
                            @endforelse
                        </div>
                    </div>

                    <!-- ACCOUNT STATUS -->
                    <div class="inv-rail-card">
                        <div class="inv-rail-header">
                            <div>
                                <h3>Account Status</h3>
                                <p>Active staff profile details</p>
                            </div>
                        </div>

                        <div class="status-row">
                            <span class="status-label">Staff Name</span>
                            <span class="status-badge">{{ auth()->user()->name }}</span>
                        </div>

                        <div class="status-row">
                            <span class="status-label">Email</span>
                            <span class="status-badge" style="word-break: break-all;">{{ auth()->user()->email }}</span>
                        </div>

                        <div class="status-row">
                            <span class="status-label">Account Role</span>
                            <span class="status-badge">Staff</span>
                        </div>

                        <div class="status-row" style="border-bottom: none; padding-bottom: 0;">
                            <span class="status-label">Workspace</span>
                            <span class="status-badge">Active</span>
                        </div>
                    </div>
                </aside>
            </div>

        </section>

    @include('staff.inventory._operation_modals', ['products' => $products ?? collect(), 'suppliers' => $suppliers ?? collect()])
@endsection
