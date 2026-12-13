<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up | INVENTRA</title>
    <link rel="icon" type="image/png" href="{{ asset('images/inventra-logo.png') }}">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', 'Segoe UI', -apple-system, BlinkMacSystemFont, Roboto, Arial, sans-serif;
        }

        :root {
            --bg: #080E1E;
            --surface: #0F172A;
            --surface-subtle: #162033;
            --primary: #2563EB;
            --primary-hover: #1D4ED8;
            --text-heading: #F8FAFC;
            --text-body: #E2E8F0;
            --text-muted: #94A3B8;
            --input-bg: #0B1222;
            --input-border: rgba(148, 163, 184, 0.24);
            --input-text: #F8FAFC;
            --card-border: rgba(148, 163, 184, 0.18);
            --card-shadow: 0 24px 60px rgba(0, 0, 0, 0.52);
            --divider: rgba(148, 163, 184, 0.16);
        }

        .inv-logo-light { display: none !important; }
        .inv-logo-dark { display: block !important; }

        body {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background:
                radial-gradient(circle at 82% 14%, rgba(37, 99, 235, 0.24) 0%, transparent 42%),
                radial-gradient(circle at 16% 80%, rgba(37, 99, 235, 0.14) 0%, transparent 46%),
                linear-gradient(155deg, #070C1A 0%, #0D162C 52%, #080E1E 100%);
            color: var(--text-body);
            font-size: 15px;
            -webkit-font-smoothing: antialiased;
        }

        .auth-topbar {
            width: 100%;
            padding: 18px 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }

        .auth-back-btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 9px 15px;
            border-radius: 10px;
            border: 1px solid var(--input-border);
            background: rgba(15, 23, 42, 0.72);
            color: var(--text-heading);
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            white-space: nowrap;
            transition: border-color 0.16s ease, color 0.16s ease;
        }

        .auth-back-btn:hover {
            border-color: var(--primary);
            color: #60A5FA;
        }

        .auth-stage {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 12px 18px 44px;
        }

        .register-container {
            width: 100%;
            max-width: 580px;
            background: var(--surface);
            border: 1px solid var(--card-border);
            border-radius: 18px;
            padding: 34px 34px 28px;
            box-shadow: var(--card-shadow);
        }

        .welcome {
            margin-bottom: 22px;
        }

        .welcome h1 {
            font-size: 24px;
            font-weight: 800;
            color: var(--text-heading);
            letter-spacing: -0.02em;
            margin-bottom: 5px;
        }

        .welcome p {
            font-size: 14px;
            color: var(--text-muted);
            line-height: 1.5;
        }

        .preview-banner {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 10px 14px;
            margin-bottom: 18px;
            border-radius: 10px;
            background: rgba(217, 119, 6, 0.14);
            border: 1px solid rgba(217, 119, 6, 0.45);
            color: #F59E0B;
            font-size: 12.5px;
            font-weight: 800;
            letter-spacing: 0.04em;
            text-align: center;
        }

        .admin-notice {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 11px 14px;
            margin-bottom: 18px;
            border-radius: 10px;
            background: rgba(37, 99, 235, 0.12);
            border: 1px solid rgba(59, 130, 246, 0.30);
            color: #CBD5E1;
            font-size: 13px;
            line-height: 1.5;
        }

        .admin-notice strong {
            color: #F8FAFC;
        }

        .error {
            background: rgba(220, 38, 38, 0.12);
            border: 1px solid rgba(248, 113, 113, 0.35);
            color: #FCA5A5;
            padding: 12px 14px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 18px;
        }

        .error p + p {
            margin-top: 4px;
        }

        .grid-3 {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
        }

        .grid-2 {
            display: grid;
            grid-template-columns: minmax(0, 1.5fr) minmax(0, 1fr);
            gap: 12px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        label {
            display: block;
            margin-bottom: 6px;
            font-size: 13px;
            font-weight: 600;
            color: var(--text-heading);
        }

        label .opt {
            font-weight: 500;
            color: var(--text-muted);
        }

        .input-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }

        input,
        select {
            width: 100%;
            padding: 11px 13px;
            border: 1px solid var(--input-border);
            border-radius: 10px;
            background: var(--input-bg);
            color: var(--input-text);
            font-size: 14.5px;
            outline: none;
            transition: border-color 0.16s ease, box-shadow 0.16s ease;
        }

        select option {
            background: #0F172A;
            color: #F8FAFC;
        }

        input.has-toggle {
            padding-right: 44px;
        }

        input.is-invalid,
        select.is-invalid {
            border-color: #EF4444;
        }

        input:focus,
        select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.22);
        }

        .toggle-pw-btn {
            position: absolute;
            right: 8px;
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

        .field-hint {
            margin-top: 5px;
            font-size: 12px;
            color: var(--text-muted);
        }

        .field-error {
            color: #F87171;
            font-size: 12px;
            margin-top: 5px;
            font-weight: 600;
        }

        .register-button {
            width: 100%;
            padding: 13px 18px;
            margin-top: 6px;
            background: var(--primary);
            border: none;
            border-radius: 10px;
            color: #FFFFFF;
            font-weight: 700;
            cursor: pointer;
            font-size: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: background 0.16s ease;
        }

        .register-button:hover:not(:disabled) {
            background: var(--primary-hover);
        }

        .register-button:disabled {
            opacity: 0.65;
            cursor: not-allowed;
        }

        .links {
            margin-top: 18px;
            padding-top: 16px;
            border-top: 1px solid var(--divider);
            text-align: center;
            font-size: 13.5px;
            color: var(--text-muted);
        }

        .links a {
            color: #60A5FA;
            font-weight: 700;
            text-decoration: none;
            margin-left: 4px;
        }

        .links a:hover {
            text-decoration: underline;
        }

        @media (max-width: 600px) {
            .auth-topbar {
                padding: 14px 16px;
            }
            .register-container {
                padding: 24px 18px 22px;
            }
            .grid-3,
            .grid-2 {
                grid-template-columns: 1fr;
                gap: 0;
            }
        }
    </style>
</head>
<body>

@php
    $hasAdmin = $hasAdmin ?? false;
    $isPreview = $isPreview ?? false;
    $initialType = ($isPreview || !$hasAdmin)
        ? 'admin'
        : (in_array(old('account_type'), ['staff', 'procurement', 'admin'], true) ? old('account_type') : 'staff');
@endphp

<header class="auth-topbar">
    <a href="{{ route('home') }}" style="text-decoration: none; display: inline-flex; align-items: center;" aria-label="INVENTRA Home">
        <x-inventra-logo size="sm" :showTagline="true" />
    </a>

    <a href="{{ route('home') }}" class="auth-back-btn">
        <i data-lucide="arrow-left" style="width: 15px; height: 15px;"></i>
        <span>Back to home</span>
    </a>
</header>

<main class="auth-stage">
    <div class="register-container">

        @if($isPreview)
            <div role="status" class="preview-banner">
                <i data-lucide="eye" style="width: 16px; height: 16px; flex-shrink: 0;"></i>
                <span>DEMONSTRATION PREVIEW — NO ACCOUNT WILL BE CREATED.</span>
            </div>
        @endif

        <div class="welcome">
            <h1 id="registerHeading">{{ ($isPreview || !$hasAdmin) ? 'First Admin Setup' : 'Create your account' }}</h1>
            <p id="registerSubheading">
                @if($isPreview || !$hasAdmin)
                    No Administrator exists yet. Create the initial Admin account to initialize INVENTRA.
                @else
                    An Administrator will review and activate Staff and Procurement accounts.
                @endif
            </p>
        </div>

        @if(!$hasAdmin || $isPreview)
            <div class="admin-notice">
                <i data-lucide="key-round" style="width: 17px; height: 17px; color: #F59E0B; flex-shrink: 0; margin-top: 2px;"></i>
                <div>
                    <strong>First Admin Setup:</strong> No Administrator account exists yet. Create the initial Admin account below without an authorization code.
                </div>
            </div>
        @endif

        @if(isset($errors) && $errors->any())
            <div class="error">
                @foreach($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        @if($isPreview)
            <form action="javascript:void(0)" method="GET" onsubmit="return false;" id="registerForm" novalidate>
        @else
            <form action="{{ route('register.store') }}" method="POST" id="registerForm">
                @csrf
        @endif

            <div class="grid-3">
                <div class="form-group">
                    <label for="first_name">First name *</label>
                    <input
                        type="text"
                        id="first_name"
                        name="first_name"
                        value="{{ old('first_name') }}"
                        placeholder="Juan"
                        autocomplete="given-name"
                        class="{{ (isset($errors) && $errors->has('first_name')) ? 'is-invalid' : '' }}"
                        required
                    >
                    @if(isset($errors) && $errors->has('first_name'))
                        <div class="field-error">{{ $errors->first('first_name') }}</div>
                    @endif
                </div>

                <div class="form-group">
                    <label for="middle_name">Middle name <span class="opt">(optional)</span></label>
                    <input
                        type="text"
                        id="middle_name"
                        name="middle_name"
                        value="{{ old('middle_name') }}"
                        placeholder="Santos"
                        autocomplete="additional-name"
                        class="{{ (isset($errors) && $errors->has('middle_name')) ? 'is-invalid' : '' }}"
                    >
                    @if(isset($errors) && $errors->has('middle_name'))
                        <div class="field-error">{{ $errors->first('middle_name') }}</div>
                    @endif
                </div>

                <div class="form-group">
                    <label for="last_name">Last name *</label>
                    <input
                        type="text"
                        id="last_name"
                        name="last_name"
                        value="{{ old('last_name') }}"
                        placeholder="Dela Cruz"
                        autocomplete="family-name"
                        class="{{ (isset($errors) && $errors->has('last_name')) ? 'is-invalid' : '' }}"
                        required
                    >
                    @if(isset($errors) && $errors->has('last_name'))
                        <div class="field-error">{{ $errors->first('last_name') }}</div>
                    @endif
                </div>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label for="email">Email address *</label>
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
                    <label for="name_suffix">Suffix <span class="opt">(optional)</span></label>
                    <select
                        id="name_suffix"
                        name="name_suffix"
                        class="{{ (isset($errors) && $errors->has('name_suffix')) ? 'is-invalid' : '' }}"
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

            @if($hasAdmin && !$isPreview)
                <div class="form-group">
                    <label for="accountTypeSelect">Account role *</label>
                    <select
                        id="accountTypeSelect"
                        name="account_type"
                        onchange="handleRoleSelection(this.value)"
                        class="{{ (isset($errors) && $errors->has('account_type')) ? 'is-invalid' : '' }}"
                        required
                    >
                        <option value="staff" {{ $initialType === 'staff' ? 'selected' : '' }}>Staff (Inventory Staff — requires Admin activation)</option>
                        <option value="procurement" {{ $initialType === 'procurement' ? 'selected' : '' }}>Procurement (Procurement Officer — requires Admin activation)</option>
                        <option value="admin" {{ $initialType === 'admin' ? 'selected' : '' }}>Administrator (Requires 15-minute Authorization Code)</option>
                    </select>
                    <div class="field-hint" id="roleHintText">
                        @if($initialType === 'admin')
                            Administrator accounts require a single-use, 15-minute authorization code from an existing Admin.
                        @else
                            Newly registered Staff and Procurement accounts start as inactive until activated by an Administrator.
                        @endif
                    </div>
                    @if(isset($errors) && $errors->has('account_type'))
                        <div class="field-error">{{ $errors->first('account_type') }}</div>
                    @endif
                </div>

                <div class="form-group" id="adminCodeGroup" style="display: {{ $initialType === 'admin' ? 'block' : 'none' }};">
                    <label for="admin_authorization_code">Admin Registration Authorization Code *</label>
                    <input
                        type="text"
                        id="admin_authorization_code"
                        name="admin_authorization_code"
                        value="{{ old('admin_authorization_code') }}"
                        placeholder="Enter 15-minute single-use code"
                        autocomplete="off"
                        class="{{ (isset($errors) && $errors->has('admin_authorization_code')) ? 'is-invalid' : '' }}"
                        {{ $initialType === 'admin' ? 'required' : 'disabled' }}
                    >
                    @if(isset($errors) && $errors->has('admin_authorization_code'))
                        <div class="field-error">{{ $errors->first('admin_authorization_code') }}</div>
                    @endif
                </div>
            @else
                <input type="hidden" name="account_type" value="admin">
            @endif

            <div class="form-group">
                <label for="password">Password *</label>
                <div class="input-wrap">
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Create a password"
                        autocomplete="new-password"
                        minlength="8"
                        class="has-toggle {{ (isset($errors) && $errors->has('password')) ? 'is-invalid' : '' }}"
                        required
                    >
                    <button type="button" class="toggle-pw-btn" onclick="togglePasswordVisibility('password', this)" aria-label="Show or hide password">
                        <i data-lucide="eye" style="width: 18px; height: 18px;"></i>
                    </button>
                </div>
                <div class="field-hint">Use 8 or more characters.</div>
                @if(isset($errors) && $errors->has('password'))
                    <div class="field-error">{{ $errors->first('password') }}</div>
                @endif
            </div>

            <div class="form-group">
                <label for="password_confirmation">Confirm password *</label>
                <div class="input-wrap">
                    <input
                        type="password"
                        id="password_confirmation"
                        name="password_confirmation"
                        placeholder="Re-enter your password"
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

            @if($isPreview)
                <button type="button" class="register-button" id="registerSubmitBtn" disabled aria-disabled="true" title="Preview mode only — account creation is disabled">
                    <span id="registerBtnLabel">Create Initial Admin Account</span>
                    <i data-lucide="lock" style="width: 16px; height: 16px;"></i>
                </button>
            @else
                <button type="submit" class="register-button" id="registerSubmitBtn">
                    <span id="registerBtnLabel">{{ !$hasAdmin ? 'Create Initial Admin Account' : 'Create account' }}</span>
                </button>
            @endif
        </form>

        <div class="links">
            Already have an account?
            <a href="{{ route('login') }}">Sign In</a>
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

    function handleRoleSelection(role) {
        const isAdmin = role === 'admin';
        const codeGroup = document.getElementById('adminCodeGroup');
        const codeInput = document.getElementById('admin_authorization_code');
        const hintEl = document.getElementById('roleHintText');

        if (codeGroup) codeGroup.style.display = isAdmin ? 'block' : 'none';
        if (codeInput) {
            codeInput.disabled = !isAdmin;
            codeInput.required = isAdmin;
        }
        if (hintEl) {
            hintEl.textContent = isAdmin
                ? 'Administrator accounts require a single-use, 15-minute authorization code from an existing Admin.'
                : 'Newly registered Staff and Procurement accounts start as inactive until activated by an Administrator.';
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (window.lucide) lucide.createIcons();

        const registerForm = document.getElementById('registerForm');
        const submitBtn = document.getElementById('registerSubmitBtn');
        const btnLabel = document.getElementById('registerBtnLabel');
        if (registerForm && submitBtn && btnLabel && !submitBtn.disabled) {
            registerForm.addEventListener('submit', function () {
                submitBtn.disabled = true;
                btnLabel.textContent = 'Creating account...';
            });
        }
    });
</script>
</body>
</html>
