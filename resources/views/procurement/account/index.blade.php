@extends('layouts.app')

@section('title', 'Account Settings')

@section('content')
<div class="container" style="max-width: 920px; margin: 28px auto; padding: 0 20px 40px;">

    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; margin-bottom: 24px;">
        <div>
            <h1 style="margin: 0 0 4px; color: var(--text-dark);">Account Settings</h1>
            <p style="margin: 0; font-size: 14px; color: var(--text-muted);">Manage your Procurement Officer profile, appearance preference, and password.</p>
        </div>
        <a href="{{ route('procurement.dashboard') }}" style="display: inline-flex; align-items: center; gap: 7px; background: #2563eb; color: #ffffff; padding: 10px 16px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 13px;">
            <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i> Return to Dashboard
        </a>
    </div>

    @if(session('success'))
        <div style="background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; padding: 13px 16px; border-radius: 10px; margin-bottom: 20px; font-size: 14px; font-weight: 600;">
            ✓ {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div style="background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; padding: 13px 16px; border-radius: 10px; margin-bottom: 20px; font-size: 14px;">
            <strong>Please check the following errors:</strong>
            <ul style="margin: 6px 0 0 20px;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- PROFILE -->
    <div class="card" style="background: var(--card-bg); padding: 24px; margin-bottom: 22px;">
        <h2 style="margin: 0 0 16px; color: var(--text-dark);">Profile Details</h2>
        <form action="{{ route('procurement.account.update') }}" method="POST">
            @csrf
            @method('PUT')

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 16px; margin-bottom: 18px;">
                <div>
                    <label for="name" style="display: block; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Full Name *</label>
                    <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required
                        style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">
                </div>

                <div>
                    <label for="email" style="display: block; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Email Address *</label>
                    <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required
                        style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">
                </div>
            </div>

            <button type="submit" style="background: #2563eb; color: #ffffff; border: none; padding: 11px 22px; border-radius: 8px; font-weight: 700; cursor: pointer;">Save Profile</button>
        </form>
    </div>

    <!-- APPEARANCE -->
    <div class="card" style="background: var(--card-bg); padding: 24px; margin-bottom: 22px;">
        <h2 style="margin: 0 0 14px; color: var(--text-dark);">Appearance &amp; Theme</h2>
        <div style="display: flex; gap: 12px; flex-wrap: wrap;">
            <button type="button" onclick="setAppTheme('light')" style="padding: 10px 18px; border-radius: 8px; border: 1px solid var(--border); background: #ffffff; color: #0f172a; font-weight: 700; cursor: pointer;">White Mode</button>
            <button type="button" onclick="setAppTheme('dark')" style="padding: 10px 18px; border-radius: 8px; border: 1px solid #334155; background: #0f172a; color: #ffffff; font-weight: 700; cursor: pointer;">Dark Mode</button>
        </div>
    </div>

    <!-- PASSWORD -->
    <div class="card" style="background: var(--card-bg); padding: 24px;">
        <h2 style="margin: 0 0 16px; color: var(--text-dark);">Change Password</h2>
        <form action="{{ route('procurement.account.password.update') }}" method="POST">
            @csrf
            @method('PUT')

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 18px;">
                <div>
                    <label for="current_password" style="display: block; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Current Password *</label>
                    <input type="password" id="current_password" name="current_password" required
                        style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">
                </div>
                <div>
                    <label for="password" style="display: block; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">New Password *</label>
                    <input type="password" id="password" name="password" minlength="8" required
                        style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">
                </div>
                <div>
                    <label for="password_confirmation" style="display: block; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Confirm New Password *</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" minlength="8" required
                        style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">
                </div>
            </div>

            <button type="submit" style="background: #0f172a; color: #ffffff; border: none; padding: 11px 22px; border-radius: 8px; font-weight: 700; cursor: pointer;">Update Password</button>
        </form>
    </div>

</div>
@endsection
