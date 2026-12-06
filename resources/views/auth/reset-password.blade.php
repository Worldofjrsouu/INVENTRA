<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password | INVENTRA</title>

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
            --bg-gradient: linear-gradient(135deg, #e2e8f0, #eff6ff, #f1f5f9);
            --card-bg: #ffffff;
            --text-heading: #0f172a;
            --text-body: #334155;
            --text-muted: #64748b;
            --input-bg: #f8fafc;
            --input-border: #cbd5e1;
            --input-text: #0f172a;
            --card-border: rgba(0, 0, 0, 0.08);
            --card-shadow: 0 20px 50px rgba(15, 23, 42, 0.08);
            --footer-border: #e2e8f0;
        }

        html.dark, body.dark-mode {
            --bg-gradient: linear-gradient(135deg, #020617, #0b1120, #030712);
            --card-bg: #111827;
            --text-heading: #f9fafb;
            --text-body: #e5e7eb;
            --text-muted: #9ca3af;
            --input-bg: #1f2937;
            --input-border: #374151;
            --input-text: #f9fafb;
            --card-border: rgba(255, 255, 255, 0.08);
            --card-shadow: 0 25px 60px rgba(0, 0, 0, 0.55);
            --footer-border: #1f2937;
        }

        body {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 24px;
            background: var(--bg-gradient);
            color: var(--text-body);
            transition: background 0.25s ease, color 0.25s ease;
            position: relative;
        }

        .auth-theme-toggle {
            position: fixed;
            top: 20px;
            right: 24px;
            z-index: 100;
        }

        .auth-theme-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 9px 16px;
            border-radius: 20px;
            border: 1px solid var(--input-border);
            background: var(--card-bg);
            color: var(--text-heading);
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            transition: all 0.2s ease;
        }

        .auth-theme-btn:hover {
            transform: translateY(-1px);
            border-color: #2563eb;
            color: #2563eb;
        }

        .container {
            width: 100%;
            max-width: 450px;
            background: var(--card-bg);
            padding: 40px;
            border-radius: 20px;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--card-border);
            transition: background 0.25s ease, border-color 0.25s ease, box-shadow 0.25s ease;
        }

        .brand-icon {
            width: 64px;
            height: 64px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 16px;
            border-radius: 16px;
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: white;
            box-shadow: 0 8px 20px rgba(37, 99, 235, 0.3);
        }

        h2 {
            text-align: center;
            color: var(--text-heading);
            margin-bottom: 8px;
            font-size: 24px;
            font-weight: 800;
        }

        .subtitle {
            text-align: center;
            color: var(--text-muted);
            margin-bottom: 24px;
            line-height: 1.5;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 16px;
        }

        label {
            display: block;
            margin-bottom: 7px;
            font-weight: 600;
            font-size: 15px;
            color: var(--text-heading);
        }

        input {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid var(--input-border);
            border-radius: 10px;
            background: var(--input-bg);
            color: var(--input-text);
            font-size: 16px;
            outline: none;
            transition: 0.2s ease;
        }

        input::placeholder {
            color: var(--text-muted);
        }

        input:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15);
        }

        button[type="submit"] {
            width: 100%;
            padding: 14px;
            margin-top: 10px;
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            border: none;
            border-radius: 10px;
            color: white;
            font-weight: 700;
            cursor: pointer;
            font-size: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: 0.2s ease;
            box-shadow: 0 5px 15px rgba(37, 99, 235, 0.25);
        }

        button[type="submit"]:hover {
            background: linear-gradient(135deg, #1d4ed8, #1e40af);
            transform: translateY(-1px);
            box-shadow: 0 8px 20px rgba(37, 99, 235, 0.35);
        }

        .links {
            text-align: center;
            margin-top: 20px;
            font-size: 13px;
            color: var(--text-muted);
        }

        a {
            color: #2563eb;
            font-weight: 600;
            text-decoration: none;
            transition: 0.2s ease;
        }

        a:hover {
            color: #1d4ed8;
            text-decoration: underline;
        }

        .error {
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
            padding: 12px 14px;
            border-radius: 10px;
            margin-bottom: 18px;
            font-size: 13px;
            line-height: 1.5;
        }

        .footer {
            margin-top: 22px;
            padding-top: 16px;
            border-top: 1px solid var(--footer-border);
            text-align: center;
            color: var(--text-muted);
            font-size: 11px;
        }

                @media (max-width: 480px) {
            body {
                padding: 16px 10px !important;
            }

            .login-container, .register-container, .card, .auth-card {
                padding: 24px 16px !important;
                border-radius: 14px !important;
            }

            .auth-theme-toggle {
                top: 10px !important;
                right: 12px !important;
            }
        }

        @media (max-width: 360px) {
            body {
                padding: 10px 6px !important;
            }

            .login-container, .register-container, .card, .auth-card {
                padding: 18px 12px !important;
            }
        }
    </style>
</head>

<body>

<div class="auth-theme-toggle">
    <button type="button" class="auth-theme-btn" onclick="toggleAuthTheme()" id="authThemeBtn" title="Switch White / Dark Mode">
        <i data-lucide="moon" id="authThemeIcon" style="width: 16px; height: 16px;"></i>
        <span id="authThemeText">Dark Mode</span>
    </button>
</div>

<div class="container">

    <div class="brand-icon">
        <i data-lucide="key-round" style="width: 32px; height: 32px;"></i>
    </div>

    <h2>Reset Password</h2>

    <p class="subtitle">
        Create a new secure password for your account.
    </p>

    @if ($errors->any())
        <div class="error">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <form action="{{ route('password.update') }}" method="POST">
        @csrf

        <input type="hidden" name="token" value="{{ $token }}">

        <div class="form-group">
            <label for="email">Email Address</label>
            <input
                type="email"
                id="email"
                name="email"
                value="{{ old('email', $email) }}"
                placeholder="Enter your registered email"
                required
                autocomplete="email"
            >
        </div>

        <div class="form-group">
            <label for="password">New Password</label>
            <input
                type="password"
                id="password"
                name="password"
                placeholder="Minimum 8 characters"
                required
                autocomplete="new-password"
                minlength="8"
            >
        </div>

        <div class="form-group">
            <label for="password_confirmation">Confirm New Password</label>
            <input
                type="password"
                id="password_confirmation"
                name="password_confirmation"
                placeholder="Re-enter your new password"
                required
                autocomplete="new-password"
                minlength="8"
            >
        </div>

        <button type="submit">
            <span>Reset Password</span>
            <i data-lucide="arrow-right" style="width: 16px; height: 16px;"></i>
        </button>
    </form>

    <div class="links">
        <a href="{{ route('login') }}">← Back to Login</a>
    </div>

    <div class="footer">
        INVENTRA: Gym Supplement Inventory Management System
    </div>

</div>

<!-- Lucide Icons -->
<script src="https://unpkg.com/lucide@latest"></script>
<script>
    function applyAuthTheme(theme) {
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

        const themeText = document.getElementById('authThemeText');
        const themeIcon = document.getElementById('authThemeIcon');
        if (themeText && themeIcon) {
            themeText.textContent = isDark ? 'White Mode' : 'Dark Mode';
            themeIcon.setAttribute('data-lucide', isDark ? 'sun' : 'moon');
        }

        if (window.lucide) {
            lucide.createIcons();
        }
    }

    function toggleAuthTheme() {
        const current = localStorage.getItem('gym_theme') || 'light';
        applyAuthTheme(current === 'dark' ? 'light' : 'dark');
    }

    document.addEventListener('DOMContentLoaded', function() {
        const current = localStorage.getItem('gym_theme') || 'light';
        applyAuthTheme(current);
        if (window.lucide) {
            lucide.createIcons();
        }
    });
</script>
</body>
</html>
