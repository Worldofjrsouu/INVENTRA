<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports | INVENTRA</title>
    <link rel="icon" type="image/png" href="{{ asset('images/inventra-logo.png') }}">

    <script>
        (function() {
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
        :root {
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --navy: #0f172a;
            --navy-light: #1e293b;
            --background: #f1f5f9;
            --white: #ffffff;
            --text: #334155;
            --text-dark: #0f172a;
            --muted: #64748b;
            --text-muted: #64748b;
            --border: #e2e8f0;
            --success: #16a34a;
            --warning: #f59e0b;
            --danger: #dc2626;
            --radius: 14px;
            --shadow: 0 4px 18px rgba(15, 23, 42, 0.05);
        }

        html.dark, body.dark-mode {
            --navy: #060911;
            --navy-light: #0d1525;
            --background: #090d16;
            --white: #131c2e;
            --text: #f8fafc;
            --text-dark: #f8fafc;
            --muted: #94a3b8;
            --text-muted: #94a3b8;
            --border: #223049;
            color-scheme: dark;
            background: #090d16 !important;
            color: #f8fafc !important;
        }

        html.dark .panel, body.dark-mode .panel,
        html.dark .stat-card, body.dark-mode .stat-card,
        html.dark .filter-section, body.dark-mode .filter-section {
            background: #131c2e !important;
            border-color: #223049 !important;
            color: #f8fafc !important;
        }

        html.dark .panel-header h2, body.dark-mode .panel-header h2,
        html.dark h1, body.dark-mode h1,
        html.dark .stat-card h2, body.dark-mode .stat-card h2,
        html.dark .filter-title, body.dark-mode .filter-title,
        html.dark .empty-state strong, body.dark-mode .empty-state strong,
        html.dark .low-stock-item strong, body.dark-mode .low-stock-item strong,
        html.dark .customer-name, body.dark-mode .customer-name {
            color: #f8fafc !important;
        }

        html.dark .filter-section label, body.dark-mode .filter-section label {
            color: #e2e8f0 !important;
        }

        html.dark .btn-secondary, body.dark-mode .btn-secondary {
            background: #1e293b !important;
            color: #f8fafc !important;
            border: 1px solid #334155 !important;
        }

        html.dark td[style*="color: #64748b"],
        body.dark-mode td[style*="color: #64748b"] {
            color: #94a3b8 !important;
        }

        html.dark table, body.dark-mode table {
            background: #131c2e !important;
            color: #f8fafc !important;
        }

        html.dark th, body.dark-mode th {
            background: #0b1120 !important;
            color: #94a3b8 !important;
            border-color: #223049 !important;
        }

        html.dark td, body.dark-mode td {
            border-color: #223049 !important;
            color: #e2e8f0 !important;
        }

        html.dark tr:hover td, body.dark-mode tr:hover td {
            background: #1b263d !important;
        }

        html.dark input, body.dark-mode input,
        html.dark select, body.dark-mode select {
            background: #1e293b !important;
            color: #f8fafc !important;
            border-color: #475569 !important;
            color-scheme: dark;
        }

        html.dark select option, body.dark-mode select option {
            background: #0f172a;
            color: #f8fafc;
        }

        html.dark input::placeholder, body.dark-mode input::placeholder {
            color: #94a3b8;
        }

        html.dark input:focus, body.dark-mode input:focus,
        html.dark select:focus, body.dark-mode select:focus {
            border-color: #3b82f6 !important;
        }

        html.dark input:disabled, body.dark-mode input:disabled,
        html.dark select:disabled, body.dark-mode select:disabled {
            opacity: 0.65;
            color: #94a3b8 !important;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Arial, sans-serif;
        }

        body {
            background: var(--background);
            color: var(--text);
            min-height: 100vh;
            font-size: 16px;
            line-height: 1.5;
        }

        .container {
            max-width: 1500px;
            margin: auto;
            padding: 35px;
        }

        /* HEADER */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 30px;
        }

        .header h1 {
            font-size: 30px;
            font-weight: 800;
            color: var(--navy);
            letter-spacing: -0.5px;
        }

        .header p {
            color: var(--muted);
            margin-top: 8px;
            font-size: 14px;
        }

        .actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        /* BUTTONS */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border: none;
            padding: 12px 18px;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 700;
            text-decoration: none;
            font-size: 14px;
            transition: 0.2s;
        }

        .btn:hover {
            transform: translateY(-2px);
            filter: brightness(0.96);
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-secondary {
            background: var(--navy);
            color: white;
        }

        .btn-export {
            background: #16a34a;
            color: white;
        }

        .btn-clear {
            background: transparent;
            color: var(--muted);
            border: 1px solid var(--border);
        }

        /* FILTER */
        .filter-section {
            background: white;
            padding: 24px;
            border-radius: var(--radius);
            margin-bottom: 28px;
            box-shadow: var(--shadow);
            border: 1px solid var(--border);
        }

        .filter-title {
            color: var(--navy);
            font-size: 22px;
            font-weight: 800;
            margin-bottom: 16px;
        }

        .filter-section form {
            display: flex;
            gap: 14px;
            align-items: center;
            flex-wrap: wrap;
        }

        .filter-section label {
            font-size: 15px;
            font-weight: 700;
            color: var(--navy-light);
        }

        .filter-section select,
        .filter-section input[type="text"],
        .filter-section input[type="date"] {
            padding: 11px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            min-width: 180px;
            background: white;
            color: var(--text);
            font-size: 15px;
        }

        .filter-section select:focus,
        .filter-section input[type="text"]:focus,
        .filter-section input[type="date"]:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.1);
        }

        /* STATISTICS */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 20px;
            margin-bottom: 28px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            border: 1px solid var(--border);
            border-left: 5px solid var(--primary);
            min-width: 0;
        }

        .stat-card:nth-child(2) {
            border-left-color: var(--success);
        }

        .stat-card:nth-child(3) {
            border-left-color: var(--warning);
        }

        .stat-card:nth-child(4) {
            border-left-color: var(--danger);
        }

        .stat-card h3 {
            color: var(--muted);
            font-size: 14px;
            font-weight: 800;
            margin-bottom: 13px;
            text-transform: uppercase;
            letter-spacing: 0.6px;
        }

        .stat-card h2 {
            font-size: 32px;
            font-weight: 800;
            color: var(--navy);
            overflow-wrap: anywhere;
        }

        .stat-card p {
            color: #94a3b8;
            font-size: 13px;
            margin-top: 9px;
        }

        /* CONTENT PANELS */
        .content-grid {
            display: grid;
            grid-template-columns: minmax(0, 2fr) minmax(280px, 1fr);
            gap: 25px;
            margin-bottom: 28px;
            align-items: start;
        }

        .panel {
            background: white;
            padding: 26px;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            border: 1px solid var(--border);
            margin-bottom: 28px;
            min-width: 0;
        }

        .content-grid .panel {
            margin-bottom: 0;
        }

        .panel-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 22px;
            flex-wrap: wrap;
            gap: 12px;
        }

        .panel-header h2 {
            font-size: 22px;
            font-weight: 800;
            color: var(--navy);
        }

        .badge {
            display: inline-flex;
            align-items: center;
            background: #dbeafe;
            color: #1d4ed8;
            padding: 7px 11px;
            border-radius: 30px;
            font-size: 13px;
            font-weight: 800;
            letter-spacing: 0.4px;
            white-space: nowrap;
        }

        .badge-danger {
            background: #fee2e2;
            color: #dc2626;
        }

        /* TABLE */
        .table-wrapper {
            overflow-x: auto;
            width: 100%;
            border: 1px solid var(--border);
            border-radius: 12px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 700px;
        }

        th {
            text-align: left;
            color: #64748b;
            font-size: 15px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 15px 12px;
            background: #f8fafc;
            white-space: nowrap;
        }

        td {
            padding: 15px 12px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 16px;
            color: var(--text);
            vertical-align: middle;
        }

        tbody tr {
            transition: background 0.2s;
        }

        tbody tr:hover {
            background: #f8fafc;
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        .transaction-id {
            color: var(--primary-dark);
            font-weight: 800;
        }

        .customer-name {
            color: var(--navy);
            font-weight: 700;
        }

        .payment-badge {
            display: inline-block;
            padding: 6px 10px;
            background: #eff6ff;
            color: #1d4ed8;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 800;
        }

        .amount {
            color: var(--success);
            font-weight: 800;
            white-space: nowrap;
        }

        .date-text {
            color: var(--muted);
            white-space: nowrap;
        }

        /* LOW STOCK */
        .low-stock-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 17px 0;
            border-bottom: 1px solid #f1f5f9;
            gap: 12px;
        }

        .low-stock-item:last-child {
            border-bottom: none;
        }

        .low-stock-item strong {
            display: block;
            margin-bottom: 6px;
            color: var(--navy);
            font-size: 14px;
            overflow-wrap: anywhere;
        }

        .low-stock-item small {
            color: #94a3b8;
            font-size: 12px;
        }

        .stock-number {
            color: #dc2626;
            background: #fee2e2;
            padding: 8px 12px;
            border-radius: 9px;
            font-size: 12px;
            font-weight: 800;
            white-space: nowrap;
        }

        /* INVENTORY SUMMARY */
        .inventory-summary-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
        }

        .inventory-summary-grid .stat-card {
            margin-bottom: 0;
        }

        /* EMPTY STATE */
        .empty-state {
            text-align: center;
            padding: 35px 20px;
            color: #94a3b8;
            font-size: 13px;
        }

        .empty-state strong {
            display: block;
            color: var(--navy);
            font-size: 14px;
            margin-bottom: 8px;
        }

        /* ALERT */
        .success {
            background: #f0fdf4;
            color: #166534;
            padding: 16px 18px;
            border-radius: 12px;
            margin-bottom: 22px;
            border: 1px solid #bbf7d0;
            font-size: 14px;
        }

        /* PRINT */
        @media print {
            html.dark,
            body.dark-mode,
            body {
                background: #ffffff !important;
                color: #111827 !important;
            }

            .actions,
            .filter-section,
            .custom-pagination-container {
                display: none !important;
            }

            .container {
                max-width: 100%;
                padding: 0;
            }

            .header {
                margin-bottom: 20px;
            }

            html.dark .panel,
            body.dark-mode .panel,
            html.dark .stat-card,
            body.dark-mode .stat-card,
            .panel,
            .stat-card {
                background: #ffffff !important;
                color: #111827 !important;
                box-shadow: none !important;
                border: 1px solid #d1d5db !important;
                break-inside: avoid;
            }

            html.dark table,
            body.dark-mode table,
            html.dark th,
            body.dark-mode th,
            html.dark td,
            body.dark-mode td {
                background: #ffffff !important;
                color: #111827 !important;
                border-color: #d1d5db !important;
            }

            html.dark th,
            body.dark-mode th {
                background: #f3f4f6 !important;
                color: #374151 !important;
            }

            .content-grid {
                grid-template-columns: 2fr 1fr;
            }

            .table-wrapper {
                overflow: visible;
            }

            table {
                min-width: 0;
                font-size: 10px;
            }

            th,
            td {
                padding: 8px 6px;
                font-size: 10px;
            }

            .stats-grid {
                grid-template-columns: repeat(4, 1fr);
            }

            .inventory-summary-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .stat-card h2 {
                font-size: 32px;
            }

            html.dark .panel-header h2,
            body.dark-mode .panel-header h2,
            html.dark h1,
            body.dark-mode h1,
            html.dark .stat-card h2,
            body.dark-mode .stat-card h2,
            .panel-header h2,
            .header h1 {
                color: #111827 !important;
            }
        }

        /* RESPONSIVE */
        @media (max-width: 1100px) {
            .stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .content-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 600px) {
            .container {
                padding: 15px;
            }

            .header h1 {
                font-size: 30px;
            }

            .panel-header h2 {
                font-size: 22px;
            }

            .filter-title {
                font-size: 22px;
            }

            .header {
                align-items: flex-start;
            }

            .actions {
                width: 100%;
            }

            .actions .btn {
                flex: 1;
            }

            .filter-section {
                padding: 18px;
            }

            .filter-section form {
                align-items: stretch;
                flex-direction: column;
            }

            .filter-section select,
            .filter-section input[type="text"],
            .filter-section input[type="date"],
            #reportFilterForm > div > span,
            .filter-section .btn {
                width: 100%;
            }

            .stats-grid {
                grid-template-columns: 1fr;
                gap: 14px;
            }

            .stat-card {
                padding: 22px;
            }

            .stat-card h2 {
                font-size: 32px;
            }

            .panel {
                padding: 17px;
            }

            .panel-header h2 {
                font-size: 22px;
            }

            .inventory-summary-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 480px) {
            .container {
                padding: 12px 8px;
            }

            .header h1 {
                font-size: 24px;
            }

            .actions {
                flex-direction: column;
            }

            .actions .btn {
                width: 100%;
                min-height: 42px;
            }

            .panel {
                padding: 14px 10px;
                border-radius: 10px;
            }

            .stat-card {
                padding: 16px 14px;
            }

            .stat-card h2 {
                font-size: 28px;
            }

            .table-wrapper {
                border-radius: 8px;
            }

            th, td {
                padding: 10px 12px;
            }
        }

        @media (max-width: 360px) {
            .container {
                padding: 8px 4px;
            }

            .panel {
                padding: 12px 6px;
            }

            .stat-card {
                padding: 12px 10px;
            }
        }
        @media (max-width: 480px) {
            html, body { max-width: 100%; overflow-x: hidden; padding: 14px !important; }
            h1 { font-size: 22px !important; }
            table { display: block; width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
            input, select, button, .btn { max-width: 100%; min-height: 42px; font-size: 15px; }
        }
        h1 { font-size: 28px; font-weight: 700; }
        h2 { font-size: 18px; font-weight: 700; }
        table td { font-size: 14px; }
        table th { font-size: 12px; font-weight: 700; }
        label { font-size: 14px; font-weight: 600; }
        input, select { font-size: 15px; }
        button, .btn { font-size: 14px; font-weight: 600; }
    </style>
    <link rel="stylesheet" href="{{ asset('css/inventra-theme.css') }}?v=20261213-10">
</head>

<body>

@include('partials.top_nav')

<div class="container">

    <!-- HEADER -->
    <div class="header">
        <div>
            <h1>📊 Supplement Management Reports</h1>
            <p>Inventory health, stock valuation, replenishment tracking, and shelf-life monitoring.</p>
        </div>

        <div class="actions">
            <a href="{{ route('reports.export', request()->only(['category', 'search'])) }}" class="btn btn-export">
                ⬇ Export CSV
            </a>

            <button onclick="window.print()" class="btn btn-primary">
                🖨 Print Report
            </button>
        </div>
    </div>

    <!-- SUCCESS & VALIDATION MESSAGES -->
    @if(session('success'))
        <div class="success">
            ✓ {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div style="background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; padding: 14px 18px; border-radius: 12px; margin-bottom: 22px; font-size: 14px;">
            <strong style="display: block; margin-bottom: 6px;">Please check your report filters:</strong>
            <ul style="margin: 0; padding-left: 20px;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- REPORT FILTERS -->
    <div class="filter-section">
        <div style="display: flex; justify-content: space-between; align-items: baseline; flex-wrap: wrap; gap: 8px; margin-bottom: 14px;">
            <h2 class="filter-title" style="margin-bottom: 0;">🔍 Filter Reports</h2>
            <span style="font-size: 13px; color: var(--muted);">
                <strong>Category</strong> updates all inventory summary cards, breakdowns, alerts, and the product list; <strong>Search</strong> filters the product list; <strong>Stock Movement Range</strong> filters Stock-In/Out activity.
            </span>
        </div>

        <form method="GET" action="{{ route('reports.index') }}" id="reportFilterForm">
            <div>
                <label for="category">Category:</label>
                <select name="category" id="category" onchange="this.form.submit()">
                    <option value="all" {{ $selectedCategory === 'all' ? 'selected' : '' }}>All Categories</option>
                    @foreach($allCategories as $cat)
                        <option value="{{ $cat }}" {{ $selectedCategory === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="search">Search:</label>
                <span style="position: relative; display: inline-flex; align-items: center;">
                    <input type="text" name="search" id="search" value="{{ $search ?? '' }}" placeholder="Product, brand, supplier..." style="{{ !empty($search) ? 'padding-right: 34px;' : '' }}">
                    @if(!empty($search))
                        <button type="button" onclick="clearSearchField()" title="Clear search" aria-label="Clear search" style="position: absolute; right: 10px; background: none; border: none; color: var(--muted); cursor: pointer; font-size: 15px; font-weight: 700; line-height: 1;">✕</button>
                    @endif
                </span>
            </div>

            <div>
                <label for="date_preset">Stock Movement Range:</label>
                <select name="date_preset" id="date_preset" onchange="handleDatePresetChange(this)">
                    <option value="all" {{ ($datePreset ?? 'all') === 'all' ? 'selected' : '' }}>All Time</option>
                    <option value="today" {{ ($datePreset ?? 'all') === 'today' ? 'selected' : '' }}>Today</option>
                    <option value="last_7_days" {{ ($datePreset ?? 'all') === 'last_7_days' ? 'selected' : '' }}>Last 7 Days</option>
                    <option value="last_30_days" {{ ($datePreset ?? 'all') === 'last_30_days' ? 'selected' : '' }}>Last 30 Days</option>
                    <option value="this_month" {{ ($datePreset ?? 'all') === 'this_month' ? 'selected' : '' }}>This Month</option>
                    <option value="custom" {{ ($datePreset ?? 'all') === 'custom' ? 'selected' : '' }}>Custom Range</option>
                </select>
            </div>

            <div id="customDateRangeGroup" style="display: {{ ($datePreset ?? 'all') === 'custom' ? 'flex' : 'none' }}; gap: 12px; align-items: center; flex-wrap: wrap;">
                <div>
                    <label for="start_date">From:</label>
                    <input type="date" name="start_date" id="start_date" value="{{ $startDate ?? '' }}">
                </div>

                <div>
                    <label for="end_date">To:</label>
                    <input type="date" name="end_date" id="end_date" value="{{ $endDate ?? '' }}">
                </div>
            </div>

            <button type="submit" class="btn btn-primary">
                Apply →
            </button>

            @if($selectedCategory !== 'all' || !empty($search) || ($datePreset ?? 'all') !== 'all')
                <a href="{{ route('reports.index') }}" class="btn btn-clear">
                    ✕ Clear Filters
                </a>
            @endif
        </form>
    </div>

    <!-- STAT CARDS ROW 1: Core Inventory Metrics -->
    <div class="stats-grid">

        <div class="stat-card">
            <h3>Total Supplements</h3>
            <h2>{{ number_format($totalProducts) }}</h2>
            <p>Products registered in the system</p>
        </div>

        <div class="stat-card">
            <h3>Total Stock Units</h3>
            <h2>{{ number_format($totalStockUnits) }}</h2>
            <p>Units available across all supplements</p>
        </div>

        <div class="stat-card">
            <h3>Inventory Cost Value</h3>
            <h2>₱{{ number_format($totalInventoryCost, 2) }}</h2>
            <p>Acquisition cost of current on-hand stock</p>
        </div>

        <div class="stat-card" style="border-left-color: #d97706;">
            <h3>Expiring Soon ({{ $expirationAlertDays ?? 60 }} Days)</h3>
            <h2 style="color: #d97706;">{{ number_format($expiringSoonCount ?? 0) }}</h2>
            <p>In-stock supplements within expiration alert window</p>
        </div>

    </div>

    <!-- STAT CARDS ROW 2: Stock Health -->
    <div class="stats-grid" style="margin-bottom: 28px;">

        <div class="stat-card" style="border-left-color: #16a34a;">
            <h3>In Stock</h3>
            <h2 style="color: #16a34a;">{{ number_format($inStockCount) }}</h2>
            <p>Supplements above low stock threshold</p>
        </div>

        <div class="stat-card" style="border-left-color: #f59e0b;">
            <h3>Low Stock</h3>
            <h2 style="color: #b45309;">{{ number_format($lowStockCount) }}</h2>
            <p>At or below minimum threshold</p>
        </div>

        <div class="stat-card" style="border-left-color: #dc2626;">
            <h3>Out of Stock</h3>
            <h2 style="color: #dc2626;">{{ number_format($outOfStockCount) }}</h2>
            <p>Supplements with zero quantity</p>
        </div>

        <div class="stat-card" style="border-left-color: #7c3aed;">
            <h3>Expired</h3>
            <h2 style="color: #7c3aed;">{{ number_format($expiredCount) }}</h2>
            <p>Products past their expiration date</p>
        </div>

    </div>

    <!-- CATEGORY BREAKDOWN & SUPPLIER DISTRIBUTION -->
    <div class="content-grid">

        <!-- CATEGORY BREAKDOWN -->
        <div class="panel">
            <div class="panel-header">
                <h2>📦 Category Breakdown</h2>
                <span class="badge">Stock Distribution</span>
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th>Products</th>
                            <th>Total Units</th>
                            <th>Inventory Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($categoryBreakdown as $cat)
                            <tr>
                                <td>
                                    <strong>{{ $cat->category ?: 'Uncategorized' }}</strong>
                                </td>
                                <td>{{ number_format($cat->count) }}</td>
                                <td>{{ number_format($cat->total_units) }}</td>
                                <td>₱{{ number_format($cat->total_value, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="empty-state">
                                    <strong>No category data available.</strong>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- SUPPLIER DISTRIBUTION -->
        <div class="panel">
            <div class="panel-header">
                <h2>🚚 Supplier Distribution</h2>
                <span class="badge">By Supplier</span>
            </div>

            <div class="table-wrapper">
                <table style="min-width: 300px;">
                    <thead>
                        <tr>
                            <th>Supplier</th>
                            <th>Products</th>
                            <th>Total Units</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($supplierBreakdown as $sup)
                            <tr>
                                <td><strong>{{ $sup->supplier }}</strong></td>
                                <td>{{ number_format($sup->count) }}</td>
                                <td>{{ number_format($sup->total_units) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="empty-state">
                                    <strong>No supplier data available.</strong>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <!-- CRITICAL REPLENISHMENT LIST -->
    <div class="panel">
        <div class="panel-header">
            <h2>⚠️ Critical Replenishment List</h2>
            <span class="badge badge-danger">{{ $replenishmentList->count() }} Items Need Restocking</span>
        </div>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Supplement</th>
                        <th>Category</th>
                        <th>Current Stock</th>
                        <th>Low Stock Threshold</th>
                        <th>Purchase Price</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($replenishmentList as $product)
                        <tr>
                            <td><strong>{{ $product->product_name }}</strong></td>
                            <td style="color: #64748b; font-size: 12px;">{{ $product->category?->name ?? '—' }}</td>
                            <td>
                                <strong style="color: {{ $product->stock_quantity <= 0 ? '#dc2626' : '#b45309' }};">
                                    {{ $product->stock_quantity }}
                                </strong>
                            </td>
                            <td style="color: #64748b;">{{ $product->low_stock_threshold ?? '—' }}</td>
                            <td>₱{{ number_format($product->purchase_price ?? 0, 2) }}</td>
                            <td>
                                @if ($product->stock_quantity <= 0)
                                    <span style="display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 13px; font-weight: 800; background: #fee2e2; color: #dc2626;">Out of Stock</span>
                                @else
                                    <span style="display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 13px; font-weight: 800; background: #fef3c7; color: #b45309;">Low Stock</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="empty-state">
                                <strong>✓ All supplements have sufficient stock!</strong>
                                No products currently require restocking.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- SHELF-LIFE & EXPIRATION MONITORING -->
    <div class="panel">
        <div class="panel-header">
            <h2>📅 Shelf-Life & Expiration Monitoring</h2>
            <span class="badge" style="background: #fef3c7; color: #b45309;">Expiring within {{ $expirationAlertDays ?? 60 }} days or already expired</span>
        </div>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Supplement</th>
                        <th>Category</th>
                        <th>Stock Qty</th>
                        <th>Expiration Date</th>
                        <th>Days Until Expiry</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($shelfLifeAlerts as $product)
                        @php
                            $daysLeft = \Carbon\Carbon::today()->diffInDays($product->expiration_date, false);
                        @endphp
                        <tr>
                            <td><strong>{{ $product->product_name }}</strong></td>
                            <td style="color: #64748b; font-size: 12px;">{{ $product->category?->name ?? '—' }}</td>
                            <td>{{ number_format($product->stock_quantity) }}</td>
                            <td style="white-space: nowrap;">
                                {{ \Carbon\Carbon::parse($product->expiration_date)->format('M d, Y') }}
                            </td>
                            <td>
                                @if ($daysLeft < 0)
                                    <span style="color: #dc2626; font-weight: 800;">{{ abs($daysLeft) }}d ago</span>
                                @elseif ($daysLeft === 0)
                                    <span style="color: #dc2626; font-weight: 800;">Today!</span>
                                @else
                                    <span style="color: {{ $daysLeft <= 14 ? '#dc2626' : '#b45309' }}; font-weight: 700;">
                                        {{ $daysLeft }} days
                                    </span>
                                @endif
                            </td>
                            <td>
                                @if ($daysLeft < 0)
                                    <span style="display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 13px; font-weight: 800; background: #fee2e2; color: #dc2626;">EXPIRED</span>
                                @elseif ($daysLeft <= 14)
                                    <span style="display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 13px; font-weight: 800; background: #fee2e2; color: #dc2626;">Critical</span>
                                @else
                                    <span style="display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 13px; font-weight: 800; background: #fef3c7; color: #b45309;">Expiring Soon</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="empty-state">
                                <strong>✓ No expiration concerns!</strong>
                                No supplements are expiring within the next {{ $expirationAlertDays ?? 60 }} days.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- STOCK MOVEMENT SUMMARY (STOCK-IN & STOCK-OUT) -->
    <div class="panel">
        <div class="panel-header">
            <h2>🔄 Stock Movement Summary (Stock-In &amp; Stock-Out)</h2>
            <span class="badge">
                {{ $datePresetLabel ?? 'All Time (Latest 25)' }}
            </span>
        </div>

        <div class="inventory-summary-grid" style="margin-bottom: 22px;">
            <div class="stat-card" style="border-left-color: #16a34a; padding: 18px 20px;">
                <h3>Total Stock-In</h3>
                <h2 style="color: #16a34a;">+{{ number_format($stockInTotalUnits) }} units</h2>
                <p>Across {{ number_format($stockInCount) }} stock-in transaction(s)</p>
            </div>

            <div class="stat-card" style="border-left-color: #dc2626; padding: 18px 20px;">
                <h3>Total Stock-Out</h3>
                <h2 style="color: #dc2626;">-{{ number_format($stockOutTotalUnits) }} units</h2>
                <p>Across {{ number_format($stockOutCount) }} stock-out transaction(s)</p>
            </div>
        </div>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Date &amp; Time</th>
                        <th>Supplement</th>
                        <th>Type</th>
                        <th>Quantity</th>
                        <th>Responsible User</th>
                        <th>Supplier</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($stockMovements as $tx)
                        <tr>
                            <td class="date-text">{{ $tx->created_at ? $tx->created_at->format('M d, Y h:i A') : 'N/A' }}</td>
                            <td>
                                <strong>{{ $tx->product?->product_name ?? 'Deleted Product' }}</strong>
                                @if(!empty($tx->product?->brand))
                                    <span style="display: block; font-size: 12px; color: var(--muted);">{{ $tx->product->brand }}</span>
                                @endif
                            </td>
                            <td>
                                @if($tx->transaction_type === 'stock_in')
                                    <span style="display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 13px; font-weight: 800; background: #dcfce7; color: #16a34a;">+ Stock In</span>
                                @elseif($tx->transaction_type === 'adjustment')
                                    <span style="display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 13px; font-weight: 800; background: #fef3c7; color: #b45309;">± Adjustment</span>
                                @else
                                    <span style="display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 13px; font-weight: 800; background: #fee2e2; color: #dc2626;">- Stock Out</span>
                                @endif
                            </td>
                            <td>
                                @if($tx->transaction_type === 'adjustment' && $tx->quantity_before !== null && $tx->quantity_after !== null)
                                    @php $delta = $tx->signedDelta(); @endphp
                                    <strong>{{ $delta >= 0 ? '+' : '' }}{{ number_format($delta) }} units</strong>
                                    <span style="display: block; font-size: 11px; color: var(--muted);">({{ $tx->quantity_before }} → {{ $tx->quantity_after }})</span>
                                @else
                                    <strong>{{ number_format($tx->quantity) }} units</strong>
                                @endif
                            </td>
                            <td>
                                {{ $tx->user?->name ?? 'System' }}
                                @if(!empty($tx->user?->role))
                                    <span style="display: block; font-size: 11px; color: var(--muted);">({{ ucfirst($tx->user->role) }})</span>
                                @endif
                            </td>
                            <td style="color: var(--muted);">{{ $tx->supplier?->supplier_name ?? ($tx->product?->supplier?->supplier_name ?? 'N/A') }}</td>
                            <td style="color: var(--muted); font-size: 14px;">{{ $tx->remarks ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="empty-state">
                                <strong>No stock movements found.</strong>
                                @if(($datePreset ?? 'all') !== 'all')
                                    No Stock-In or Stock-Out transactions were recorded in the selected date range.
                                @else
                                    No Stock-In or Stock-Out transactions have been recorded yet.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- FULL SUPPLEMENT LIST (filtered) -->
    <div class="panel">
        <div class="panel-header">
            <h2>📋 Full Supplement Inventory List</h2>
            <span class="badge">
                {{ $selectedCategory !== 'all' ? 'Category: ' . $selectedCategory : 'All Categories' }}
                @if(!empty($search))
                    · Search: "{{ $search }}"
                @endif
                — {{ number_format($products->total()) }} Item(s)
            </span>
        </div>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Supplement Name</th>
                        <th>Brand</th>
                        <th>Category</th>
                        <th>Supplier</th>
                        <th>Stock Qty</th>
                        <th>Threshold</th>
                        <th>Purchase Price</th>
                        <th>Expiration Date</th>
                        <th>Stock Status</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $today = \Carbon\Carbon::today()->toDateString();
                    @endphp
                    @forelse($products as $product)
                        @php
                            if ($product->stock_quantity <= 0) {
                                $stockStatus = ['label' => 'Out of Stock', 'bg' => '#fee2e2', 'color' => '#dc2626'];
                            } elseif ($product->low_stock_threshold !== null && $product->stock_quantity <= $product->low_stock_threshold) {
                                $stockStatus = ['label' => 'Low Stock', 'bg' => '#fef3c7', 'color' => '#b45309'];
                            } else {
                                $stockStatus = ['label' => 'In Stock', 'bg' => '#dcfce7', 'color' => '#16a34a'];
                            }

                            $isExpiredWithStock = $product->stock_quantity > 0
                                && !empty($product->expiration_date)
                                && $product->expiration_date < $today;
                        @endphp
                        <tr>
                            <td><strong>{{ $product->product_name }}</strong></td>
                            <td style="color: var(--muted); font-size: 14px;">{{ $product->brand ?: '—' }}</td>
                            <td style="color: var(--muted); font-size: 13px;">{{ $product->category?->name ?? 'Uncategorized' }}</td>
                            <td style="color: var(--muted); font-size: 14px;">{{ $product->supplier?->supplier_name ?? 'Unassigned' }}</td>
                            <td><strong>{{ number_format($product->stock_quantity) }}</strong></td>
                            <td style="color: var(--muted);">{{ $product->low_stock_threshold ?? '—' }}</td>
                            <td>₱{{ number_format($product->purchase_price ?? 0, 2) }}</td>
                            <td style="white-space: nowrap; color: var(--muted);">
                                {{ $product->expiration_date ? \Carbon\Carbon::parse($product->expiration_date)->format('M d, Y') : '—' }}
                            </td>
                            <td>
                                <div style="display: flex; flex-wrap: wrap; gap: 6px; align-items: center;">
                                    <span style="display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 13px; font-weight: 800; background: {{ $stockStatus['bg'] }}; color: {{ $stockStatus['color'] }};">
                                        {{ $stockStatus['label'] }}
                                    </span>
                                    @if($isExpiredWithStock)
                                        <span style="display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 800; background: #fee2e2; color: #dc2626;">
                                            Expired
                                        </span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="empty-state">
                                <strong>No supplements found for the active filters.</strong>
                                @if($selectedCategory !== 'all' || !empty($search))
                                    Try adjusting your search or <a href="{{ route('reports.index') }}" style="color: var(--primary); font-weight: 700;">clear all filters</a>.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($products->hasPages())
            <div style="margin-top: 8px;">
                {{ $products->links() }}
            </div>
        @endif
    </div>

</div>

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

            const themeText = document.getElementById('themeBtnText');
            const themeIcon = document.getElementById('themeBtnIcon');
            if (themeText && themeIcon) {
                themeText.textContent = isDark ? 'White Mode' : 'Dark Mode';
                themeIcon.setAttribute('data-lucide', isDark ? 'sun' : 'moon');
            }

            if (window.lucide) {
                lucide.createIcons();
            }
        }

        function toggleAppTheme() {
            const current = localStorage.getItem('gym_theme') || 'dark';
            applyAppTheme(current === 'dark' ? 'light' : 'dark');
        }

        function handleDatePresetChange(selectEl) {
            const customGroup = document.getElementById('customDateRangeGroup');
            const startInput = document.getElementById('start_date');
            const endInput = document.getElementById('end_date');

            if (selectEl.value === 'custom') {
                if (customGroup) customGroup.style.display = 'flex';
                return;
            }

            if (customGroup) customGroup.style.display = 'none';
            if (startInput) startInput.value = '';
            if (endInput) endInput.value = '';
            if (selectEl.form) selectEl.form.submit();
        }

        function clearSearchField() {
            const searchInput = document.getElementById('search');
            const form = document.getElementById('reportFilterForm');
            if (searchInput) {
                searchInput.value = '';
            }
            if (form) {
                form.submit();
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            const current = localStorage.getItem('gym_theme') || 'dark';
            applyAppTheme(current);
            if (window.lucide) {
                lucide.createIcons();
            }
        });
    </script>
</body>
</html>
