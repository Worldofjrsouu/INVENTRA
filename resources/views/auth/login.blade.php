<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | INVENTRA</title>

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
            --bg-gradient: linear-gradient(135deg, #e2e8f0 0%, #eff6ff 50%, #f1f5f9 100%);
            --card-bg: #ffffff;
            --text-heading: #0f172a;
            --text-body: #334155;
            --text-muted: #64748b;
            --input-bg: #f8fafc;
            --input-border: #cbd5e1;
            --input-text: #0f172a;
            --card-border: rgba(15, 23, 42, 0.08);
            --card-shadow: 0 24px 60px rgba(15, 23, 42, 0.10);
            --footer-border: #e2e8f0;
            --notice-bg: rgba(37, 99, 235, 0.06);
            --notice-border: rgba(37, 99, 235, 0.22);
        }

        html.dark, body.dark-mode {
            --bg-gradient: linear-gradient(135deg, #020617 0%, #0b1120 55%, #030712 100%);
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
            --notice-bg: rgba(59, 130, 246, 0.12);
            --notice-border: rgba(59, 130, 246, 0.28);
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

        .login-container {
            width: 100%;
            max-width: 450px;
            background: var(--card-bg);
            padding: 38px;
            border-radius: 20px;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--card-border);
            transition: background 0.25s ease, border-color 0.25s ease, box-shadow 0.25s ease;
        }

        .brand {
            text-align: center;
            margin-bottom: 22px;
        }

        .brand-icon {
            width: 62px;
            height: 62px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 14px;
            border-radius: 16px;
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: white;
            box-shadow: 0 10px 24px rgba(37, 99, 235, 0.28);
        }

        .brand h2 {
            font-size: 23px;
            font-weight: 800;
            color: var(--text-heading);
            letter-spacing: 0.4px;
            margin-bottom: 4px;
        }

        .brand h2 span {
            color: #3b82f6;
        }

        .subtitle {
            color: var(--text-muted);
            font-size: 14px;
        }

        .welcome {
            margin-bottom: 18px;
            text-align: center;
        }

        .welcome h3 {
            font-size: 19px;
            font-weight: 700;
            color: var(--text-heading);
            margin-bottom: 4px;
        }

        .welcome p {
            font-size: 14px;
            color: var(--text-muted);
        }

        .auth-notice {
            background: var(--notice-bg);
            border: 1px solid var(--notice-border);
            border-radius: 10px;
            padding: 11px 14px;
            font-size: 12.5px;
            color: var(--text-body);
            line-height: 1.5;
            margin-bottom: 18px;
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }

        .form-group {
            margin-bottom: 16px;
        }

        label {
            display: block;
            margin-bottom: 7px;
            font-weight: 600;
            font-size: 14px;
            color: var(--text-heading);
        }

        .input-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }

        input {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid var(--input-border);
            border-radius: 10px;
            background: var(--input-bg);
            color: var(--input-text);
            font-size: 15px;
            outline: none;
            transition: 0.2s ease;
        }

        input.has-toggle {
            padding-right: 44px;
        }

        input.is-invalid {
            border-color: #ef4444;
        }

        input::placeholder {
            color: var(--text-muted);
        }

        input:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.16);
        }

        .toggle-pw-btn {
            position: absolute;
            right: 10px;
            background: transparent;
            border: none;
            color: var(--text-muted);
            cursor: pointer;
            padding: 6px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 6px;
        }

        .toggle-pw-btn:hover {
            color: #2563eb;
        }

        .field-error {
            color: #dc2626;
            font-size: 12.5px;
            margin-top: 5px;
            font-weight: 500;
        }

        .login-button {
            width: 100%;
            padding: 13px 16px;
            margin-top: 6px;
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

        .login-button:hover:not(:disabled) {
            background: linear-gradient(135deg, #1d4ed8, #1e40af);
            transform: translateY(-1px);
            box-shadow: 0 8px 20px rgba(37, 99, 235, 0.35);
        }

        .login-button:disabled {
            opacity: 0.72;
            cursor: not-allowed;
        }

        .links {
            text-align: center;
            margin-top: 20px;
            font-size: 13px;
            line-height: 1.9;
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
            margin-bottom: 16px;
            font-size: 13px;
            line-height: 1.5;
        }

        .success {
            background: #ecfdf5;
            color: #047857;
            border: 1px solid #a7f3d0;
            padding: 12px 14px;
            border-radius: 10px;
            margin-bottom: 16px;
            font-size: 13px;
            line-height: 1.5;
        }

        .footer {
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px solid var(--footer-border);
            text-align: center;
            color: var(--text-muted);
            font-size: 11px;
        }

        @media (max-width: 480px) {
            body { padding: 16px 10px !important; }
            .login-container { padding: 24px 16px !important; border-radius: 14px !important; }
            .auth-theme-toggle { top: 10px !important; right: 12px !important; }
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

<div class="login-container">

    <div class="brand">
        <div class="brand-icon">
            <i data-lucide="dumbbell" style="width: 30px; height: 30px;"></i>
        </div>
        <x-inventra-logo size="lg" :showTagline="true" />
    </div>

    <div class="welcome">
        <h3>Welcome Back</h3>
        <p>Sign in with your account credentials to access your workspace.</p>
    </div>

    <div class="auth-notice">
        <i data-lucide="shield-check" style="width: 17px; height: 17px; color: #2563eb; flex-shrink: 0; margin-top: 1px;"></i>
        <span>Your role (Admin, Staff, or Procurement Officer) is detected automatically upon sign-in.</span>
    </div>

    @if(session('success'))
        <div class="success">
            ✓ {{ session('success') }}
        </div>
    @endif

    @if(session('status'))
        <div class="success">
            ✓ {{ session('status') }}
        </div>
    @endif

    @if(isset($errors) && $errors->any())
        <div class="error">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <form action="{{ route('login.authenticate') }}" method="POST" id="loginForm">
        @csrf

        <div class="form-group">
            <label for="email">Email Address</label>
            <input
                type="email"
                id="email"
                name="email"
                value="{{ old('email') }}"
                placeholder="you@example.com"
                autocomplete="email"
                class="{{ (isset($errors) && $errors->has('email')) ? 'is-invalid' : '' }}"
                required
            >
            @if(isset($errors) && $errors->has('email'))
                <div class="field-error">{{ $errors->first('email') }}</div>
            @endif
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <div class="input-wrap">
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Enter your password"
                    autocomplete="current-password"
                    class="has-toggle {{ (isset($errors) && $errors->has('password')) ? 'is-invalid' : '' }}"
                    required
                >
                <button type="button" class="toggle-pw-btn" onclick="togglePasswordVisibility('password', this)" aria-label="Show or hide password">
                    <i data-lucide="eye" style="width: 18px; height: 18px;"></i>
                </button>
            </div>
            @if(isset($errors) && $errors->has('password'))
                <div class="field-error">{{ $errors->first('password') }}</div>
            @endif
        </div>

        <button type="submit" class="login-button" id="loginSubmitBtn">
            <span id="loginBtnLabel">Sign In</span>
            <i data-lucide="arrow-right" style="width: 16px; height: 16px;"></i>
        </button>
    </form>

    <div class="links">
        <a href="{{ route('password.request') }}">Forgot Password?</a>
        <div style="margin-top: 12px; padding-top: 12px; border-top: 1px dashed var(--input-border);">
            @if(!($hasAdmin ?? true))
                <span style="display: block; margin-bottom: 6px; font-weight: 500;">Initial System Setup</span>
                <a href="{{ route('register') }}" id="register-link" style="display: inline-flex; align-items: center; gap: 5px; font-size: 13px;">
                    <i data-lucide="shield-check" style="width: 14px; height: 14px;"></i> First Admin Setup
                </a>
            @else
                <span style="display: block; font-size: 12.5px; color: var(--text-muted);">
                    Need an account? Contact your system Administrator.
                </span>
            @endif
        </div>
    </div>

    <div class="footer">
        INVENTRA: Gym Supplement Inventory Management System
    </div>

</div>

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

    function togglePasswordVisibility(inputId, btn) {
        const input = document.getElementById(inputId);
        if (!input) return;
        const isHidden = input.type === 'password';
        input.type = isHidden ? 'text' : 'password';
        const icon = btn.querySelector('i');
        if (icon) {
            icon.setAttribute('data-lucide', isHidden ? 'eye-off' : 'eye');
            if (window.lucide) lucide.createIcons();
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        const current = localStorage.getItem('gym_theme') || 'light';
        applyAuthTheme(current);
        if (window.lucide) {
            lucide.createIcons();
        }

        const loginForm = document.getElementById('loginForm');
        const submitBtn = document.getElementById('loginSubmitBtn');
        const btnLabel = document.getElementById('loginBtnLabel');
        if (loginForm && submitBtn && btnLabel) {
            loginForm.addEventListener('submit', function() {
                submitBtn.disabled = true;
                btnLabel.textContent = 'Signing in...';
            });
        }
    });
</script>
</body>
</html>
