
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
                <h2>Welcome, {{ auth()->user()->name }}! ??</h2>

                <p>
                    @if(auth()->user()->position)
                        You are signed in as <strong>{{ auth()->user()->position }}</strong> — Staff Workspace.
                    @else
                        Welcome to your staff workspace. Manage your daily supplement inventory operations here.
                    @endif
                </p>
            </div>

            <!-- NOTIFICATIONS BAR -->
            @if(isset($globalAlerts) && $globalAlerts['total'] > 0)
            <div id="staffNotifBar" style="background: linear-gradient(90deg, #0f172a, #1e293b); border-radius: 12px; padding: 14px 20px; margin-bottom: 24px; display: flex; align-items: center; justify-content: space-between; gap: 14px; flex-wrap: wrap;">
                <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                    <span style="display: inline-flex; align-items: center; justify-content: center; width: 30px; height: 30px; border-radius: 50%; background: rgba(239,68,68,0.2); color: #ef4444;">
                        <i data-lucide="bell" style="width: 16px; height: 16px;"></i>
                    </span>
                    <strong style="color: #f8fafc; font-size: 13px;">Inventory Alerts</strong>
                    @foreach($globalAlerts['items'] as $alert)
                        <span style="display: inline-block; padding: 3px 10px; border-radius: 6px; font-size: 13px; font-weight: 700; {{ $alert['level'] === 'danger' ? 'background:#fee2e2;color:#dc2626;' : ($alert['level'] === 'warning' ? 'background:#fef3c7;color:#b45309;' : 'background:#e0f2fe;color:#0369a1;') }}">{{ $alert['title'] }}</span>
                        <span style="color: #94a3b8; font-size: 12px;">{{ $alert['text'] }}</span>
                    @endforeach
                </div>
                <div style="display: flex; align-items: center; gap: 10px;">
                    <a href="{{ route('staff.inventory.index') }}" style="display: inline-flex; align-items: center; gap: 5px; background: #2563eb; color: white; padding: 7px 14px; border-radius: 7px; font-size: 12px; font-weight: 700; text-decoration: none;">
                        View Inventory ?
                    </a>
                    <button onclick="document.getElementById('staffNotifBar').style.display='none'" style="background: transparent; border: none; color: #94a3b8; cursor: pointer; padding: 4px; border-radius: 4px; display: inline-flex; align-items: center;">
                        <i data-lucide="x" style="width: 16px; height: 16px;"></i>
                    </button>
                </div>
            </div>
            @endif

            @if(session('success'))
                <div style="background: #ecfdf5; border: 1px solid #a7f3d0; color: #047857; border-radius: 10px; padding: 14px 18px; margin-bottom: 20px; font-size: 14px; font-weight: 600;">
                    ? {{ session('success') }}
                </div>
            @endif

            @if(session('error') || (isset($errors) && $errors->any()))
                <div style="background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; border-radius: 10px; padding: 14px 18px; margin-bottom: 20px; font-size: 14px; font-weight: 600;">
                    ? {{ session('error') ?? $errors->first() }}
                </div>
            @endif

            <div class="notice">
                <strong>Staff Access:</strong>
                You are logged in as a Staff member. You can view inventory, record Stock-In, Stock-Out, and Stock Adjustments, and review transaction history. Administrative functions are restricted to authorized Admin accounts.
            </div>

            <!-- LIVE STOCK SUMMARY & QUICK OPERATIONS -->
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 18px;">
                <h2 class="section-title" style="margin-bottom: 0;">Inventory Overview &amp; Operations</h2>
                <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                    <button type="button" onclick="openStaffStockInModal()" style="background: #16a34a; color: white; border: none; padding: 10px 16px; border-radius: 8px; font-weight: 700; font-size: 14px; cursor: pointer;">+ Stock In</button>
                    <button type="button" onclick="openStaffStockOutModal()" style="background: #dc2626; color: white; border: none; padding: 10px 16px; border-radius: 8px; font-weight: 700; font-size: 14px; cursor: pointer;">- Stock Out</button>
                    <button type="button" onclick="openStaffAdjustModal()" style="background: #2563eb; color: white; border: none; padding: 10px 16px; border-radius: 8px; font-weight: 700; font-size: 14px; cursor: pointer;">? Stock Adjustment</button>
                </div>
            </div>

            <div class="cards" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); margin-bottom: 28px;">
                <div class="card">
                    <h3>Total Products</h3>
                    <div style="font-size: 32px; font-weight: 800; margin: 6px 0;">{{ number_format($totalProducts ?? 0) }}</div>
                    <p style="margin-bottom: 0;">Cataloged supplements</p>
                </div>
                <div class="card">
                    <h3>Total Stock Units</h3>
                    <div style="font-size: 32px; font-weight: 800; color: #2563eb; margin: 6px 0;">{{ number_format($totalStockUnits ?? 0) }}</div>
                    <p style="margin-bottom: 0;">Available units on hand</p>
                </div>
                <div class="card">
                    <h3>Low Stock</h3>
                    <div style="font-size: 32px; font-weight: 800; color: #b45309; margin: 6px 0;">{{ number_format($lowStockProducts ?? 0) }}</div>
                    <p style="margin-bottom: 0;">At or below threshold</p>
                </div>
                <div class="card">
                    <h3>Out of Stock</h3>
                    <div style="font-size: 32px; font-weight: 800; color: #dc2626; margin: 6px 0;">{{ number_format($outOfStockProducts ?? 0) }}</div>
                    <p style="margin-bottom: 0;">Requires restocking</p>
                </div>
            </div>

            <!-- LOW STOCK INDICATORS + RECENT INVENTORY HISTORY -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 20px; margin-bottom: 30px;">
                <div class="status-section">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
                        <h2 class="section-title" style="margin-bottom: 0;">Low-Stock &amp; Out-of-Stock</h2>
                        <a href="{{ route('staff.inventory.index') }}" style="font-size: 13px; font-weight: 700; color: #2563eb; text-decoration: none;">View All ?</a>
                    </div>
                    @forelse($lowStockList ?? [] as $item)
                        <div class="status-row">
                            <div>
                                <span class="status-label">{{ $item->product_name }}</span>
                                <div style="font-size: 12px; color: #64748b;">{{ $item->category?->name ?? 'Uncategorized' }} · Threshold: {{ $item->low_stock_threshold }}</div>
                            </div>
                            <span class="status-badge" style="{{ $item->stock_quantity <= 0 ? 'background:#FEE2E2;color:#DC2626;' : 'background:#FEF3C7;color:#B45309;' }}">
                                {{ $item->stock_quantity <= 0 ? 'Out of Stock (0)' : 'Low (' . $item->stock_quantity . ' left)' }}
                            </span>
                        </div>
                    @empty
                        <p style="font-size: 14px; color: #64748b; padding: 12px 0;">All supplement stock levels are healthy.</p>
                    @endforelse
                </div>

                <div class="status-section">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
                        <h2 class="section-title" style="margin-bottom: 0;">Recent Inventory History</h2>
                        <a href="{{ route('staff.inventory.index') }}" style="font-size: 13px; font-weight: 700; color: #2563eb; text-decoration: none;">Full History ?</a>
                    </div>
                    @forelse($recentTransactions ?? [] as $tx)
                        <div class="status-row">
                            <div>
                                <span class="status-label">{{ $tx->product?->product_name ?? 'Product' }}</span>
                                <div style="font-size: 12px; color: #64748b;">
                                    {{ $tx->user?->name ?? 'System' }} · {{ $tx->created_at ? $tx->created_at->format('M d, h:i A') : '' }}
                                    @if($tx->remarks)
                                        · {{ \Illuminate\Support\Str::limit($tx->remarks, 45) }}
                                    @endif
                                </div>
                            </div>
                            <span class="status-badge" style="{{ $tx->transaction_type === 'stock_in' ? 'background:#DCFCE7;color:#15803D;' : 'background:#FEE2E2;color:#DC2626;' }}">
                                {{ $tx->transaction_type === 'stock_in' ? '+' : '-' }}{{ $tx->quantity }}
                            </span>
                        </div>
                    @empty
                        <p style="font-size: 14px; color: #64748b; padding: 12px 0;">No inventory transactions recorded yet.</p>
                    @endforelse
                </div>
            </div>

            <h2 class="section-title">Your Workspace</h2>

            <!-- CLICKABLE WORKSPACE CARDS -->
            <div class="cards">

                <a href="{{ route('staff.products.index') }}" class="card">
                    <div class="card-icon"><i data-lucide="package" style="width: 26px; height: 26px;"></i></div>

                    <h3>Product Catalog</h3>

                    <p>
                        Browse and search supplement products available in the system.
                    </p>

                    <span class="card-action">
                        View Products ?
                    </span>
                </a>

                <a href="{{ route('staff.inventory.index') }}" class="card">
                    <div class="card-icon"><i data-lucide="boxes" style="width: 26px; height: 26px;"></i></div>

                    <h3>Inventory Operations</h3>

                    <p>
                        Record Stock-In, Stock-Out, Stock Adjustments, and view inventory history.
                    </p>

                    <span class="card-action">
                        Open Inventory ?
                    </span>
                </a>

                <a href="{{ route('staff.suppliers.index') }}" class="card">
                    <div class="card-icon"><i data-lucide="truck" style="width: 26px; height: 26px;"></i></div>

                    <h3>Supplier Directory</h3>

                    <p>
                        View supplier information and details for supplement products.
                    </p>

                    <span class="card-action">
                        View Suppliers ?
                    </span>
                </a>

                <a href="{{ route('staff.settings.index') }}" class="card">
                    <div class="card-icon"><i data-lucide="settings" style="width: 26px; height: 26px;"></i></div>

                    <h3>Staff Settings</h3>

                    <p>
                        Configure staff workstation preferences, appearance, and personal security.
                    </p>

                    <span class="card-action">
                        Manage Settings ?
                    </span>
                </a>

            </div>

            <!-- ACCOUNT STATUS -->
            <div class="status-section">

                <h2 class="section-title">Account Status</h2>

                <div class="status-row">
                    <span class="status-label">Staff Name</span>
                    <span class="status-badge">{{ auth()->user()->name }}</span>
                </div>

                <div class="status-row">
                    <span class="status-label">Position / Role</span>
                    <span class="status-badge">{{ auth()->user()->position ?: 'Staff Member' }}</span>
                </div>

                <div class="status-row">
                    <span class="status-label">Email</span>
                    <span class="status-badge">{{ auth()->user()->email }}</span>
                </div>

                <div class="status-row">
                    <span class="status-label">Account Role</span>
                    <span class="status-badge">Staff</span>
                </div>

                <div class="status-row">
                    <span class="status-label">Workspace</span>
                    <span class="status-badge">Active</span>
                </div>

            </div>

        </section>

    @include('staff.inventory._operation_modals', ['products' => $products ?? collect(), 'suppliers' => $suppliers ?? collect()])
@endsection
