<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | INVENTRA</title>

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
            --text-dark: #0f172a;
            --text-muted: #64748b;
            --border: #e2e8f0;
        }

        html.dark, body.dark-mode {
            --navy: #060911;
            --navy-light: #0d1525;
            --background: #090d16;
            --white: #131c2e;
            --text-dark: #f8fafc;
            --text-muted: #94a3b8;
            --border: #223049;
            color-scheme: dark;
            background: #090d16 !important;
            color: #f8fafc !important;
        }

        html.dark .header h1, body.dark-mode .header h1,
        html.dark .section-heading h2, body.dark-mode .section-heading h2,
        html.dark .section h2, body.dark-mode .section h2,
        html.dark .card h2, body.dark-mode .card h2,
        html.dark .user-details p, body.dark-mode .user-details p,
        html.dark .product-name, body.dark-mode .product-name,
        html.dark .customer-name, body.dark-mode .customer-name {
            color: #f8fafc !important;
        }

        html.dark .card, body.dark-mode .card,
        html.dark .section, body.dark-mode .section,
        html.dark .user-info, body.dark-mode .user-info {
            background: #131c2e !important;
            border-color: #223049 !important;
            color: #f8fafc !important;
        }

        /* FIX: stat numbers and all headings inside cards */
        html.dark .card h2, body.dark-mode .card h2,
        html.dark .card h3, body.dark-mode .card h3,
        html.dark .card-footer, body.dark-mode .card-footer,
        html.dark .section-heading h2, body.dark-mode .section-heading h2,
        html.dark .section-header h2, body.dark-mode .section-header h2,
        html.dark .header h1, body.dark-mode .header h1,
        html.dark .user-details p, body.dark-mode .user-details p,
        html.dark .product-name, body.dark-mode .product-name,
        html.dark .customer-name, body.dark-mode .customer-name {
            color: #f8fafc !important;
        }

        /* FIX: card icon backgrounds in dark mode */
        html.dark .card-icon, body.dark-mode .card-icon {
            background: rgba(37, 99, 235, 0.25) !important;
            color: #60a5fa !important;
        }

        /* FIX: muted text inside cards/sections in dark mode */
        html.dark .card-footer, body.dark-mode .card-footer,
        html.dark .section-heading span, body.dark-mode .section-heading span,
        html.dark .section-header p, body.dark-mode .section-header p {
            color: #94a3b8 !important;
        }

        /* FIX: theme toggle button in dark mode */
        html.dark #adminThemeBtn, body.dark-mode #adminThemeBtn {
            background: #1e293b !important;
            color: #f8fafc !important;
            border-color: #334155 !important;
        }

        /* FIX: user-info box in dark mode */
        html.dark .user-info, body.dark-mode .user-info {
            background: #131c2e !important;
            border-color: #223049 !important;
        }

        /* FIX: inline-colored category/muted text in tables */
        html.dark td[style*="color: #64748b"],
        body.dark-mode td[style*="color: #64748b"],
        html.dark td[style*="color:#64748b"],
        body.dark-mode td[style*="color:#64748b"] {
            color: #94a3b8 !important;
        }

        /* FIX: recently added items border and muted spans */
        html.dark [style*="border-bottom: 1px solid var(--border)"],
        body.dark-mode [style*="border-bottom: 1px solid var(--border)"] {
            border-color: #223049 !important;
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
        html.dark select, body.dark-mode select,
        html.dark textarea, body.dark-mode textarea {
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

        html.dark .sale-date, body.dark-mode .sale-date,
        html.dark .empty, body.dark-mode .empty {
            color: #94a3b8 !important;
        }

        /* ADMIN DASHBOARD NOTIFICATION BAR (White Mode + Dark Mode) */
        .dash-notif-bar {
            background: linear-gradient(90deg, #eff6ff, #f8fafc);
            border: 1px solid #bfdbfe;
            color: #0f172a;
        }

        .dash-notif-title {
            color: #0f172a;
            font-size: 15px;
        }

        .dash-notif-text {
            color: #475569;
            font-size: 12px;
        }

        .dash-notif-close {
            background: transparent;
            border: none;
            color: #64748b;
            cursor: pointer;
            padding: 4px;
            border-radius: 4px;
            display: inline-flex;
            align-items: center;
        }

        .dash-notif-close:hover {
            color: #0f172a;
            background: rgba(15, 23, 42, 0.08);
        }

        html.dark .dash-notif-bar, body.dark-mode .dash-notif-bar {
            background: linear-gradient(90deg, #0f172a, #1e293b) !important;
            border-color: #334155 !important;
            color: #f8fafc !important;
        }

        html.dark .dash-notif-title, body.dark-mode .dash-notif-title {
            color: #f8fafc !important;
        }

        html.dark .dash-notif-text, body.dark-mode .dash-notif-text {
            color: #94a3b8 !important;
        }

        html.dark .dash-notif-close, body.dark-mode .dash-notif-close {
            color: #94a3b8 !important;
        }

        html.dark .dash-notif-close:hover, body.dark-mode .dash-notif-close:hover {
            color: #ffffff !important;
            background: rgba(255, 255, 255, 0.1);
        }

        body {
            display: flex;
            min-height: 100vh;
            background: var(--background);
            color: var(--text-dark);
            font-size: 16px;
            line-height: 1.5;
            transition: background 0.2s ease, color 0.2s ease;
        }

        /* SIDEBAR */

        .sidebar {
            width: 260px;
            min-width: 260px;
            background: var(--navy);
            color: white;
            padding: 25px 18px;
            display: flex;
            flex-direction: column;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 5px 10px 30px;
        }

        .brand-icon {
            width: 42px;
            height: 42px;
            background: linear-gradient(135deg, #3b82f6, #1d4ed8);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            font-weight: bold;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
        }

        .brand-text h2 {
            font-size: 15px;
            letter-spacing: 0.5px;
            line-height: 1.4;
        }

        .brand-text p {
            font-size: 11px;
            color: #94a3b8;
            margin-top: 3px;
        }

        .nav-label {
            color: #64748b;
            font-size: 11px;
            font-weight: bold;
            letter-spacing: 1.5px;
            padding: 10px 12px;
            margin-bottom: 8px;
        }

        .sidebar nav {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .sidebar nav a {
            display: flex;
            align-items: center;
            gap: 13px;
            color: #cbd5e1;
            text-decoration: none;
            padding: 13px 15px;
            border-radius: 9px;
            font-size: 16px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .nav-icon {
            width: 22px;
            text-align: center;
            font-size: 17px;
        }

        .sidebar nav a:hover {
            background: var(--navy-light);
            color: white;
            transform: translateX(3px);
        }

        .sidebar nav a.active {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: white;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2);
        }

        .sidebar-footer {
            margin-top: auto;
            padding: 20px 10px 5px;
            border-top: 1px solid #334155;
        }

        .sidebar-footer p {
            font-size: 12px;
            color: #94a3b8;
            line-height: 1.6;
        }

        /* MAIN CONTENT */

        .main {
            flex: 1;
            min-width: 0;
            padding: 32px;
        }

        /* HEADER */

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 32px;
        }

        .header h1 {
            font-size: 30px;
            font-weight: 700;
            color: var(--text-dark);
            letter-spacing: -0.5px;
        }

        .header p {
            color: var(--text-muted);
            margin-top: 7px;
            font-size: 16px;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
            background: white;
            padding: 9px 14px;
            border: 1px solid var(--border);
            border-radius: 10px;
        }

        .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: var(--primary-light);
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 14px;
        }

        .user-details p {
            font-size: 14px;
            font-weight: 600;
            color: var(--text-dark);
            margin: 0;
        }

        .user-details span {
            font-size: 12px;
            color: var(--text-muted);
        }

        .logout-button {
            background: #eff6ff;
            color: #2563eb;
            padding: 11px 17px;
            border: 1px solid #dbeafe;
            border-radius: 9px;
            cursor: pointer;
            font-weight: 600;
            font-size: 13px;
            transition: 0.2s;
        }

        .logout-button:hover {
            background: #2563eb;
            color: white;
        }

        /* WELCOME BANNER */

        .welcome-banner {
            background: linear-gradient(120deg, #1d4ed8, #2563eb, #3b82f6);
            color: white;
            padding: 28px 30px;
            border-radius: 16px;
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 8px 20px rgba(37, 99, 235, 0.15);
        }

        .welcome-banner::after {
            content: "";
            position: absolute;
            width: 220px;
            height: 220px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.08);
            right: -50px;
            top: -80px;
        }

        .welcome-banner::before {
            content: "";
            position: absolute;
            width: 130px;
            height: 130px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.06);
            right: 110px;
            bottom: -70px;
        }

        .welcome-banner h2 {
            font-size: 22px;
            margin-bottom: 8px;
            position: relative;
            z-index: 1;
        }

        .welcome-banner p {
            color: #dbeafe;
            font-size: 14px;
            line-height: 1.6;
            position: relative;
            z-index: 1;
        }

        /* DASHBOARD STATISTICS */

        .section-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 18px;
        }

        .section-heading h2 {
            font-size: 22px;
            font-weight: 700;
            color: var(--text-dark);
        }

        .section-heading span {
            font-size: 14px;
            color: var(--text-muted);
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 20px;
            margin-bottom: 32px;
        }

        .card {
            background: white;
            padding: 23px;
            border-radius: 14px;
            border: 1px solid var(--border);
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
            transition: all 0.25s ease;
            min-width: 0;
        }

        .card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 20px rgba(37, 99, 235, 0.08);
            border-color: #bfdbfe;
        }

        .card-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
        }

        .card h3 {
            font-size: 15px;
            font-weight: 600;
            color: var(--text-muted);
            line-height: 1.5;
        }

        .card-icon {
            width: 45px;
            height: 45px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            background: var(--primary-light);
            color: var(--primary);
            font-size: 21px;
            flex-shrink: 0;
        }

        .card h2 {
            font-size: clamp(28px, 2.5vw, 34px);
            font-weight: 700;
            color: var(--text-dark);
            overflow-wrap: anywhere;
        }

        .card-footer {
            margin-top: 12px;
            font-size: 14px;
            color: #94a3b8;
        }

        /* RECENT SALES & SECTIONS */

        .section {
            background: white;
            padding: 25px;
            border-radius: 14px;
            border: 1px solid var(--border);
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
            width: 100%;
            max-width: 100%;
            min-width: 0;
            box-sizing: border-box;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 22px;
            width: 100%;
            max-width: 100%;
            min-width: 0;
            box-sizing: border-box;
        }

        .section-header > div:first-child {
            flex: 1 1 220px;
            min-width: 0;
            max-width: 100%;
        }

        .section-header h2 {
            font-size: 22px;
            color: var(--text-dark);
            font-weight: 700;
            line-height: 1.35;
            overflow-wrap: break-word;
            word-break: break-word;
            white-space: normal;
        }

        .section-header p {
            font-size: 15px;
            color: var(--text-muted);
            margin-top: 5px;
            line-height: 1.45;
            overflow-wrap: break-word;
            word-break: break-word;
            white-space: normal;
        }

        .sales-badge {
            background: var(--primary-light);
            color: var(--primary);
            padding: 8px 13px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            flex-shrink: 0;
            align-self: flex-start;
        }

        .table-wrapper {
            width: 100%;
            max-width: 100%;
            min-width: 0;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            display: block;
            box-sizing: border-box;
            border-radius: 8px;
            scrollbar-width: thin;
            scrollbar-color: #cbd5e1 #f1f5f9;
        }

        .table-wrapper::-webkit-scrollbar {
            height: 6px;
        }

        .table-wrapper::-webkit-scrollbar-track {
            background: #f1f5f9;
            border-radius: 4px;
        }

        .table-wrapper::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
        }

        html.dark .table-wrapper, body.dark-mode .table-wrapper {
            scrollbar-color: #334155 #0b1120;
        }

        html.dark .table-wrapper::-webkit-scrollbar-track,
        body.dark-mode .table-wrapper::-webkit-scrollbar-track {
            background: #0b1120;
        }

        html.dark .table-wrapper::-webkit-scrollbar-thumb,
        body.dark-mode .table-wrapper::-webkit-scrollbar-thumb {
            background: #334155;
        }

        table {
            width: 100%;
            min-width: 580px;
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
            color: #64748b;
            background: #f8fafc;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 700;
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

        .sale-id {
            color: var(--primary);
            font-weight: 700;
        }

        .customer-name {
            color: #334155;
            font-weight: 600;
        }

        .sale-date {
            color: #64748b;
        }

        .sale-amount {
            color: #1d4ed8;
            font-weight: 700;
        }

        .empty {
            text-align: center;
            color: #94a3b8;
            padding: 35px;
            font-size: 14px;
        }

        /* RESPONSIVE DESIGN */
        html, body {
            width: 100%;
            max-width: 100%;
            overflow-x: hidden;
        }

        .main {
            flex: 1;
            min-width: 0;
            width: 100%;
            max-width: 100%;
            padding: 32px;
            overflow-x: hidden;
            box-sizing: border-box;
        }

        .dashboard-split-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.4fr) minmax(0, 1fr);
            gap: 24px;
            margin-bottom: 24px;
            align-items: start;
            width: 100%;
            max-width: 100%;
            min-width: 0;
        }

        .dashboard-split-grid > * {
            min-width: 0;
            max-width: 100%;
            width: 100%;
        }

        .valuation-cards-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 20px;
            margin-bottom: 24px;
            width: 100%;
            max-width: 100%;
            min-width: 0;
        }

        .valuation-cards-grid > * {
            min-width: 0;
            max-width: 100%;
            width: 100%;
        }

        @media (max-width: 1200px) {
            .sidebar {
                width: 230px;
                min-width: 230px;
            }

            .main {
                padding: 24px 20px;
            }

            .cards {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .dashboard-split-grid {
                grid-template-columns: minmax(0, 1fr);
                gap: 20px;
            }
        }

        @media (max-width: 900px) {
            .valuation-cards-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 768px) {
            body {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
                min-width: 0;
                padding: 14px 16px;
                box-sizing: border-box;
            }

            .brand {
                padding: 0 0 14px;
            }

            .nav-label {
                display: none;
            }

            .sidebar nav {
                flex-direction: row;
                gap: 8px;
                overflow-x: auto;
                padding-bottom: 6px;
                -webkit-overflow-scrolling: touch;
            }

            .sidebar nav a {
                flex-shrink: 0;
                padding: 10px 14px;
                font-size: 16px;
                min-height: 44px;
            }

            .sidebar-footer {
                display: none;
            }

            .main {
                width: 100%;
                max-width: 100%;
                min-width: 0;
                padding: 18px 14px;
                box-sizing: border-box;
            }

            .header {
                flex-direction: column;
                align-items: flex-start;
                gap: 14px;
                margin-bottom: 22px;
                width: 100%;
                max-width: 100%;
            }

            .header h1 {
                font-size: 26px;
                overflow-wrap: break-word;
            }

            .header p {
                overflow-wrap: break-word;
            }

            .welcome-banner h2 {
                font-size: 20px;
                overflow-wrap: break-word;
            }

            .welcome-banner p {
                overflow-wrap: break-word;
            }

            .section-heading {
                flex-wrap: wrap;
                gap: 8px;
            }

            .section-heading h2, .section-header h2 {
                font-size: 20px;
                overflow-wrap: break-word;
            }

            .header-actions {
                width: 100%;
                justify-content: space-between;
                flex-wrap: wrap;
                gap: 10px;
            }

            .welcome-banner {
                padding: 20px 18px;
            }

            .cards {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 12px;
                margin-bottom: 22px;
            }

            .card {
                padding: 16px;
            }

            .card-icon {
                width: 38px;
                height: 38px;
                font-size: 18px;
            }

            .card h3 {
                font-size: 13px;
            }

            .card h2 {
                font-size: 30px;
            }

            .section {
                padding: 18px 14px;
            }

            th, td {
                padding: 12px 14px;
                font-size: 16px;
            }
        }

        @media (max-width: 580px) {
            .cards {
                grid-template-columns: minmax(0, 1fr);
            }

            .valuation-cards-grid {
                grid-template-columns: minmax(0, 1fr);
                gap: 12px;
            }

            .main {
                padding: 14px 10px;
            }

            .header h1 {
                font-size: 24px;
            }

            .user-info {
                padding: 6px 10px;
                gap: 8px;
            }

            .logout-button {
                padding: 9px 12px;
            }

            .welcome-banner {
                padding: 16px 14px;
                border-radius: 12px;
            }

            .welcome-banner h2 {
                font-size: 18px;
            }

            .card {
                padding: 14px 12px;
                border-radius: 10px;
            }

            .section {
                padding: 14px 10px;
                border-radius: 10px;
            }

            .section-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 8px;
                margin-bottom: 16px;
            }

            .section-header > div:first-child {
                width: 100%;
            }

            .section-header h2 {
                font-size: 18px;
            }

            .section-header p {
                font-size: 14px;
            }

            .sales-badge {
                align-self: flex-start;
            }

            th, td {
                padding: 10px 12px;
                font-size: 15px;
            }

            th {
                font-size: 13px;
            }
        }

        @media (max-width: 360px) {
            .sidebar {
                padding: 10px 8px;
            }

            .main {
                padding: 10px 6px;
            }

            .header-actions {
                flex-direction: column;
                align-items: stretch;
            }

            .header-actions > * {
                width: 100%;
                justify-content: center;
            }

            .header-actions form {
                width: 100%;
            }

            .section-header h2 {
                font-size: 17px;
            }

            .section-header p {
                font-size: 13px;
            }

            .card h2 {
                font-size: 28px;
            }
        }

            .header-actions .logout-button {
                width: 100%;
            }

            .user-info {
                justify-content: flex-start;
            }
        }
        @media (max-width: 480px) {
            html, body { max-width: 100%; overflow-x: hidden; }
            .content { padding: 16px !important; }
            .topbar { padding: 12px 16px !important; flex-wrap: wrap; gap: 10px; }
            h1, h2 { font-size: 20px !important; }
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
    <link rel="stylesheet" href="{{ asset('css/inventra-theme.css') }}">
</head>

<body>

    <aside class="sidebar">

        <div class="brand">
            <x-inventra-logo size="sm" :showTagline="true" />
        </div>

        <div class="inv-sidebar-profile">
            <div class="inv-sidebar-avatar">
                {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
            </div>
            <span class="inv-sidebar-welcome">Welcome Back,</span>
            <span class="inv-sidebar-username">{{ Auth::user()->name }}</span>
            <span class="inv-sidebar-role">Administrator</span>
        </div>

        <div class="nav-label">MAIN MENU</div>

        <nav>
            <a href="{{ route('dashboard') }}" class="active">
                <span class="nav-icon"><i data-lucide="layout-dashboard" style="width: 18px; height: 18px;"></i></span>
                Dashboard
            </a>

            <a href="{{ route('products.index') }}">
                <span class="nav-icon"><i data-lucide="package" style="width: 18px; height: 18px;"></i></span>
                Products
            </a>

            <a href="{{ route('categories.index') }}">
                <span class="nav-icon"><i data-lucide="tags" style="width: 18px; height: 18px;"></i></span>
                Categories
            </a>

            <a href="{{ route('suppliers.index') }}">
                <span class="nav-icon"><i data-lucide="truck" style="width: 18px; height: 18px;"></i></span>
                Suppliers
            </a>

            <a href="{{ route('inventory.index') }}">
                <span class="nav-icon"><i data-lucide="boxes" style="width: 18px; height: 18px;"></i></span>
                Inventory
            </a>

            <a href="{{ route('admin.deliveries.index') }}">
                <span class="nav-icon"><i data-lucide="package-check" style="width: 18px; height: 18px;"></i></span>
                Deliveries
            </a>

            <a href="{{ route('admin.replenishment-requests.index') }}">
                <span class="nav-icon"><i data-lucide="clipboard-check" style="width: 18px; height: 18px;"></i></span>
                Replenishment
            </a>

            <a href="{{ route('reports.index') }}">
                <span class="nav-icon"><i data-lucide="bar-chart-3" style="width: 18px; height: 18px;"></i></span>
                Reports
            </a>

            <a href="{{ route('admin.staff.index') }}">
                <span class="nav-icon"><i data-lucide="users" style="width: 18px; height: 18px;"></i></span>
                User Accounts
            </a>

            <a href="{{ route('settings.index') }}">
                <span class="nav-icon"><i data-lucide="settings" style="width: 18px; height: 18px;"></i></span>
                Settings
            </a>
        </nav>

        <form action="{{ route('logout') }}" method="POST" class="inv-sidebar-logout-form">
            @csrf
            <button type="submit" class="inv-sidebar-logout-btn">
                <i data-lucide="log-out" style="width: 17px; height: 17px;"></i>
                <span>Log Out</span>
            </button>
        </form>

        <div class="sidebar-footer" style="margin-top: 10px; border-top: none; padding-top: 6px;">
            <p>INVENTRA</p>
            <p>Management System</p>
        </div>

    </aside>

    <main class="main">

        <div class="header">

            <div>
                <h1>Dashboard</h1>
                <p>Monitor your gym supplement inventory, stock health, and product status.</p>
            </div>

            <div class="header-actions">

                <button type="button" onclick="toggleAppTheme()" id="adminThemeBtn" title="Switch White / Dark Mode" style="display: inline-flex; align-items: center; gap: 7px; padding: 9px 14px; border-radius: 9px; border: 1px solid var(--border, #e2e8f0); background: var(--white, #ffffff); color: var(--text-dark, #0f172a); cursor: pointer; font-size: 13px; font-weight: 600; transition: 0.2s;">
                    <i data-lucide="moon" id="adminThemeIcon" style="width: 16px; height: 16px;"></i>
                    <span id="adminThemeText">Dark Mode</span>
                </button>

                <div class="user-info">
                    <div class="user-avatar">
                        {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                    </div>

                    <div class="user-details">
                        <p>{{ Auth::user()->name }}</p>
                        <span>Administrator</span>
                    </div>
                </div>

                <form action="{{ route('logout') }}" method="POST">
                    @csrf

                    <button type="submit" class="logout-button">
                        Logout
                    </button>
                </form>

            </div>

        </div>

        @php
            $dashTotal = max(0, (int) ($totalProducts ?? 0));
            $dashLow = max(0, (int) ($lowStockProducts ?? 0));
            $dashOut = max(0, (int) ($outOfStockCount ?? 0));
            $dashHealthy = max(0, $dashTotal - $dashLow - $dashOut);
            $dashDenom = max(1, $dashTotal);
            $pctHealthy = round(($dashHealthy / $dashDenom) * 100);
            $pctLow = round(($dashLow / $dashDenom) * 100);
            $pctOut = round(($dashOut / $dashDenom) * 100);
            $ringC = 2 * pi() * 48;
            $lenHealthy = ($dashHealthy / $dashDenom) * $ringC;
            $lenLow = ($dashLow / $dashDenom) * $ringC;
            $lenOut = ($dashOut / $dashDenom) * $ringC;
        @endphp

        <!-- NOTIFICATIONS BAR -->
        @if(isset($globalAlerts) && $globalAlerts['total'] > 0)
        <div id="dashNotifBar" class="dash-notif-bar" style="border-radius: 12px; padding: 14px 20px; margin-bottom: 22px; display: flex; align-items: center; justify-content: space-between; gap: 14px; flex-wrap: wrap; width: 100%; max-width: 100%; min-width: 0; box-sizing: border-box;">
            <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                <span style="display: inline-flex; align-items: center; justify-content: center; width: 30px; height: 30px; border-radius: 50%; background: rgba(239,68,68,0.16); color: #ef4444;">
                    <i data-lucide="bell" style="width: 16px; height: 16px;"></i>
                </span>
                <strong class="dash-notif-title">Inventory Alerts</strong>
                @foreach($globalAlerts['items'] as $alert)
                    <span style="display: inline-block; padding: 3px 10px; border-radius: 6px; font-size: 13px; font-weight: 700; {{ $alert['level'] === 'danger' ? 'background:#fee2e2;color:#dc2626;' : ($alert['level'] === 'warning' ? 'background:#fef3c7;color:#b45309;' : 'background:#e0f2fe;color:#0369a1;') }}">
                        {{ $alert['title'] }}
                    </span>
                    <span class="dash-notif-text">{{ $alert['text'] }}</span>
                @endforeach
            </div>
            <div style="display: flex; align-items: center; gap: 10px;">
                <a href="{{ route('inventory.index') }}" style="display: inline-flex; align-items: center; gap: 5px; background: #2563eb; color: white; padding: 7px 14px; border-radius: 8px; font-size: 12px; font-weight: 700; text-decoration: none;">
                    View Inventory →
                </a>
                <button onclick="document.getElementById('dashNotifBar').style.display='none'" class="dash-notif-close" aria-label="Dismiss inventory alerts">
                    <i data-lucide="x" style="width: 16px; height: 16px;"></i>
                </button>
            </div>
        </div>
        @endif

        @include('partials.action_queue', ['queue' => $actionQueue ?? null])

        <div class="inv-dash-grid">
            <div class="inv-dash-main">

                <!-- KPI SUMMARY TILES -->
                <div class="inv-kpi-grid">
                    <div class="inv-kpi-card is-blue">
                        <div class="inv-kpi-top">
                            <span class="inv-kpi-label">Total Products</span>
                            <span class="inv-kpi-icon"><i data-lucide="package" style="width: 17px; height: 17px;"></i></span>
                        </div>
                        <div class="inv-kpi-value">{{ $totalProducts }}</div>
                        <div class="inv-kpi-sub">Cataloged supplements</div>
                    </div>

                    <div class="inv-kpi-card is-slate">
                        <div class="inv-kpi-top">
                            <span class="inv-kpi-label">Total Suppliers</span>
                            <span class="inv-kpi-icon"><i data-lucide="truck" style="width: 17px; height: 17px;"></i></span>
                        </div>
                        <div class="inv-kpi-value">{{ $totalSuppliers }}</div>
                        <div class="inv-kpi-sub">Active distributors</div>
                    </div>

                    <div class="inv-kpi-card is-amber">
                        <div class="inv-kpi-top">
                            <span class="inv-kpi-label">Low Stock</span>
                            <span class="inv-kpi-icon"><i data-lucide="alert-triangle" style="width: 17px; height: 17px;"></i></span>
                        </div>
                        <div class="inv-kpi-value">{{ $lowStockProducts }}</div>
                        <div class="inv-kpi-sub">Needs replenishment</div>
                    </div>

                    <div class="inv-kpi-card is-navy">
                        <div class="inv-kpi-top">
                            <span class="inv-kpi-label">Total Stock Units</span>
                            <span class="inv-kpi-icon"><i data-lucide="layers" style="width: 17px; height: 17px;"></i></span>
                        </div>
                        <div class="inv-kpi-value">{{ number_format($totalStockUnits) }}</div>
                        <div class="inv-kpi-sub">Units across all products</div>
                    </div>
                </div>

                <!-- INVENTORY VALUATION ROW -->
                <div class="valuation-cards-grid" style="margin-bottom: 0;">
                    <div class="card" style="border-left: 4px solid #2563eb;">
                        <div class="card-top">
                            <h3>Inventory Cost Value</h3>
                            <div class="card-icon"><i data-lucide="wallet" style="width: 20px; height: 20px;"></i></div>
                        </div>
                        <h2 style="font-size: 26px; overflow-wrap: anywhere;">₱{{ number_format($inventoryValue, 2) }}</h2>
                        <div class="card-footer">Total purchase cost of on-hand stock</div>
                    </div>

                    <div class="card" style="border-left: 4px solid #16a34a;">
                        <div class="card-top">
                            <h3>Retail Value (On-Hand)</h3>
                            <div class="card-icon"><i data-lucide="trending-up" style="width: 20px; height: 20px;"></i></div>
                        </div>
                        <h2 style="font-size: 26px; overflow-wrap: anywhere;">₱{{ number_format($retailValue, 2) }}</h2>
                        <div class="card-footer">Estimated retail value of current stock</div>
                    </div>

                    <div class="card" style="border-left: 4px solid {{ $expiredCount > 0 ? '#dc2626' : '#16a34a' }};">
                        <div class="card-top">
                            <h3>Expired Products</h3>
                            <div class="card-icon" style="color: {{ $expiredCount > 0 ? '#dc2626' : '#16a34a' }};"><i data-lucide="calendar-x" style="width: 20px; height: 20px;"></i></div>
                        </div>
                        <h2 style="font-size: 28px; color: {{ $expiredCount > 0 ? '#dc2626' : '#16a34a' }}; overflow-wrap: anywhere;">{{ $expiredCount }}</h2>
                        <div class="card-footer">{{ $expiredCount > 0 ? 'Products past expiration date' : 'No expired products' }}</div>
                    </div>
                </div>

                <!-- CRITICAL STOCK REPLENISHMENT -->
                <div class="section" style="margin-bottom: 0;">
                    <div class="section-header">
                        <div>
                            <h2>Critical Stock — Replenishment Needed</h2>
                            <p>Supplements that are out of stock or at/below the low stock threshold</p>
                        </div>
                        <span class="sales-badge" style="background: #fee2e2; color: #dc2626;">
                            {{ $criticalStockList->count() }} Items
                        </span>
                    </div>

                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>Supplement</th>
                                    <th>Category</th>
                                    <th>Stock</th>
                                    <th>Threshold</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($criticalStockList as $product)
                                    <tr>
                                        <td class="product-name" style="font-weight: 700;">
                                            {{ $product->product_name }}
                                        </td>
                                        <td style="color: #64748b; font-size: 13px;">
                                            {{ $product->category?->name ?? '—' }}
                                        </td>
                                        <td>
                                            <span style="font-weight: 800; color: {{ $product->stock_quantity <= 0 ? '#dc2626' : '#b45309' }};">
                                                {{ $product->stock_quantity }}
                                            </span>
                                        </td>
                                        <td style="color: #64748b;">
                                            {{ $product->low_stock_threshold ?? '—' }}
                                        </td>
                                        <td>
                                            @if ($product->stock_quantity <= 0)
                                                <span style="display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 12.5px; font-weight: 700; background: #fee2e2; color: #dc2626;">Out of Stock</span>
                                            @else
                                                <span style="display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 12.5px; font-weight: 700; background: #fef3c7; color: #b45309;">Low Stock</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="empty" style="text-align: center; padding: 30px;">
                                            <i data-lucide="check-circle" style="width: 30px; height: 30px; color: #16a34a; margin: 0 auto 8px; display: block;"></i>
                                            <strong style="display: block; color: #16a34a; margin-bottom: 4px;">All Stock Levels OK!</strong>
                                            No supplements require immediate restocking.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>

            <!-- RIGHT SUMMARY RAIL -->
            <aside class="inv-dash-rail">

                <!-- STOCK HEALTH DONUT -->
                <div class="inv-rail-card">
                    <div class="inv-rail-header">
                        <div>
                            <h3>Stock Health</h3>
                            <p>Live catalog status distribution</p>
                        </div>
                        <a href="{{ route('reports.index') }}" class="inv-rail-link">Reports</a>
                    </div>

                    <div class="inv-donut-layout">
                        <div class="inv-donut-ring">
                            <svg viewBox="0 0 120 120" aria-label="Stock health distribution">
                                <circle cx="60" cy="60" r="48" fill="none" stroke="var(--inv-border)" stroke-width="12" />
                                @if($dashHealthy > 0)
                                    <circle cx="60" cy="60" r="48" fill="none" stroke="#2563EB" stroke-width="12"
                                        stroke-dasharray="{{ number_format($lenHealthy, 2, '.', '') }} {{ number_format($ringC, 2, '.', '') }}"
                                        stroke-dashoffset="0" stroke-linecap="butt" />
                                @endif
                                @if($dashLow > 0)
                                    <circle cx="60" cy="60" r="48" fill="none" stroke="#F59E0B" stroke-width="12"
                                        stroke-dasharray="{{ number_format($lenLow, 2, '.', '') }} {{ number_format($ringC, 2, '.', '') }}"
                                        stroke-dashoffset="-{{ number_format($lenHealthy, 2, '.', '') }}" stroke-linecap="butt" />
                                @endif
                                @if($dashOut > 0)
                                    <circle cx="60" cy="60" r="48" fill="none" stroke="#DC2626" stroke-width="12"
                                        stroke-dasharray="{{ number_format($lenOut, 2, '.', '') }} {{ number_format($ringC, 2, '.', '') }}"
                                        stroke-dashoffset="-{{ number_format($lenHealthy + $lenLow, 2, '.', '') }}" stroke-linecap="butt" />
                                @endif
                            </svg>
                            <div class="inv-donut-center">
                                <span>Total</span>
                                <strong>{{ $dashTotal }}</strong>
                            </div>
                        </div>

                        <div class="inv-donut-legend">
                            <div class="inv-legend-row">
                                <div class="inv-legend-top">
                                    <span>In Stock</span>
                                    <strong>{{ $pctHealthy }}% ({{ $dashHealthy }})</strong>
                                </div>
                                <div class="inv-legend-bar"><span style="width: {{ $pctHealthy }}%; background: #2563EB;"></span></div>
                            </div>
                            <div class="inv-legend-row">
                                <div class="inv-legend-top">
                                    <span>Low Stock</span>
                                    <strong>{{ $pctLow }}% ({{ $dashLow }})</strong>
                                </div>
                                <div class="inv-legend-bar"><span style="width: {{ $pctLow }}%; background: #F59E0B;"></span></div>
                            </div>
                            <div class="inv-legend-row">
                                <div class="inv-legend-top">
                                    <span>Out of Stock</span>
                                    <strong>{{ $pctOut }}% ({{ $dashOut }})</strong>
                                </div>
                                <div class="inv-legend-bar"><span style="width: {{ $pctOut }}%; background: #DC2626;"></span></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- RECENTLY ADDED SUPPLEMENTS -->
                <div class="inv-rail-card">
                    <div class="inv-rail-header">
                        <div>
                            <h3>Recently Added</h3>
                            <p>Latest 6 catalog items</p>
                        </div>
                        <a href="{{ route('products.index') }}" class="inv-rail-link">See All</a>
                    </div>

                    <div class="inv-recent-list">
                        @forelse ($recentProducts as $product)
                            <div class="inv-recent-item">
                                <div class="inv-recent-left">
                                    <div class="inv-recent-badge">{{ strtoupper(substr($product->product_name, 0, 1)) }}</div>
                                    <div class="inv-recent-meta">
                                        <span class="inv-recent-title">{{ $product->product_name }}</span>
                                        <span class="inv-recent-sub">{{ $product->category?->name ?? 'Uncategorized' }}</span>
                                    </div>
                                </div>
                                <div class="inv-recent-right">
                                    <span class="inv-recent-metric">{{ $product->stock_quantity }} units</span>
                                    <span class="inv-recent-sub">₱{{ number_format($product->purchase_price ?? 0, 2) }}</span>
                                </div>
                            </div>
                        @empty
                            <div class="empty" style="padding: 20px 10px;">
                                No supplements registered yet.
                            </div>
                        @endforelse
                    </div>
                </div>

            </aside>
        </div>

        <div style="height: 22px;"></div>

        <!-- ADMIN REGISTRATION AUTHORIZATION CODES -->
        <div class="section" id="adminAuthCodesSection">
            <div class="section-header">
                <div>
                    <h2>🔐 Admin Registration Authorization Codes</h2>
                    <p>Generate single-use, 15-minute authorization codes required to register a new Administrator account.</p>
                </div>

                <form method="POST" action="{{ route('admin.auth-codes.store') }}">
                    @csrf
                    <button type="submit" style="display: inline-flex; align-items: center; gap: 8px; background: #2563eb; color: white; border: none; padding: 11px 18px; border-radius: 9px; font-weight: 700; font-size: 14px; cursor: pointer;">
                        <i data-lucide="key-round" style="width: 16px; height: 16px;"></i> Generate 15-Min Admin Code
                    </button>
                </form>
            </div>

            @if(session('success'))
                <div style="background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; padding: 12px 16px; border-radius: 10px; margin-bottom: 16px; font-size: 14px; font-weight: 600;">
                    ✓ {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div style="background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; padding: 12px 16px; border-radius: 10px; margin-bottom: 16px; font-size: 14px; font-weight: 600;">
                    ✕ {{ session('error') }}
                </div>
            @endif

            @if(session('generated_admin_code'))
                <div style="background: #eff6ff; border: 1px solid #93c5fd; color: #1e3a8a; padding: 16px 18px; border-radius: 12px; margin-bottom: 18px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
                    <div>
                        <strong style="display: block; font-size: 14px; margin-bottom: 4px;">New Single-Use Admin Authorization Code (copy now — shown once):</strong>
                        <code id="generatedAdminCodeText" style="font-size: 20px; font-weight: 800; letter-spacing: 1px; color: #1d4ed8;">{{ session('generated_admin_code') }}</code>
                    </div>
                    <button type="button" onclick="navigator.clipboard && navigator.clipboard.writeText(document.getElementById('generatedAdminCodeText').textContent)" style="background: #1d4ed8; color: white; border: none; padding: 9px 15px; border-radius: 8px; font-weight: 700; font-size: 13px; cursor: pointer;">
                        Copy Code
                    </button>
                </div>
            @endif

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Code Prefix</th>
                            <th>Created By</th>
                            <th>Expires At</th>
                            <th>Status</th>
                            <th>Used By</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($authorizationCodes ?? [] as $authCode)
                            @php $status = $authCode->statusLabel(); @endphp
                            <tr>
                                <td><code>{{ $authCode->code_prefix }}</code></td>
                                <td>{{ $authCode->creator?->name ?? 'Admin' }}</td>
                                <td>{{ $authCode->expires_at ? $authCode->expires_at->format('M d, Y h:i A') : '—' }}</td>
                                <td>
                                    @if($status === 'Active')
                                        <span style="display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 13px; font-weight: 800; background: #dcfce7; color: #16a34a;">Active</span>
                                    @elseif($status === 'Used')
                                        <span style="display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 13px; font-weight: 800; background: #dbeafe; color: #1d4ed8;">Used</span>
                                    @elseif($status === 'Revoked')
                                        <span style="display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 13px; font-weight: 800; background: #fee2e2; color: #dc2626;">Revoked</span>
                                    @else
                                        <span style="display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 13px; font-weight: 800; background: #f1f5f9; color: #64748b;">Expired</span>
                                    @endif
                                </td>
                                <td>{{ $authCode->usedBy?->name ?? '—' }}</td>
                                <td>
                                    @if($authCode->isActive())
                                        <form method="POST" action="{{ route('admin.auth-codes.revoke', $authCode) }}" style="display: inline;" onsubmit="return confirm('Revoke this authorization code?');">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" style="background: #fee2e2; color: #dc2626; border: 1px solid #fecaca; padding: 6px 12px; border-radius: 7px; font-size: 12px; font-weight: 700; cursor: pointer;">
                                                Revoke
                                            </button>
                                        </form>
                                    @else
                                        <span style="color: #94a3b8; font-size: 13px;">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="empty">
                                    No authorization codes generated yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </main>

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

            const themeText = document.getElementById('adminThemeText');
            const themeIcon = document.getElementById('adminThemeIcon');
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