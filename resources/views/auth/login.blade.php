<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In | INVENTRA</title>
    <link rel="icon" type="image/png" href="{{ asset('images/inventra-logo.png') }}">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, Roboto, Helvetica, Arial, sans-serif;
        }

        :root {
            --bg: #080E1E;
            --surface: rgba(17, 27, 50, 0.88);
            --surface-subtle: rgba(255, 255, 255, 0.06);
            --primary: #2563EB;
            --primary-hover: #1D4ED8;
            --primary-soft: rgba(59, 130, 246, 0.18);
            --text-heading: #F8FAFC;
            --text-body: #E2E8F0;
            --text-muted: #94A3B8;
            --input-bg: rgba(11, 18, 36, 0.88);
            --input-border: rgba(148, 163, 184, 0.24);
            --input-text: #F8FAFC;
            --card-border: rgba(96, 165, 250, 0.22);
            --card-shadow: 0 26px 64px rgba(0, 0, 0, 0.55);
            --divider: rgba(148, 163, 184, 0.16);
        }

        .inv-logo-light {
            display: none !important;
        }

        .inv-logo-dark {
            display: block !important;
        }

        body {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background:
                radial-gradient(circle at 82% 16%, rgba(37, 99, 235, 0.28) 0%, transparent 42%),
                radial-gradient(circle at 18% 78%, rgba(37, 99, 235, 0.18) 0%, transparent 46%),
                linear-gradient(150deg, #070C1A 0%, #0D162C 52%, #080E1E 100%);
            color: var(--text-body);
            font-size: 15.5px;
            -webkit-font-smoothing: antialiased;
        }

        .auth-topbar {
            width: 100%;
            background: var(--surface);
            border-bottom: 1px solid var(--card-border);
            padding: 14px 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }

        .auth-topbar-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-shrink: 0;
        }

        .auth-back-btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 9px 15px;
            border-radius: 10px;
            border: 1px solid var(--input-border);
            background: var(--surface-subtle);
            color: var(--text-heading);
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            white-space: nowrap;
            transition: all 0.16s ease;
        }

        .auth-back-btn:hover {
            border-color: var(--primary);
            color: var(--primary);
        }

        .auth-theme-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 9px 15px;
            border-radius: 12px;
            border: 1px solid var(--input-border);
            background: var(--surface-subtle);
            color: var(--text-heading);
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.16s ease;
        }

        .auth-theme-btn:hover {
            border-color: var(--primary);
            color: var(--primary);
        }

        .auth-stage {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 36px 20px 56px;
        }

        .login-container {
            width: 100%;
            max-width: 440px;
            background: var(--surface);
            border: 1px solid var(--card-border);
            border-radius: 24px;
            padding: 38px 36px 32px;
            box-shadow: var(--card-shadow);
        }

        .login-brand-wrap {
            display: flex;
            justify-content: center;
            margin-bottom: 22px;
        }

        .login-heading {
            font-size: 28px;
            font-weight: 800;
            color: var(--text-heading);
            text-align: center;
            margin-bottom: 8px;
            letter-spacing: -0.02em;
        }

        .login-sub {
            font-size: 15px;
            color: var(--text-muted);
            text-align: center;
            margin-bottom: 26px;
        }

        .success {
            background: rgba(22, 163, 74, 0.1);
            border: 1px solid rgba(22, 163, 74, 0.3);
            color: #15803d;
            padding: 12px 14px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 18px;
        }

        html.dark .success {
            color: #86efac;
        }

        .error {
            background: rgba(220, 38, 38, 0.08);
            border: 1px solid rgba(220, 38, 38, 0.28);
            color: #dc2626;
            padding: 12px 14px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 18px;
        }

        html.dark .error {
            color: #fca5a5;
        }

        .form-group {
            margin-bottom: 18px;
        }

        label {
            display: block;
            margin-bottom: 6px;
            font-size: 13px;
            font-weight: 700;
            color: var(--text-heading);
        }

        .input-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }

        input {
            width: 100%;
            padding: 13px 15px;
            border: 1px solid var(--input-border);
            border-radius: 12px;
            background: var(--input-bg);
            color: var(--input-text);
            font-size: 14.5px;
            outline: none;
            transition: border-color 0.16s ease, box-shadow 0.16s ease;
        }

        input.has-toggle {
            padding-right: 46px;
        }

        input.is-invalid {
            border-color: #ef4444;
        }

        input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.16);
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
            border-radius: 8px;
        }

        .toggle-pw-btn:hover {
            color: var(--text-heading);
        }

        .field-error {
            color: #dc2626;
            font-size: 12px;
            margin-top: 5px;
            font-weight: 600;
        }

        html.dark .field-error {
            color: #f87171;
        }

        .login-button {
            width: 100%;
            padding: 13px 18px;
            margin-top: 6px;
            background: var(--primary);
            border: none;
            border-radius: 12px;
            color: #FFFFFF;
            font-weight: 700;
            cursor: pointer;
            font-size: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 8px 20px rgba(37, 99, 235, 0.25);
            transition: background 0.16s ease, transform 0.16s ease;
        }

        .login-button:hover:not(:disabled) {
            background: var(--primary-hover);
            transform: translateY(-1px);
        }

        .login-button:disabled {
            opacity: 0.72;
            cursor: not-allowed;
        }

        .meta-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 16px;
            font-size: 13px;
            color: var(--text-muted);
        }

        .meta-row a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 700;
        }

        .meta-row a:hover {
            text-decoration: underline;
        }

        .role-note {
            margin-top: 22px;
            padding-top: 18px;
            border-top: 1px solid var(--divider);
            font-size: 12.5px;
            color: var(--text-muted);
            line-height: 1.6;
        }

        .role-note strong {
            color: var(--text-heading);
        }

        .setup-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-top: 10px;
            color: var(--primary);
            font-weight: 700;
            text-decoration: none;
        }

        .setup-link:hover {
            text-decoration: underline;
        }

        .footer {
            margin-top: 20px;
            text-align: center;
            font-size: 12px;
            color: var(--text-muted);
        }

        @media (max-width: 520px) {
            .auth-topbar {
                padding: 12px 16px;
            }
            .login-container {
                padding: 28px 22px 24px;
            }
        }
    </style>
