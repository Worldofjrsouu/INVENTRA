<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Suppliers | INVENTRA</title>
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
            --text-dark: #0f172a;
            --text-muted: #64748b;
            --border: #e2e8f0;
        }

        html.dark, body.dark-mode {
            --navy: #060911;
            --background: #090d16;
            --white: #131c2e;
            --text-dark: #f8fafc;
            --text-muted: #94a3b8;
            --border: #223049;
            color-scheme: dark;
            background: #090d16 !important;
            color: #f8fafc !important;
        }

        html.dark .card, body.dark-mode .card,
        html.dark .table-container, body.dark-mode .table-container,
        html.dark .stat-card, body.dark-mode .stat-card {
            background: #131c2e !important;
            border-color: #223049 !important;
            color: #f8fafc !important;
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

        html.dark .supplier-name, body.dark-mode .supplier-name {
            color: #f8fafc !important;
        }

        html.dark .contact-person, body.dark-mode .contact-person,
        html.dark .contact-info, body.dark-mode .contact-info {
            color: #cbd5e1 !important;
        }

        html.dark .supplier-id, body.dark-mode .supplier-id,
        html.dark .address, body.dark-mode .address,
        html.dark .empty, body.dark-mode .empty {
            color: #94a3b8 !important;
        }

        html.dark .email-link, body.dark-mode .email-link {
            color: #60a5fa !important;
        }

        html.dark .btn-dashboard, body.dark-mode .btn-dashboard {
            background: #1e293b !important;
            color: #60a5fa !important;
            border-color: #334155 !important;
        }

        html.dark .btn-dashboard:hover, body.dark-mode .btn-dashboard:hover {
            background: #283548 !important;
        }

        body {
            background: var(--background);
            color: var(--text-dark);
            min-height: 100vh;
            padding: 32px;
            font-size: 16px;
            line-height: 1.5;
        }

        .container {
            max-width: 1400px;
            width: 100%;
            margin: auto;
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

        .header-buttons {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 18px;
            text-decoration: none;
            border-radius: 9px;
            border: none;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.2s ease;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
            box-shadow: 0 3px 8px rgba(37, 99, 235, 0.15);
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        .btn-dashboard {
            background: white;
            color: var(--primary);
            border: 1px solid #dbeafe;
        }

        .btn-dashboard:hover {
            background: var(--primary-light);
        }

        /* SUCCESS MESSAGE */

        .success {
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
            padding: 15px 18px;
            margin-bottom: 22px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 500;
        }

        /* SUMMARY */

        .summary-card {
            background: linear-gradient(120deg, #1d4ed8, #2563eb, #3b82f6);
            color: white;
            padding: 24px 28px;
            border-radius: 14px;
            margin-bottom: 25px;
            box-shadow: 0 6px 18px rgba(37, 99, 235, 0.12);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .summary-card h2 {
            font-size: 22px;
            margin-bottom: 7px;
        }

        .summary-card p {
            color: #dbeafe;
            font-size: 14px;
        }

        .summary-count {
            background: rgba(255, 255, 255, 0.15);
            padding: 12px 20px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
        }

        /* TABLE */

        .table-container {
            background: white;
            padding: 25px;
            border-radius: 14px;
            border: 1px solid var(--border);
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
            width: 100%;
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 22px;
        }

        .table-header h2 {
            font-size: 22px;
            color: var(--text-dark);
            font-weight: 700;
        }

        .table-header p {
            color: var(--text-muted);
            font-size: 14px;
            margin-top: 5px;
        }

        .search-box {
            position: relative;
            width: 280px;
            max-width: 100%;
        }

        .search-box span {
            position: absolute;
            left: 13px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 16px;
        }

        .search-box input {
            width: 100%;
            padding: 11px 14px 11px 38px;
            border: 1px solid var(--border);
            border-radius: 9px;
            font-size: 16px;
            outline: none;
            background: #f8fafc;
            transition: 0.2s;
        }

        .search-box input:focus {
            border-color: var(--primary);
            background: white;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.08);
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        table {
            width: 100%;
            min-width: 1000px;
            border-collapse: collapse;
        }

        th, td {
            padding: 16px;
            text-align: left;
            border-bottom: 1px solid #f1f5f9;
            white-space: nowrap;
            font-size: 16px;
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
            transition: background 0.2s ease;
        }

        tbody tr:hover {
            background: #f8fafc;
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        .supplier-id {
            color: #64748b;
            font-weight: 600;
        }

        .supplier-name {
            color: #0f172a;
            font-weight: 600;
        }

        .contact-person {
            color: #475569;
            font-weight: 500;
        }

        .contact-info {
            color: #475569;
        }

        .email-link {
            color: #2563eb;
            text-decoration: none;
        }

        .email-link:hover {
            text-decoration: underline;
        }

        .address {
            color: #64748b;
            max-width: 250px;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* ACTIONS */

        .actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .edit-btn {
            display: inline-block;
            color: #2563eb;
            background: #eff6ff;
            text-decoration: none;
            padding: 7px 12px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            transition: 0.2s;
        }

        .edit-btn:hover {
            background: #dbeafe;
        }

        .delete-btn {
            color: #2563eb;
            background: #eff6ff;
            border: none;
            padding: 7px 12px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            transition: 0.2s;
        }

        .delete-btn:hover {
            background: #dbeafe;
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
            max-width: 1400px;
            width: 100%;
            margin: auto;
            box-sizing: border-box;
        }

        @media (max-width: 768px) {
            body {
                padding: 18px 14px;
            }

            .header {
                flex-direction: column;
                align-items: flex-start;
                gap: 14px;
            }

            .header-buttons {
                width: 100%;
                display: flex;
                flex-wrap: wrap;
                gap: 8px;
            }

            .header-buttons .btn {
                flex: 1;
                min-width: 140px;
                min-height: 44px;
            }

            h1 {
                font-size: 26px;
            }

            .summary-card {
                padding: 18px 16px;
            }

            .table-container {
                padding: 18px 14px;
            }

            .table-header {
                align-items: flex-start;
                flex-direction: column;
                gap: 12px;
            }

            .table-header h2 {
                font-size: 20px;
            }

            .search-box {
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

        @media (max-width: 480px) {
            body {
                padding: 12px 8px;
            }

            h1 {
                font-size: 24px;
            }

            .title-icon {
                width: 44px;
                height: 44px;
                font-size: 21px;
            }

            .header-buttons {
                flex-direction: column;
            }

            .header-buttons .btn {
                width: 100%;
            }

            .summary-card h2 {
                font-size: 20px;
            }

            .table-container {
                padding: 14px 8px;
                border-radius: 10px;
            }

            .table-footer {
                flex-direction: column;
                align-items: flex-start;
                gap: 8px;
            }
        }

        @media (max-width: 360px) {
            body {
                padding: 8px 4px;
            }

            .summary-card {
                padding: 14px 10px;
            }

            .table-container {
                padding: 12px 6px;
            }
        }

            .table-container {
                padding: 15px 10px;
                border-radius: 10px;
            }

            .table-footer {
                flex-direction: column;
                align-items: flex-start;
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

        <div class="header">

            <div class="page-title">
                <div class="title-icon">♙</div>

                <div>
                    <h1>Suppliers</h1>
                    <p>Manage your gym supplement suppliers and contact information.</p>
                </div>
            </div>

            <div class="header-buttons" style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                <a href="{{ route('admin.supplier-recommendations.index') }}" class="btn" style="background: var(--white); color: var(--text-dark); border: 1px solid var(--border); text-decoration: none;">
                    Recommendations ({{ $pendingRecommendationsCount ?? 0 }})
                </a>
                <a href="{{ route('suppliers.create') }}" class="btn btn-primary">
                    + Add Supplier
                </a>
            </div>

        </div>

        @if (session('success'))
            <div class="success">
                ✓ {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="success" style="background:rgba(239,68,68,0.15);border-color:#ef4444;color:#dc2626;">
                ✕ {{ session('error') }}
            </div>
        @endif

        <div class="summary-card">
            <div>
                <h2>Supplier Management</h2>
                <p>Keep your supplier details organized and accessible.</p>
            </div>

            <div class="summary-count">
                {{ $suppliers->count() }} Suppliers Registered
            </div>
        </div>

        <div class="table-container">

            <div class="table-header">
                <div>
                    <h2>{{ ($tab ?? 'active') === 'archived' ? 'Archived Suppliers' : 'All Suppliers' }}</h2>
                    <p>{{ ($tab ?? 'active') === 'archived' ? 'Archived suppliers preserved for historical records' : 'Supplier directory and contact records' }}</p>
                    <div style="display:flex; gap:8px; margin-top:10px;">
                        <a href="{{ route('suppliers.index') }}"
                           style="padding:6px 12px; border-radius:6px; font-size:13px; font-weight:700; text-decoration:none; border:1px solid var(--border, #cbd5e1); {{ ($tab ?? 'active') === 'active' ? 'background:#0f172a; color:#fff;' : 'color:inherit;' }}">
                            Active Suppliers
                        </a>
                        <a href="{{ route('suppliers.index', ['tab' => 'archived']) }}"
                           style="padding:6px 12px; border-radius:6px; font-size:13px; font-weight:700; text-decoration:none; border:1px solid var(--border, #cbd5e1); {{ ($tab ?? 'active') === 'archived' ? 'background:#0f172a; color:#fff;' : 'color:inherit;' }}">
                            Archived Suppliers ({{ $archivedCount ?? 0 }})
                        </a>
                    </div>
                </div>

                <div class="search-box">
                    <span>⌕</span>
                    <input
                        type="text"
                        id="supplierSearch"
                        placeholder="Search suppliers..."
                    >
                </div>
            </div>

            <div class="table-wrapper">

                <table id="suppliersTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Supplier Name</th>
                            <th>Contact Person</th>
                            <th>Phone Number</th>
                            <th>Email</th>
                            <th>Address</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($suppliers as $supplier)
                            <tr>
                                <td class="supplier-id">
                                    #{{ $supplier->id }}
                                </td>

                                <td class="supplier-name">
                                    <a href="{{ route('suppliers.show', $supplier->id) }}" style="color: inherit; text-decoration: none; font-weight: 700;">
                                        {{ $supplier->supplier_name }}
                                    </a>
                                </td>

                                <td class="contact-person">
                                    {{ $supplier->contact_person ?? 'N/A' }}
                                </td>

                                <td class="contact-info">
                                    {{ $supplier->phone_number ?? 'N/A' }}
                                </td>

                                <td>
                                    @if ($supplier->email)
                                        <a href="mailto:{{ $supplier->email }}" class="email-link">
                                            {{ $supplier->email }}
                                        </a>
                                    @else
                                        <span class="contact-info">N/A</span>
                                    @endif
                                </td>

                                <td class="address" title="{{ $supplier->address ?? 'N/A' }}">
                                    {{ $supplier->address ?? 'N/A' }}
                                </td>

                                <td>
                                    <div class="actions">
                                        <a
                                            href="{{ route('suppliers.show', $supplier->id) }}"
                                            class="edit-btn"
                                            style="background: rgba(37, 99, 235, 0.12); color: #2563eb; border: 1px solid rgba(37, 99, 235, 0.25);"
                                        >
                                            View Profile
                                        </a>

                                        @if (($tab ?? 'active') === 'archived')
                                            <form
                                                action="{{ route('suppliers.restore', $supplier->id) }}"
                                                method="POST"
                                                style="display:inline;"
                                            >
                                                @csrf
                                                @method('PATCH')

                                                <button
                                                    type="submit"
                                                    class="edit-btn"
                                                    onclick="return confirm('Restore this supplier to the active list?')"
                                                >
                                                    Restore
                                                </button>
                                            </form>
                                        @else
                                            <a
                                                href="{{ route('suppliers.edit', $supplier->id) }}"
                                                class="edit-btn"
                                            >
                                                Edit
                                            </a>

                                            <form
                                                action="{{ route('suppliers.destroy', $supplier->id) }}"
                                                method="POST"
                                                style="display:inline;"
                                            >
                                                @csrf
                                                @method('DELETE')

                                                <button
                                                    type="submit"
                                                    class="delete-btn"
                                                    onclick="return confirm('Delete this supplier?')"
                                                >
                                                    Delete
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="empty">
                                    No suppliers found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

            </div>

            <div class="table-footer">
                <span id="searchResults">
                    Showing {{ $suppliers->count() }} suppliers
                </span>

                <span>INVENTRA: Gym Supplement Inventory Management System</span>
            </div>

        </div>

    </div>

    <script>
        const searchInput = document.getElementById('supplierSearch');
        const table = document.getElementById('suppliersTable');
        const rows = table.querySelectorAll('tbody tr');
        const searchResults = document.getElementById('searchResults');

        searchInput.addEventListener('input', function () {
            const searchTerm = this.value.toLowerCase().trim();
            let visibleCount = 0;

            rows.forEach(function (row) {
                const rowText = row.textContent.toLowerCase();
                const isMatch = rowText.includes(searchTerm);

                row.style.display = isMatch ? '' : 'none';

                if (isMatch) {
                    visibleCount++;
                }
            });

            searchResults.textContent =
                'Showing ' + visibleCount + ' suppliers';
        });
    </script>

    <!-- Lucide Icons & Theme Script -->
    <script src="{{ asset('js/lucide.min.js') }}"></script>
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