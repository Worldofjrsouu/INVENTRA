<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory | INVENTRA</title>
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
            --background: #f1f5f9;
            --white: #ffffff;
            --card-bg: #ffffff;
            --text: #0f172a;
            --text-dark: #0f172a;
            --text-muted: #64748b;
            --border: #e2e8f0;
        }

        html.dark, body.dark-mode {
            --navy: #060911;
            --background: #090d16;
            --white: #131c2e;
            --card-bg: #131c2e;
            --text: #f8fafc;
            --text-dark: #f8fafc;
            --text-muted: #94a3b8;
            --border: #223049;
            color-scheme: dark;
            background: #090d16 !important;
            color: #f8fafc !important;
        }

        html.dark .inventory-card, body.dark-mode .inventory-card,
        html.dark .stat-card, body.dark-mode .stat-card {
            background: #131c2e !important;
            border-color: #223049 !important;
            color: #f8fafc !important;
        }

        html.dark .stat-card .number, body.dark-mode .stat-card .number,
        html.dark .stat-card h3, body.dark-mode .stat-card h3,
        html.dark .header h1, body.dark-mode .header h1,
        html.dark .stock-number, body.dark-mode .stock-number,
        html.dark .inventory-top h2, body.dark-mode .inventory-top h2 {
            color: #f8fafc !important;
        }

        html.dark .stat-icon, body.dark-mode .stat-icon {
            background: rgba(37, 99, 235, 0.25) !important;
            color: #60a5fa !important;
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

        html.dark tr:nth-child(even) td, body.dark-mode tr:nth-child(even) td {
            background: #0f1829;
        }

        html.dark tr:nth-child(even):hover td, body.dark-mode tr:nth-child(even):hover td {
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

        html.dark .back-btn, body.dark-mode .back-btn {
            background: #1e293b !important;
            color: #60a5fa !important;
            border-color: #334155 !important;
        }

        html.dark .back-btn:hover, body.dark-mode .back-btn:hover {
            background: #283548 !important;
        }

        html.dark tfoot td, body.dark-mode tfoot td {
            background: #0b1120 !important;
            border-color: #223049 !important;
            color: #f8fafc !important;
        }

        html.dark .product-name, body.dark-mode .product-name {
            color: #f8fafc !important;
        }

        html.dark .brand-name, body.dark-mode .brand-name {
            color: #94a3b8 !important;
        }

        html.dark .category-badge, body.dark-mode .category-badge {
            background: rgba(37, 99, 235, 0.25) !important;
            color: #60a5fa !important;
        }

        html.dark .dup-badge, body.dark-mode .dup-badge {
            background: rgba(37, 99, 235, 0.2) !important;
            color: #60a5fa !important;
        }

        body {
            background: var(--background);
            color: var(--text-dark);
            min-height: 100vh;
            font-size: 16px;
            line-height: 1.5;
        }

        .container {
            width: 100%;
            max-width: 1500px;
            margin: auto;
            padding: 32px;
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

        .page-title {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .title-icon {
            width: 52px;
            height: 52px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: white;
            border-radius: 14px;
            font-size: 25px;
            box-shadow: 0 5px 12px rgba(37, 99, 235, 0.2);
        }

        h1 {
            color: var(--text-dark);
            font-size: 30px;
            font-weight: 700;
            letter-spacing: -0.5px;
        }

        .header p {
            color: var(--text-muted);
            margin-top: 6px;
            font-size: 14px;
        }

        .header-actions {
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 18px;
            background: white;
            color: var(--primary);
            border: 1px solid #dbeafe;
            text-decoration: none;
            border-radius: 9px;
            font-size: 14px;
            font-weight: 600;
            transition: 0.2s;
        }

        .back-btn:hover {
            background: var(--primary-light);
        }

        .theme-btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 10px 16px;
            border-radius: 9px;
            border: 1px solid var(--border);
            background: var(--white);
            color: var(--text-dark);
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            transition: 0.2s;
        }

        .theme-btn:hover {
            border-color: var(--primary);
            color: var(--primary);
        }

        /* STATISTICS */

        .stats {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: white;
            padding: 24px;
            border-radius: 14px;
            border: 1px solid var(--border);
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 18px rgba(15, 23, 42, 0.06);
        }

        .stat-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 18px;
        }

        .stat-card h3 {
            font-size: 14px;
            color: var(--text-muted);
            font-weight: 600;
        }

        .stat-icon {
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #eff6ff;
            color: #2563eb;
            border-radius: 10px;
            font-size: 19px;
            font-weight: bold;
        }

        .stat-card .number {
            font-size: 30px;
            font-weight: 700;
            color: var(--navy);
        }

        .stat-card .description {
            color: #94a3b8;
            font-size: 13px;
            margin-top: 8px;
        }

        .blue { border-top: 3px solid #2563eb; }
        .green { border-top: 3px solid #22c55e; }
        .orange { border-top: 3px solid #f59e0b; }
        .red { border-top: 3px solid #ef4444; }
        .purple { border-top: 3px solid #8b5cf6; }

        /* INVENTORY CARD */

        .inventory-card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 25px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
            margin-bottom: 25px;
        }

        .inventory-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 22px;
        }

        .inventory-top h2 {
            font-size: 22px;
            color: var(--text-dark);
            font-weight: 700;
        }

        .inventory-top p {
            color: var(--text-muted);
            font-size: 14px;
            margin-top: 5px;
        }

        .filters {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .search-box {
            position: relative;
            width: 260px;
        }

        .search-box span {
            position: absolute;
            left: 13px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 16px;
        }

        input, select {
            padding: 11px 13px;
            border: 1px solid var(--border);
            border-radius: 9px;
            outline: none;
            font-size: 16px;
            background: #f8fafc;
            color: #334155;
            transition: 0.2s;
        }

        .search-box input {
            width: 100%;
            padding-left: 38px;
        }

        select {
            min-width: 160px;
            cursor: pointer;
        }

        input:focus, select:focus {
            border-color: var(--primary);
            background: white;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.08);
        }

        /* TABLE */

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1000px;
        }

        th, td {
            padding: 16px;
            text-align: left;
            border-bottom: 1px solid #f1f5f9;
            font-size: 16px;
            white-space: nowrap;
        }

        th {
            background: #f8fafc;
            color: #64748b;
            font-size: 15px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        tbody tr {
            transition: background 0.2s;
        }

        /* Zebra striping */
        tbody tr:nth-child(even) {
            background: #f9fafb;
        }

        tbody tr:hover {
            background: #f0f4ff;
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        tfoot td {
            background: #f8fafc;
            font-size: 16px;
            font-weight: 700;
            border-top: 2px solid #e2e8f0;
            border-bottom: none;
        }

        .product-name {
            color: #0f172a;
            font-weight: 600;
        }

        .brand-name {
            color: #475569;
        }

        .category-badge {
            display: inline-block;
            background: #eff6ff;
            color: #2563eb;
            padding: 6px 10px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
        }

        .dup-badge {
            display: inline-block;
            background: #e0f2fe;
            color: #0369a1;
            padding: 3px 8px;
            border-radius: 5px;
            font-size: 13px;
            font-weight: 700;
            margin-left: 6px;
            vertical-align: middle;
        }

        .stock-number {
            font-weight: 700;
            color: #0f172a;
        }

        .threshold {
            color: #64748b;
        }

        /* STATUS BADGES */

        .status {
            padding: 6px 11px;
            border-radius: 7px;
            font-size: 13px;
            font-weight: 700;
            display: inline-block;
        }

        .status-in {
            background: #dcfce7;
            color: #15803d;
        }

        .status-low {
            background: #fef3c7;
            color: #b45309;
        }

        .status-out {
            background: #fee2e2;
            color: #b91c1c;
        }

        .status-expired {
            background: #ede9fe;
            color: #6d28d9;
        }

        .expiry-warning {
            color: #f59e0b;
            font-size: 12px;
            font-weight: 600;
        }

        .expiry-danger {
            color: #ef4444;
            font-size: 12px;
            font-weight: 700;
        }

        .empty {
            text-align: center;
            padding: 40px;
            color: #64748b;
            font-size: 14px;
        }

        .table-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            padding-top: 18px;
            margin-top: 5px;
            border-top: 1px solid #f1f5f9;
            color: #94a3b8;
            font-size: 13px;
        }

        /* RESPONSIVE */
        html, body {
            width: 100%;
            max-width: 100%;
            overflow-x: hidden;
        }

        .container {
            width: 100%;
            max-width: 1500px;
            margin: auto;
            padding: 32px;
            box-sizing: border-box;
        }

        @media (max-width: 1100px) {
            .stats {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 768px) {
            .container {
                padding: 18px 14px;
            }

            .header {
                flex-direction: column;
                align-items: flex-start;
                gap: 14px;
            }

            h1 {
                font-size: 26px;
            }

            .header-actions {
                width: 100%;
                display: flex;
                flex-wrap: wrap;
                gap: 8px;
            }

            .back-btn, .theme-btn {
                flex: 1;
                min-width: 140px;
                justify-content: center;
                min-height: 42px;
            }

            .inventory-card {
                padding: 18px 14px;
            }

            .inventory-top {
                align-items: flex-start;
                flex-direction: column;
                gap: 14px;
            }

            .inventory-top h2 {
                font-size: 20px;
            }

            .filters {
                width: 100%;
                flex-direction: column;
                gap: 10px;
            }

            .search-box {
                width: 100%;
            }

            select {
                width: 100%;
            }

            th {
                padding: 12px 14px;
                font-size: 15px;
            }

            td {
                padding: 12px 14px;
                font-size: 16px;
            }
        }

        @media (max-width: 580px) {
            .stats {
                grid-template-columns: 1fr;
                gap: 12px;
            }

            .stat-card {
                padding: 16px 14px;
            }

            .stat-card .number {
                font-size: 30px;
            }

            .inventory-card {
                padding: 14px 10px;
                border-radius: 10px;
            }

            .table-footer {
                flex-direction: column;
                align-items: flex-start;
                gap: 8px;
            }
        }

        @media (max-width: 360px) {
            .container {
                padding: 10px 6px;
            }

            .header-actions {
                flex-direction: column;
            }

            .back-btn, .theme-btn {
                width: 100%;
            }

            .stat-card {
                padding: 14px 10px;
            }

            .inventory-card {
                padding: 12px 6px;
            }
        }
        @media (max-width: 480px) {
            html, body { max-width: 100%; overflow-x: hidden; padding: 14px !important; }
            h1 { font-size: 22px !important; }
            table { display: block; width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
            input, select, button, .theme-btn { max-width: 100%; min-height: 42px; font-size: 15px; }
        }
        h1 { font-size: 28px; font-weight: 700; }
        h2 { font-size: 18px; font-weight: 700; }
        table td { font-size: 14px; }
        table th { font-size: 12px; font-weight: 700; }
        label { font-size: 14px; font-weight: 600; }
        input, select { font-size: 15px; }
        button, .theme-btn { font-size: 14px; font-weight: 600; }
    </style>
    <link rel="stylesheet" href="{{ asset('css/inventra-theme.css') }}?v=20261213-10">
</head>

<body>

@include('partials.top_nav')

<div class="container">

    <div class="header">
        <div class="page-title">
            <div class="title-icon">▦</div>

            <div>
                <h1>Inventory Management</h1>
                <p>Consolidated product stock overview with aggregated quantities and expiration tracking.</p>
            </div>
        </div>

        <div class="header-actions">
            <button type="button" onclick="openStockInModal()" class="theme-btn" style="background: #16a34a; color: white; border-color: #15803d; font-weight: 700;">
                <span>+</span> Stock In
            </button>

            <button type="button" onclick="openStockOutModal()" class="theme-btn" style="background: #dc2626; color: white; border-color: #b91c1c; font-weight: 700;">
                <span>-</span> Stock Out
            </button>

            <button type="button" onclick="openAdjustModal()" class="theme-btn" style="background: #d97706; color: white; border-color: #b45309; font-weight: 700;">
                <span>&#8644;</span> Adjust Stock
            </button>

            <a href="{{ route('inventory.reviews.index') }}" class="theme-btn" style="background: #2563eb; color: white; border-color: #1d4ed8; font-weight: 700; text-decoration: none;">
                Weekly Reviews
            </a>
        </div>
    </div>

    @if(session('success'))
        <div style="background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; padding: 14px 18px; border-radius: 10px; margin-bottom: 22px; font-size: 14px; font-weight: 600;">
            ✓ {{ session('success') }}
        </div>
    @endif

    @if(session('error') || $errors->any())
        <div style="background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; padding: 14px 18px; border-radius: 10px; margin-bottom: 22px; font-size: 14px; font-weight: 600;">
            ✕ {{ session('error') ?? $errors->first() }}
        </div>
    @endif

    <!-- INVENTORY STATISTICS -->

    <div class="stats">

        <div class="stat-card blue">
            <div class="stat-top">
                <h3>Unique Products</h3>
                <div class="stat-icon">▦</div>
            </div>

            <div class="number">{{ $totalProducts }}</div>
            <div class="description">Distinct products in inventory</div>
        </div>

        <div class="stat-card green">
            <div class="stat-top">
                <h3>Total Units</h3>
                <div class="stat-icon">📦</div>
            </div>

            <div class="number">{{ number_format($totalUnits) }}</div>
            <div class="description">Combined stock across all products</div>
        </div>

        <div class="stat-card orange">
            <div class="stat-top">
                <h3>Low Stock</h3>
                <div class="stat-icon">↓</div>
            </div>

            <div class="number">{{ $lowStock }}</div>
            <div class="description">Products needing restocking</div>
        </div>

        <div class="stat-card red">
            <div class="stat-top">
                <h3>Out of Stock</h3>
                <div class="stat-icon">!</div>
            </div>

            <div class="number">{{ $outOfStock }}</div>
            <div class="description">Products currently unavailable</div>
        </div>

        <div class="stat-card purple">
            <div class="stat-top">
                <h3>Expired</h3>
                <div class="stat-icon">⌛</div>
            </div>

            <div class="number">{{ $expired }}</div>
            <div class="description">Products past expiration date</div>
        </div>

    </div>

    <!-- AGGREGATED PRODUCT STOCK LIST -->

    <div class="inventory-card">

        <div class="inventory-top">
            <div>
                <h2>📋 Product Stock List</h2>
                <p>Each unique product shown once with aggregated stock quantities. Duplicate records are consolidated.</p>
            </div>

            <div class="filters">

                <div class="search-box">
                    <span>⌕</span>

                    <input
                        type="text"
                        id="searchInput"
                        placeholder="Search products..."
                    >
                </div>

                <select id="statusFilter">
                    <option value="all">All Status</option>
                    <option value="in stock">In Stock</option>
                    <option value="low stock">Low Stock</option>
                    <option value="out of stock">Out of Stock</option>
                    <option value="expired">Expired</option>
                </select>

            </div>
        </div>

        <div class="table-wrapper">

            <table id="inventoryTable">

                <thead>
                    <tr>
                        <th>#</th>
                        <th>Product Name</th>
                        <th>Brand</th>
                        <th>Category</th>
                        <th>Supplier</th>
                        <th>Total Stock</th>
                        <th>Threshold</th>
                        <th>Stock Value</th>
                        <th>Nearest Expiry</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse ($stockList as $index => $item)

                        @php
                            $isExpired = $item->nearest_expiry &&
                                $item->nearest_expiry < now()->toDateString();

                            if ($isExpired) {
                                $status = 'Expired';
                                $statusClass = 'status-expired';
                            } elseif ($item->total_stock <= 0) {
                                $status = 'Out of Stock';
                                $statusClass = 'status-out';
                            } elseif ($item->total_stock <= $item->low_stock_threshold) {
                                $status = 'Low Stock';
                                $statusClass = 'status-low';
                            } else {
                                $status = 'In Stock';
                                $statusClass = 'status-in';
                            }

                            $stockValue = $item->total_stock * $item->purchase_price;

                            $daysUntilExpiry = null;
                            if ($item->nearest_expiry && !$isExpired) {
                                $daysUntilExpiry = (int) now()->diffInDays(\Carbon\Carbon::parse($item->nearest_expiry), false);
                            }
                        @endphp

                        <tr>
                            <td>{{ $index + 1 }}</td>

                            <td class="product-name">
                                {{ $item->product_name }}
                                @if ($item->record_count > 1)
                                    <span class="dup-badge" title="{{ $item->record_count }} duplicate records aggregated">{{ $item->record_count }} records</span>
                                @endif
                            </td>

                            <td class="brand-name">
                                {{ $item->brand ?? 'N/A' }}
                            </td>

                            <td>
                                <span class="category-badge">
                                    {{ $item->category ?? 'N/A' }}
                                </span>
                            </td>

                            <td>
                                {{ $item->supplier ?? 'N/A' }}
                            </td>

                            <td class="stock-number">
                                {{ number_format($item->total_stock) }} units
                            </td>

                            <td class="threshold">
                                {{ $item->low_stock_threshold }} units
                            </td>

                            <td>
                                ₱{{ number_format($item->purchase_price, 2) }}
                            </td>

                            <td>
                                <strong>₱{{ number_format($stockValue, 2) }}</strong>
                            </td>

                            <td>
                                @if ($item->nearest_expiry)
                                    {{ \Carbon\Carbon::parse($item->nearest_expiry)->format('M d, Y') }}
                                    @if ($isExpired)
                                        <br><span class="expiry-danger">EXPIRED</span>
                                    @elseif ($daysUntilExpiry !== null && $daysUntilExpiry <= 30)
                                        <br><span class="expiry-warning">{{ $daysUntilExpiry }} days left</span>
                                    @endif
                                @else
                                    N/A
                                @endif
                            </td>

                            <td>
                                <span class="status {{ $statusClass }}">
                                    {{ $status }}
                                </span>
                            </td>
                        </tr>

                    @empty

                        <tr>
                            <td colspan="11" class="empty">
                                No products found in inventory. Add products first.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

                @if ($stockList->count())
                    <tfoot>
                        <tr>
                            <td colspan="5" style="text-align: right;">Totals:</td>
                            <td>{{ number_format($totalUnits) }} units</td>
                            <td></td>
                            <td></td>
                            <td><strong>₱{{ number_format($totalStockValue, 2) }}</strong></td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                @endif

            </table>

        </div>

        <div class="table-footer">
            <span id="searchResults">
                Showing {{ $stockList->count() }} unique products
                @if ($stockList->sum('record_count') > $stockList->count())
                    ({{ $stockList->sum('record_count') }} total records consolidated)
                @endif
            </span>

            <span>INVENTRA: Gym Supplement Inventory Management System</span>
        </div>

    </div>

    <!-- RECENT STOCK MOVEMENT & AUDIT LOG -->
    <div class="inventory-card">
        <div class="inventory-top">
            <div>
                <h2>📜 Stock Movement & Audit Trail</h2>
                <p>Real-time audit log of stock-in receptions, stock-out dispatches, and inventory reconciliations.</p>
            </div>
        </div>

        <form method="GET" action="{{ route('inventory.index') }}#txHistory" id="txHistory" style="display:flex; gap:10px; flex-wrap:wrap; align-items:center; margin-bottom:14px;">
            <input type="text" name="tx_search" value="{{ $txFilters['tx_search'] ?? '' }}" placeholder="Search product, supplier, or remarks..." style="flex:1; min-width:200px; padding:9px 12px; border:1px solid var(--border); border-radius:8px; background:var(--input-bg); color:var(--text-dark);">
            <select name="tx_type" style="padding:9px 12px; border:1px solid var(--border); border-radius:8px; background:var(--input-bg); color:var(--text-dark);">
                <option value="all" {{ ($txFilters['tx_type'] ?? 'all') === 'all' ? 'selected' : '' }}>All Types</option>
                <option value="stock_in" {{ ($txFilters['tx_type'] ?? '') === 'stock_in' ? 'selected' : '' }}>Stock In</option>
                <option value="stock_out" {{ ($txFilters['tx_type'] ?? '') === 'stock_out' ? 'selected' : '' }}>Stock Out</option>
                <option value="adjustment" {{ ($txFilters['tx_type'] ?? '') === 'adjustment' ? 'selected' : '' }}>Adjustment</option>
            </select>
            <select name="tx_user" style="padding:9px 12px; border:1px solid var(--border); border-radius:8px; background:var(--input-bg); color:var(--text-dark);">
                <option value="">All Users</option>
                @foreach($txUsers ?? [] as $u)
                    <option value="{{ $u->id }}" {{ (string) ($txFilters['tx_user'] ?? '') === (string) $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                @endforeach
            </select>
            <input type="date" name="tx_from" value="{{ $txFilters['tx_from'] ?? '' }}" aria-label="From date" style="padding:9px 12px; border:1px solid var(--border); border-radius:8px; background:var(--input-bg); color:var(--text-dark);">
            <input type="date" name="tx_to" value="{{ $txFilters['tx_to'] ?? '' }}" aria-label="To date" style="padding:9px 12px; border:1px solid var(--border); border-radius:8px; background:var(--input-bg); color:var(--text-dark);">
            <button type="submit" style="background:#2563eb; color:#fff; border:none; padding:9px 16px; border-radius:8px; font-weight:700; cursor:pointer;">Filter</button>
            <a href="{{ route('inventory.index') }}#txHistory" style="padding:9px 14px; border:1px solid var(--border); border-radius:8px; color:var(--text-muted); text-decoration:none; font-weight:600;">Reset</a>
        </form>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Date & Time</th>
                        <th>Product</th>
                        <th>Type</th>
                        <th>Quantity</th>
                        <th>Responsible User</th>
                        <th>Supplier</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentTransactions as $tx)
                        <tr>
                            <td>{{ $tx->created_at ? $tx->created_at->format('M d, Y h:i A') : 'N/A' }}</td>
                            <td>
                                <strong>{{ $tx->product->product_name ?? 'Product Deleted' }}</strong>
                                @if(!empty($tx->product->brand))
                                    <span style="font-size: 12px; color: var(--text-muted); display: block;">{{ $tx->product->brand }}</span>
                                @endif
                            </td>
                            <td>
                                @if($tx->transaction_type === 'stock_in')
                                    <span class="status status-in">+ Stock In</span>
                                @elseif($tx->transaction_type === 'adjustment')
                                    <span class="status" style="background: rgba(217, 119, 6, 0.16); color: #d97706;">± Adjustment</span>
                                @else
                                    <span class="status status-out">- Stock Out</span>
                                @endif
                            </td>
                            <td class="stock-number">
                                @if($tx->transaction_type === 'adjustment' && $tx->quantity_before !== null && $tx->quantity_after !== null)
                                    @php $delta = $tx->signedDelta(); @endphp
                                    {{ $delta >= 0 ? '+' : '' }}{{ number_format($delta) }} units
                                    <span style="font-size: 11px; color: var(--text-muted); display: block;">({{ $tx->quantity_before }} → {{ $tx->quantity_after }})</span>
                                @else
                                    {{ number_format($tx->quantity) }} units
                                @endif
                            </td>
                            <td>
                                {{ $tx->user->name ?? 'System' }}
                                @if(!empty($tx->user->role))
                                    <span style="font-size: 11px; color: var(--text-muted); display: block;">({{ ucfirst($tx->user->role) }})</span>
                                @endif
                            </td>
                            <td>{{ $tx->supplier->supplier_name ?? ($tx->product->supplier->supplier_name ?? 'N/A') }}</td>
                            <td>{{ $tx->remarks ?? 'N/A' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="empty">
                                No stock movement transactions recorded yet. Use <strong>+ Stock In</strong> or <strong>- Stock Out</strong> above.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if(method_exists($recentTransactions, 'total'))
            <div id="txPagination" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-top:14px;">
                <span style="font-size:13px; color:var(--text-muted);">
                    Showing {{ $recentTransactions->firstItem() ?? 0 }}&ndash;{{ $recentTransactions->lastItem() ?? 0 }} of {{ $recentTransactions->total() }} transaction(s)
                </span>
                @if($recentTransactions->hasPages())
                    <div>{{ $recentTransactions->links('vendor.pagination.custom') }}</div>
                @endif
            </div>
        @endif
    </div>

</div>

<!-- STOCK IN MODAL -->
<div id="stockInModal" style="display:none; position:fixed; z-index:2000; left:0; top:0; width:100%; height:100%; background:rgba(15,23,42,0.6); backdrop-filter:blur(4px); align-items:center; justify-content:center;">
    <div style="background:var(--white); border-radius:16px; padding:28px; width:100%; max-width:520px; box-shadow:0 20px 40px rgba(0,0,0,0.2); border:1px solid var(--border); box-sizing:border-box;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; border-bottom:1px solid var(--border); padding-bottom:14px;">
            <h3 style="font-size:20px; font-weight:700; color:var(--text-dark); margin:0;">📥 Stock In (Receive Supplements)</h3>
            <button type="button" onclick="closeStockInModal()" style="background:none; border:none; font-size:22px; cursor:pointer; color:var(--text-muted);">&times;</button>
        </div>

        <form action="{{ route('inventory.stock-in') }}" method="POST">
            @csrf
            <div style="margin-bottom:16px;">
                <label style="display:block; font-size:14px; font-weight:700; margin-bottom:6px; color:var(--text-dark);">Product *</label>
                <select name="product_id" required style="width:100%;">
                    <option value="">-- Select Product --</option>
                    @foreach($products as $p)
                        <option value="{{ $p->id }}">{{ $p->product_name }} {{ $p->brand ? "({$p->brand})" : '' }} — Current: {{ $p->stock_quantity }} units</option>
                    @endforeach
                </select>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px; margin-bottom:16px;">
                <div>
                    <label style="display:block; font-size:14px; font-weight:700; margin-bottom:6px; color:var(--text-dark);">Quantity *</label>
                    <input type="number" name="quantity" min="1" required placeholder="Units to add" style="width:100%;">
                </div>
                <div>
                    <label style="display:block; font-size:14px; font-weight:700; margin-bottom:6px; color:var(--text-dark);">Supplier (Optional)</label>
                    <select name="supplier_id" style="width:100%;">
                        <option value="">-- Keep / Product Supplier --</option>
                        @foreach($suppliers as $s)
                            <option value="{{ $s->id }}">{{ $s->supplier_name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div style="margin-bottom:16px;">
                <label style="display:block; font-size:14px; font-weight:700; margin-bottom:6px; color:var(--text-dark);">Batch Expiration Date (Optional)</label>
                <input type="date" name="expiration_date" style="width:100%;">
            </div>

            <div style="margin-bottom:20px;">
                <label style="display:block; font-size:14px; font-weight:700; margin-bottom:6px; color:var(--text-dark);">Remarks / Reference</label>
                <input type="text" name="remarks" placeholder="e.g. PO-2026-001, Delivery batch receipt" style="width:100%;">
            </div>

            <div style="display:flex; justify-content:flex-end; gap:10px;">
                <button type="button" onclick="closeStockInModal()" class="theme-btn" style="padding:10px 18px;">Cancel</button>
                <button type="submit" style="background:#16a34a; color:white; border:none; padding:10px 22px; border-radius:8px; font-weight:700; cursor:pointer;">Confirm Stock In</button>
            </div>
        </form>
    </div>
</div>

<!-- STOCK OUT MODAL -->
<div id="stockOutModal" style="display:none; position:fixed; z-index:2000; left:0; top:0; width:100%; height:100%; background:rgba(15,23,42,0.6); backdrop-filter:blur(4px); align-items:center; justify-content:center;">
    <div style="background:var(--white); border-radius:16px; padding:28px; width:100%; max-width:520px; box-shadow:0 20px 40px rgba(0,0,0,0.2); border:1px solid var(--border); box-sizing:border-box;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; border-bottom:1px solid var(--border); padding-bottom:14px;">
            <h3 style="font-size:20px; font-weight:700; color:var(--text-dark); margin:0;">📤 Stock Out (Issue / Dispatch)</h3>
            <button type="button" onclick="closeStockOutModal()" style="background:none; border:none; font-size:22px; cursor:pointer; color:var(--text-muted);">&times;</button>
        </div>

        <form action="{{ route('inventory.stock-out') }}" method="POST">
            @csrf
            <div style="margin-bottom:16px;">
                <label style="display:block; font-size:14px; font-weight:700; margin-bottom:6px; color:var(--text-dark);">Product *</label>
                <select name="product_id" required style="width:100%;">
                    <option value="">-- Select Product --</option>
                    @foreach($products as $p)
                        <option value="{{ $p->id }}">{{ $p->product_name }} {{ $p->brand ? "({$p->brand})" : '' }} — In Stock: {{ $p->stock_quantity }} units</option>
                    @endforeach
                </select>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px; margin-bottom:16px;">
                <div>
                    <label style="display:block; font-size:14px; font-weight:700; margin-bottom:6px; color:var(--text-dark);">Quantity to Deduct *</label>
                    <input type="number" name="quantity" min="1" required placeholder="Units to issue" style="width:100%;">
                </div>
                <div>
                    <label style="display:block; font-size:14px; font-weight:700; margin-bottom:6px; color:var(--text-dark);">Reason *</label>
                    <select name="reason" required style="width:100%;">
                        <option value="">-- Select Reason --</option>
                        <option value="Dispensed / Gym Use">Dispensed / Gym Use</option>
                        <option value="Damaged / Spoiled">Damaged / Spoiled</option>
                        <option value="Expired Stock">Expired Stock</option>
                        <option value="Missing / Lost">Missing / Lost</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
            </div>

            <div style="margin-bottom:20px;">
                <label style="display:block; font-size:14px; font-weight:700; margin-bottom:6px; color:var(--text-dark);">Remarks / Details *</label>
                <input type="text" name="remarks" required maxlength="200" placeholder="e.g. Dispensed for gym floor use, damaged item disposal" style="width:100%;">
            </div>

            <div style="display:flex; justify-content:flex-end; gap:10px;">
                <button type="button" onclick="closeStockOutModal()" class="theme-btn" style="padding:10px 18px;">Cancel</button>
                <button type="submit" style="background:#dc2626; color:white; border:none; padding:10px 22px; border-radius:8px; font-weight:700; cursor:pointer;">Confirm Stock Out</button>
            </div>
        </form>
    </div>
</div>

<script>
    const searchInput = document.getElementById('searchInput');
    const statusFilter = document.getElementById('statusFilter');
    const rows = document.querySelectorAll('#inventoryTable tbody tr');
    const searchResults = document.getElementById('searchResults');

    function filterInventory() {
        const searchValue = searchInput.value.toLowerCase().trim();
        const selectedStatus = statusFilter.value;

        let visibleCount = 0;

        rows.forEach(function (row) {
            const rowText = row.innerText.toLowerCase();
            const statusCell = row.cells[10];

            if (!statusCell) {
                row.style.display = 'none';
                return;
            }

            const statusText = statusCell.innerText.toLowerCase().trim();

            const matchesSearch = rowText.includes(searchValue);

            const matchesStatus =
                selectedStatus === 'all' ||
                statusText === selectedStatus;

            const isVisible = matchesSearch && matchesStatus;

            row.style.display = isVisible ? '' : 'none';

            if (isVisible) {
                visibleCount++;
            }
        });

        searchResults.textContent =
            'Showing ' + visibleCount + ' product(s)';
    }

    searchInput.addEventListener('input', filterInventory);
    statusFilter.addEventListener('change', filterInventory);

    function openStockInModal() {
        const m = document.getElementById('stockInModal');
        if (m) m.style.display = 'flex';
    }
    function closeStockInModal() {
        const m = document.getElementById('stockInModal');
        if (m) m.style.display = 'none';
    }
    function openStockOutModal() {
        const m = document.getElementById('stockOutModal');
        if (m) m.style.display = 'flex';
    }
    function closeStockOutModal() {
        const m = document.getElementById('stockOutModal');
        if (m) m.style.display = 'none';
    }
    function openAdjustModal() {
        const m = document.getElementById('adjustModal');
        if (m) m.style.display = 'flex';
    }
    function closeAdjustModal() {
        const m = document.getElementById('adjustModal');
        if (m) m.style.display = 'none';
    }

    window.addEventListener('click', function(e) {
        const inM = document.getElementById('stockInModal');
        const outM = document.getElementById('stockOutModal');
        const adjM = document.getElementById('adjustModal');
        if (e.target === inM) closeStockInModal();
        if (e.target === outM) closeStockOutModal();
        if (e.target === adjM) closeAdjustModal();
    });
</script>

<div id="adjustModal" style="display:none; position:fixed; z-index:2000; left:0; top:0; width:100%; height:100%; background:rgba(15,23,42,0.6); backdrop-filter:blur(4px); align-items:center; justify-content:center;">
    <div style="background:var(--card-bg); border:1px solid var(--border); border-radius:14px; width:95%; max-width:480px; padding:24px; box-shadow:0 20px 25px -5px rgba(0,0,0,0.2);">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
            <h3 style="margin:0; font-size:18px; font-weight:800;">Physical Stock Adjustment</h3>
            <button type="button" onclick="closeAdjustModal()" style="background:none; border:none; font-size:22px; cursor:pointer; color:var(--text-muted);">&times;</button>
        </div>
        <form action="{{ route('inventory.adjust') }}" method="POST">
            @csrf
            <div style="margin-bottom:12px;">
                <label style="display:block; font-weight:700; font-size:13px; margin-bottom:6px;">Product *</label>
                <select name="product_id" required style="width:100%; padding:10px; border:1px solid var(--border); border-radius:8px; background:var(--background); color:var(--text);">
                    <option value="">Select product...</option>
                    @foreach($products as $prod)
                        <option value="{{ $prod->id }}">{{ $prod->product_name }} (Current: {{ $prod->stock_quantity }})</option>
                    @endforeach
                </select>
            </div>
            <div style="margin-bottom:12px;">
                <label style="display:block; font-weight:700; font-size:13px; margin-bottom:6px;">New Physical Count *</label>
                <input type="number" name="new_quantity" min="0" required style="width:100%; padding:10px; border:1px solid var(--border); border-radius:8px; background:var(--background); color:var(--text);">
            </div>
            <div style="margin-bottom:12px;">
                <label style="display:block; font-weight:700; font-size:13px; margin-bottom:6px;">Reason *</label>
                <select name="reason" required style="width:100%; padding:10px; border:1px solid var(--border); border-radius:8px; background:var(--background); color:var(--text);">
                    <option value="Physical Count Discrepancy">Physical Count Discrepancy</option>
                    <option value="Damaged / Expired Reconciliation">Damaged / Expired Reconciliation</option>
                    <option value="Missing Stock Reconciliation">Missing Stock Reconciliation</option>
                    <option value="System Entry Correction">System Entry Correction</option>
                </select>
            </div>
            <div style="margin-bottom:16px;">
                <label style="display:block; font-weight:700; font-size:13px; margin-bottom:6px;">Remarks *</label>
                <input type="text" name="remarks" required maxlength="160" placeholder="Explain the adjustment..." style="width:100%; padding:10px; border:1px solid var(--border); border-radius:8px; background:var(--background); color:var(--text);">
            </div>
            <div style="display:flex; justify-content:flex-end; gap:10px;">
                <button type="button" onclick="closeAdjustModal()" class="theme-btn" style="padding:10px 18px;">Cancel</button>
                <button type="submit" class="theme-btn" style="padding:10px 18px; background:#d97706; color:#fff; border-color:#b45309; font-weight:700;">Apply Adjustment</button>
            </div>
        </form>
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
                themeIcon.textContent = isDark ? '☀️' : '🌙';
            }

            if (window.lucide) {
                lucide.createIcons();
            }
        }

        function toggleAppTheme() {
            const current = localStorage.getItem('gym_theme') || 'dark';
            applyAppTheme(current === 'dark' ? 'light' : 'dark');
        }

        document.addEventListener('DOMContentLoaded', function() {
            const current = localStorage.getItem('gym_theme') || 'dark';
            applyAppTheme(current);
            if (window.lucide) {
                lucide.createIcons();
            }
        });
    </script>
    @include('partials.product_select_enhancer')
</body>
</html>
