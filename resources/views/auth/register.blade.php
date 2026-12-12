<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | INVENTRA</title>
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
            --bg-gradient: #F4F7FC;
            --card-bg: #ffffff;
            --text-heading: #0f172a;
            --text-body: #334155;
            --text-muted: #64748b;
            --input-bg: #f8fafd;
            --input-border: #d6e0ee;
            --input-text: #0f172a;
            --card-border: #e6edf6;
            --card-shadow: 0 20px 50px rgba(15, 23, 42, 0.07);
            --footer-border: #e6edf6;
            --tab-bg: #f1f5f9;
        }

        html.dark, body.dark-mode {
            --bg-gradient: radial-gradient(circle at 82% 16%, rgba(37, 99, 235, 0.34) 0%, transparent 42%), linear-gradient(150deg, #070C1A 0%, #0D162C 52%, #080E1E 100%);
            --card-bg: rgba(17, 27, 50, 0.84);
            --text-heading: #f8fafc;
            --text-body: #e2e8f0;
            --text-muted: #94a3b8;
            --input-bg: rgba(11, 18, 36, 0.85);
            --input-border: rgba(148, 163, 184, 0.24);
            --input-text: #f8fafc;
            --card-border: rgba(96, 165, 250, 0.24);
            --card-shadow: 0 26px 64px rgba(0, 0, 0, 0.55);
            --footer-border: rgba(148, 163, 184, 0.16);
            --tab-bg: #162033;
        }

        html.dark .inv-logo-light,
        body.dark-mode .inv-logo-light {
            display: none !important;
        }

        html.dark .inv-logo-dark,
        body.dark-mode .inv-logo-dark {
            display: block !important;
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

        .register-container {
            width: 100%;
            max-width: 490px;
            background: var(--card-bg);
            padding: 38px;
            border-radius: 20px;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--card-border);
            transition: background 0.25s ease, border-color 0.25s ease, box-shadow 0.25s ease;
        }

        .brand {
            text-align: center;
            margin-bottom: 20px;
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
            font-size: 13.5px;
            color: var(--text-muted);
        }

        /* ACCOUNT TYPE SWITCHER */
        .role-tabs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            background: var(--tab-bg);
            padding: 5px;
            border-radius: 12px;
            margin-bottom: 16px;
        }

        .role-tab-btn {
            border: none;
            background: transparent;
            color: var(--text-muted);
            padding: 10px 12px;
            border-radius: 9px;
            font-size: 13.5px;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            transition: all 0.2s ease;
        }

        .role-tab-btn.active {
            background: #2563eb;
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25);
        }

        .staff-notice {
            background: rgba(37, 99, 235, 0.06);
            border: 1px solid rgba(37, 99, 235, 0.25);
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

        .admin-notice {
            background: rgba(245, 158, 11, 0.08);
            border: 1px solid rgba(245, 158, 11, 0.35);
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
            margin-bottom: 15px;
        }

        label {
            display: block;
            margin-bottom: 6px;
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

        .register-button {
            width: 100%;
            padding: 13px 16px;
            margin-top: 8px;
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

        .register-button:hover:not(:disabled) {
            background: linear-gradient(135deg, #1d4ed8, #1e40af);
            transform: translateY(-1px);
            box-shadow: 0 8px 20px rgba(37, 99, 235, 0.35);
        }

        .register-button:disabled {
            opacity: 0.72;
            cursor: not-allowed;
        }

        .links {
            text-align: center;
            margin-top: 18px;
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
            .register-container { padding: 24px 16px !important; border-radius: 14px !important; }
            .auth-theme-toggle { top: 10px !important; right: 12px !important; }
        }
    </style>
</head>

<body>

@php
    $hasAdmin = $hasAdmin ?? false;
@endphp

<div class="auth-theme-toggle">
    <button type="button" class="auth-theme-btn" onclick="toggleAuthTheme()" id="authThemeBtn" title="Switch White / Dark Mode">
        <i data-lucide="moon" id="authThemeIcon" style="width: 16px; height: 16px;"></i>
        <span id="authThemeText">Dark Mode</span>
    </button>
</div>

<div class="register-container">

    <div class="brand" style="display:flex; flex-direction:column; align-items:center; gap:6px; margin-bottom:22px;">
        <x-inventra-logo size="md" :showTagline="true" />
        <p class="subtitle" style="margin-top:4px;">Gym Supplement Inventory Management System</p>
    </div>

    <div class="welcome">
        <h3 id="registerHeading">{{ $hasAdmin ? 'Public Registration Disabled' : 'First Admin Setup' }}</h3>
        <p id="registerSubheading">
            @if($hasAdmin)
                All Admin, Inventory Staff, and Procurement Officer accounts are created by an Administrator through User Account Management.
            @else
                No Administrator exists yet. Create the initial Admin account to initialize INVENTRA.
            @endif
        </p>
    </div>

    @if($hasAdmin)
        <div class="admin-notice" style="display: flex;">
            <i data-lucide="shield-check" style="width: 17px; height: 17px; color: #2563eb; flex-shrink: 0; margin-top: 1px;"></i>
            <div>
                <strong>Admin-Managed Accounts:</strong> Public self-registration for employee accounts is disabled. Please sign in or contact your system Administrator to have your account created.
            </div>
        </div>

        <a href="{{ route('login') }}" class="register-button" style="text-decoration: none;">
            <span>Proceed to Sign In</span>
            <i data-lucide="arrow-right" style="width: 16px; height: 16px;"></i>
        </a>
    @else
        <div class="admin-notice" style="display: flex;">
            <i data-lucide="key-round" style="width: 17px; height: 17px; color: #d97706; flex-shrink: 0; margin-top: 1px;"></i>
            <div>
                <strong>First Admin Setup:</strong> No Administrator account exists yet. Create the initial Admin account below. Once created, public registration is automatically disabled and all accounts are managed inside User Account Management.
            </div>
        </div>

        @if(isset($errors) && $errors->any())
            <div class="error">
                @foreach($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form action="{{ route('register.store') }}" method="POST" id="registerForm">
            @csrf
            <input type="hidden" name="account_type" id="accountTypeInput" value="admin">

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                <div class="form-group">
                    <label for="first_name">First Name *</label>
                    <input
                        type="text"
                        id="first_name"
                        name="first_name"
                        value="{{ old('first_name') }}"
                        placeholder="First name"
                        autocomplete="given-name"
                        class="{{ (isset($errors) && $errors->has('first_name')) ? 'is-invalid' : '' }}"
                        required
                    >
                    @if(isset($errors) && $errors->has('first_name'))
                        <div class="field-error">{{ $errors->first('first_name') }}</div>
                    @endif
                </div>

                <div class="form-group">
                    <label for="middle_name">Middle Name (Optional)</label>
                    <input
                        type="text"
                        id="middle_name"
                        name="middle_name"
                        value="{{ old('middle_name') }}"
                        placeholder="Middle name"
                        autocomplete="additional-name"
                        class="{{ (isset($errors) && $errors->has('middle_name')) ? 'is-invalid' : '' }}"
                    >
                    @if(isset($errors) && $errors->has('middle_name'))
                        <div class="field-error">{{ $errors->first('middle_name') }}</div>
                    @endif
                </div>
            </div>

            <div style="display:grid; grid-template-columns:2fr 1fr; gap:12px;">
                <div class="form-group">
                    <label for="last_name">Last Name *</label>
                    <input
                        type="text"
                        id="last_name"
                        name="last_name"
                        value="{{ old('last_name') }}"
                        placeholder="Last name"
                        autocomplete="family-name"
                        class="{{ (isset($errors) && $errors->has('last_name')) ? 'is-invalid' : '' }}"
                        required
                    >
                    @if(isset($errors) && $errors->has('last_name'))
                        <div class="field-error">{{ $errors->first('last_name') }}</div>
                    @endif
                </div>

                <div class="form-group">
                    <label for="name_suffix">Suffix (Optional)</label>
                    <select
                        id="name_suffix"
                        name="name_suffix"
                        class="{{ (isset($errors) && $errors->has('name_suffix')) ? 'is-invalid' : '' }}"
                        style="width:100%; padding:12px 12px; border:1px solid var(--input-border); border-radius:10px; font-size:15px; background:var(--input-bg); color:var(--input-text);"
                    >
                        <option value="">None</option>
                        @foreach(['Jr.', 'Sr.', 'II', 'III', 'IV'] as $suffix)
                            <option value="{{ $suffix }}" {{ old('name_suffix') === $suffix ? 'selected' : '' }}>{{ $suffix }}</option>
                        @endforeach
                    </select>
                    @if(isset($errors) && $errors->has('name_suffix'))
                        <div class="field-error">{{ $errors->first('name_suffix') }}</div>
                    @endif
                </div>
            </div>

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
                        placeholder="Minimum 8 characters"
                        autocomplete="new-password"
                        minlength="8"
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

            <div class="form-group">
                <label for="password_confirmation">Confirm Password</label>
                <div class="input-wrap">
                    <input
                        type="password"
                        id="password_confirmation"
                        name="password_confirmation"
                        placeholder="Re-enter password"
                        autocomplete="new-password"
                        minlength="8"
                        class="has-toggle"
                        required
                    >
                    <button type="button" class="toggle-pw-btn" onclick="togglePasswordVisibility('password_confirmation', this)" aria-label="Show or hide confirm password">
                        <i data-lucide="eye" style="width: 18px; height: 18px;"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="register-button" id="registerSubmitBtn">
                <span id="registerBtnLabel">Create Initial Admin Account</span>
                <i data-lucide="arrow-right" style="width: 16px; height: 16px;"></i>
            </button>
        </form>
    @endif

    <div class="links">
        Already have an account?
        <div style="display: flex; justify-content: center; align-items: center; gap: 10px; margin-top: 6px;">
            <a href="{{ route('login') }}">Sign In</a>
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
        const current = localStorage.getItem('gym_theme') || 'dark';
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

    const requiresAdminCode = {{ $hasAdmin ? 'true' : 'false' }};

    function selectAccountType(type) {
        const isAdmin = type === 'admin';
        document.getElementById('accountTypeInput').value = isAdmin ? 'admin' : 'staff';

        document.getElementById('tabStaffBtn').classList.toggle('active', !isAdmin);
        document.getElementById('tabAdminBtn').classList.toggle('active', isAdmin);

        document.getElementById('staffNoticeBox').style.display = isAdmin ? 'none' : 'flex';
        document.getElementById('adminNoticeBox').style.display = isAdmin ? 'flex' : 'none';

        const codeGroup = document.getElementById('adminCodeGroup');
        const codeInput = document.getElementById('admin_authorization_code');
        const showCode = isAdmin && requiresAdminCode;
        codeGroup.style.display = showCode ? 'block' : 'none';
        codeInput.disabled = !showCode;
        codeInput.required = showCode;

        document.getElementById('registerHeading').textContent = isAdmin
            ? (requiresAdminCode ? 'Create Admin Account' : 'First Admin Setup')
            : 'Create Staff Account';
        document.getElementById('registerSubheading').textContent = isAdmin
            ? (requiresAdminCode
                ? 'Requires a single-use, 15-minute authorization code from an existing Admin.'
                : 'No Administrator exists yet. Create the initial Admin account without an authorization code.')
            : 'Set up your credentials for daily supplement inventory operations.';
        document.getElementById('registerBtnLabel').textContent = isAdmin ? 'Create Admin Account' : 'Create Staff Account';
    }

    document.addEventListener('DOMContentLoaded', function() {
        const current = localStorage.getItem('gym_theme') || 'dark';
        applyAuthTheme(current);
        if (window.lucide) {
            lucide.createIcons();
        }

        const registerForm = document.getElementById('registerForm');
        const submitBtn = document.getElementById('registerSubmitBtn');
        const btnLabel = document.getElementById('registerBtnLabel');
        if (registerForm && submitBtn && btnLabel) {
            registerForm.addEventListener('submit', function() {
                submitBtn.disabled = true;
                btnLabel.textContent = 'Creating account...';
            });
        }
    });
</script>
</body>
</html>