</head>
<body>

<header class="auth-topbar">
    <a href="{{ route('home') }}" style="text-decoration: none; display: inline-flex; align-items: center;" aria-label="INVENTRA Home">
        <x-inventra-logo size="sm" :showTagline="true" />
    </a>

    <div class="auth-topbar-actions">
        <a href="{{ route('home') }}" class="auth-back-btn">
            <i data-lucide="arrow-left" style="width: 15px; height: 15px;"></i>
            <span>Back to home</span>
        </a>
    </div>
</header>

<main class="auth-stage">
    <div class="login-container">
        <div class="login-brand-wrap">
            <x-inventra-logo size="md" :showTagline="true" />
        </div>

        <h1 class="login-heading">Sign In</h1>
        <p class="login-sub">Access your INVENTRA inventory workspace.</p>

        @if(session('success'))
            <div class="success">{{ session('success') }}</div>
        @endif

        @if(session('status'))
            <div class="success">{{ session('status') }}</div>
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
                    placeholder="name@inventra.com"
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

        <div class="meta-row">
            <span>Automatic role routing</span>
            <a href="{{ route('password.request') }}">Forgot Password?</a>
        </div>

        <div class="role-note">
            <div>Your role (<strong>Admin</strong>, <strong>Inventory Staff</strong>, or <strong>Procurement Officer</strong>) is detected automatically upon sign-in.</div>
            @if(!($hasAdmin ?? true))
                <a href="{{ route('register') }}" id="register-link" class="setup-link">
                    <i data-lucide="shield-check" style="width: 15px; height: 15px;"></i>
                    <span>First Admin Setup (Sign Up)</span>
                </a>
            @else
                <div style="margin-top: 12px; display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap;">
                    <span>Don't have an account?</span>
                    <a href="{{ route('register') }}" id="register-link" class="setup-link" style="margin-top: 0;">
                        <i data-lucide="user-plus" style="width: 15px; height: 15px;"></i>
                        <span>Sign Up</span>
                    </a>
                </div>
            @endif
        </div>

        <div class="footer">
            INVENTRA: Gym Supplement Inventory Management System
        </div>
    </div>
</main>

<script src="https://unpkg.com/lucide@latest"></script>
<script>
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

    document.addEventListener('DOMContentLoaded', function () {
        if (window.lucide) lucide.createIcons();

        const loginForm = document.getElementById('loginForm');
        const submitBtn = document.getElementById('loginSubmitBtn');
        const btnLabel = document.getElementById('loginBtnLabel');
        if (loginForm && submitBtn && btnLabel) {
            loginForm.addEventListener('submit', function () {
                submitBtn.disabled = true;
                btnLabel.textContent = 'Signing in...';
            });
        }
    });
</script>
</body>
</html>
