@extends('layouts.app')

@section('content')
<div class="container" style="max-width: 960px; margin: 30px auto; padding: 0 24px 40px;">

    <!-- PAGE HEADER -->
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; margin-bottom: 28px;">
        <div>
            <h1 style="font-size: 30px; font-weight: 800; color: var(--text-dark); margin: 0 0 6px 0;">Admin Settings</h1>
            <p style="color: var(--text-muted); font-size: 14px; margin: 0;">Configure your gym business profile, administrator account, security, and appearance.</p>
        </div>

        <a href="{{ route('dashboard') }}" style="display: inline-flex; align-items: center; gap: 8px; background: #2563eb; color: white; padding: 10px 18px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 13px;">
            <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i> Return to Dashboard
        </a>
    </div>

    @if(session('success'))
        <div style="background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; padding: 14px 18px; border-radius: 10px; margin-bottom: 22px; font-size: 14px; display: flex; align-items: center; gap: 10px;">
            <i data-lucide="check-circle-2" style="width: 20px; height: 20px; flex-shrink: 0;"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div style="background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; padding: 14px 18px; border-radius: 10px; margin-bottom: 22px; font-size: 14px;">
            <div style="font-weight: 700; display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
                <i data-lucide="alert-circle" style="width: 18px; height: 18px;"></i>
                Please check the following errors:
            </div>
            <ul style="margin: 0; padding-left: 24px;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- 1. GYM PROFILE SETTINGS (Admin business configuration) -->
    <div class="card" style="background: var(--white); border-radius: 14px; padding: 26px; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04); border: 1px solid var(--border); margin-bottom: 25px;">
        <div style="display: flex; align-items: center; gap: 14px; margin-bottom: 18px; padding-bottom: 16px; border-bottom: 1px solid var(--border);">
            <div style="width: 44px; height: 44px; border-radius: 12px; background: rgba(37, 99, 235, 0.12); color: #2563eb; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <i data-lucide="dumbbell" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <h2 style="font-size: 22px; font-weight: 700; color: var(--text-dark); margin: 0 0 3px 0;">Gym & Store Profile</h2>
                <span style="font-size: 12px; color: var(--text-muted);">Manage your gym business brand and contact details</span>
            </div>
        </div>

        <form method="POST" action="{{ route('settings.gym.update') }}">
            @csrf
            @method('PUT')

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 18px; margin-bottom: 18px;">
                <div>
                    <label for="gym_name" style="display: block; font-size: 15px; font-weight: 700; color: var(--text-dark); margin-bottom: 8px;">Gym / Business Name</label>
                    <input type="text" id="gym_name" name="gym_name" value="{{ old('gym_name', $settings->gym_name ?? 'Gym Supplement Store') }}" required style="width: 100%; padding: 12px 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 16px; box-sizing: border-box; background: var(--input-bg); color: var(--text-dark);">
                </div>

                <div>
                    <label for="contact_email" style="display: block; font-size: 15px; font-weight: 700; color: var(--text-dark); margin-bottom: 8px;">Contact Email</label>
                    <input type="email" id="contact_email" name="contact_email" value="{{ old('contact_email', $settings->contact_email ?? '') }}" style="width: 100%; padding: 12px 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 16px; box-sizing: border-box; background: var(--input-bg); color: var(--text-dark);">
                </div>

                <div>
                    <label for="contact_number" style="display: block; font-size: 15px; font-weight: 700; color: var(--text-dark); margin-bottom: 8px;">Contact Number</label>
                    <input type="text" id="contact_number" name="contact_number" value="{{ old('contact_number', $settings->contact_number ?? '') }}" style="width: 100%; padding: 12px 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 16px; box-sizing: border-box; background: var(--input-bg); color: var(--text-dark);">
                </div>

                <div>
                    <label for="expiration_alert_days" style="display: block; font-size: 15px; font-weight: 700; color: var(--text-dark); margin-bottom: 8px;">Expiration Alert Window (Days)</label>
                    <input type="number" id="expiration_alert_days" name="expiration_alert_days" min="1" max="365" value="{{ old('expiration_alert_days', $settings->expiration_alert_days ?? 60) }}" required style="width: 100%; padding: 12px 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 16px; box-sizing: border-box; background: var(--input-bg); color: var(--text-dark);">
                    <span style="display: block; font-size: 12px; color: var(--text-muted); margin-top: 4px;">Products expiring within 1–365 days trigger Expiring Soon alerts (default: 60 days).</span>
                </div>
            </div>

            <div style="margin-bottom: 20px;">
                <label for="address" style="display: block; font-size: 15px; font-weight: 700; color: var(--text-dark); margin-bottom: 8px;">Business Address</label>
                <textarea id="address" name="address" rows="3" style="width: 100%; padding: 12px 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 16px; box-sizing: border-box; background: var(--input-bg); color: var(--text-dark); font-family: inherit;">{{ old('address', $settings->address ?? '') }}</textarea>
            </div>

            <button type="submit" style="display: inline-flex; align-items: center; gap: 8px; background: #2563eb; color: white; border: none; padding: 12px 24px; border-radius: 8px; cursor: pointer; font-weight: 700; font-size: 16px;">
                <i data-lucide="save" style="width: 16px; height: 16px;"></i> Save Gym Profile
            </button>
        </form>
    </div>

    <!-- 2. APPEARANCE & THEME (White Mode & Dark Mode) -->
    <div class="card" style="background: var(--white); border-radius: 14px; padding: 26px; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04); border: 1px solid var(--border); margin-bottom: 25px;">
        <div style="display: flex; align-items: center; gap: 14px; margin-bottom: 18px; padding-bottom: 16px; border-bottom: 1px solid var(--border);">
            <div style="width: 44px; height: 44px; border-radius: 12px; background: rgba(168, 85, 247, 0.12); color: #a855f7; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <i data-lucide="palette" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <h2 style="font-size: 22px; font-weight: 700; color: var(--text-dark); margin: 0 0 3px 0;">Appearance & Theme</h2>
                <span style="font-size: 12px; color: var(--text-muted);">Choose between Light (White) Mode and Dark Mode for your dashboard</span>
            </div>
        </div>

        <p style="font-size: 14px; color: var(--text-muted); margin: 0 0 18px 0;">
            Customize your visual experience across all management pages. Your theme preference will sync instantly.
        </p>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px;">
            <!-- White Mode Option -->
            <button type="button" onclick="setAppTheme('light')" id="themeBtnLight" style="display: flex; align-items: center; gap: 14px; padding: 18px 20px; border-radius: 12px; border: 2px solid #2563eb; background: #ffffff; color: #0f172a; cursor: pointer; text-align: left; transition: all 0.2s ease;">
                <div style="width: 42px; height: 42px; border-radius: 10px; background: #eff6ff; color: #2563eb; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <i data-lucide="sun" style="width: 22px; height: 22px;"></i>
                </div>
                <div>
                    <div style="font-weight: 700; font-size: 15px; color: #0f172a;">White Mode</div>
                    <div style="font-size: 12px; color: #64748b; margin-top: 2px;">Clean bright daytime theme</div>
                </div>
            </button>

            <!-- Dark Mode Option -->
            <button type="button" onclick="setAppTheme('dark')" id="themeBtnDark" style="display: flex; align-items: center; gap: 14px; padding: 18px 20px; border-radius: 12px; border: 2px solid #334155; background: #0f172a; color: #ffffff; cursor: pointer; text-align: left; transition: all 0.2s ease;">
                <div style="width: 42px; height: 42px; border-radius: 10px; background: #1e293b; color: #38bdf8; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <i data-lucide="moon" style="width: 22px; height: 22px;"></i>
                </div>
                <div>
                    <div style="font-weight: 700; font-size: 15px; color: #ffffff;">Dark Mode</div>
                    <div style="font-size: 12px; color: #94a3b8; margin-top: 2px;">Modern high-contrast dark theme</div>
                </div>
            </button>
        </div>
    </div>

    <!-- 3. ADMIN PROFILE SETTINGS -->
    <div class="card" style="background: var(--white); border-radius: 14px; padding: 26px; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04); border: 1px solid var(--border); margin-bottom: 25px;">
        <div style="display: flex; align-items: center; gap: 14px; margin-bottom: 18px; padding-bottom: 16px; border-bottom: 1px solid var(--border);">
            <div style="width: 44px; height: 44px; border-radius: 12px; background: rgba(37, 99, 235, 0.12); color: #2563eb; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <i data-lucide="user-cog" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <h2 style="font-size: 22px; font-weight: 700; color: var(--text-dark); margin: 0 0 3px 0;">Administrator Profile</h2>
                <span style="font-size: 12px; color: var(--text-muted);">Update your system administrator name and login email</span>
            </div>
        </div>

        <form method="POST" action="{{ route('settings.account.update') }}">
            @csrf
            @method('PUT')

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 18px; margin-bottom: 22px;">
                <div>
                    <label for="name" style="display: block; font-size: 15px; font-weight: 700; color: var(--text-dark); margin-bottom: 8px;">Admin Full Name</label>
                    <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required style="width: 100%; padding: 12px 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 16px; box-sizing: border-box; background: var(--input-bg); color: var(--text-dark);">
                </div>

                <div>
                    <label for="email" style="display: block; font-size: 15px; font-weight: 700; color: var(--text-dark); margin-bottom: 8px;">Admin Email Address</label>
                    <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required style="width: 100%; padding: 12px 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 16px; box-sizing: border-box; background: var(--input-bg); color: var(--text-dark);">
                </div>
            </div>

            <button type="submit" style="display: inline-flex; align-items: center; gap: 8px; background: #2563eb; color: white; border: none; padding: 12px 24px; border-radius: 8px; cursor: pointer; font-weight: 700; font-size: 16px;">
                <i data-lucide="save" style="width: 16px; height: 16px;"></i> Save Admin Profile
            </button>
        </form>
    </div>

    <!-- 4. CHANGE PASSWORD -->
    <div class="card" style="background: var(--white); border-radius: 14px; padding: 26px; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04); border: 1px solid var(--border);">
        <div style="display: flex; align-items: center; gap: 14px; margin-bottom: 18px; padding-bottom: 16px; border-bottom: 1px solid var(--border);">
            <div style="width: 44px; height: 44px; border-radius: 12px; background: rgba(239, 68, 68, 0.12); color: #ef4444; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <i data-lucide="lock" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <h2 style="font-size: 22px; font-weight: 700; color: var(--text-dark); margin: 0 0 3px 0;">Security & Password</h2>
                <span style="font-size: 12px; color: var(--text-muted);">Change your administrator account password</span>
            </div>
        </div>

        <form method="POST" action="{{ route('settings.password.update') }}">
            @csrf
            @method('PUT')

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 18px; margin-bottom: 22px;">
                <div>
                    <label for="current_password" style="display: block; font-size: 15px; font-weight: 700; color: var(--text-dark); margin-bottom: 8px;">Current Password</label>
                    <input type="password" id="current_password" name="current_password" placeholder="Enter current password" required style="width: 100%; padding: 12px 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 16px; box-sizing: border-box; background: var(--input-bg); color: var(--text-dark);">
                </div>

                <div>
                    <label for="password" style="display: block; font-size: 15px; font-weight: 700; color: var(--text-dark); margin-bottom: 8px;">New Password</label>
                    <input type="password" id="password" name="password" minlength="8" placeholder="Minimum 8 characters" required style="width: 100%; padding: 12px 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 16px; box-sizing: border-box; background: var(--input-bg); color: var(--text-dark);">
                </div>

                <div>
                    <label for="password_confirmation" style="display: block; font-size: 15px; font-weight: 700; color: var(--text-dark); margin-bottom: 8px;">Confirm New Password</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" minlength="8" placeholder="Re-type new password" required style="width: 100%; padding: 12px 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 16px; box-sizing: border-box; background: var(--input-bg); color: var(--text-dark);">
                </div>
            </div>

            <button type="submit" style="display: inline-flex; align-items: center; gap: 8px; background: #0f172a; color: white; border: none; padding: 12px 24px; border-radius: 8px; cursor: pointer; font-weight: 700; font-size: 16px;">
                <i data-lucide="key" style="width: 16px; height: 16px;"></i> Update Password
            </button>
        </form>
    </div>

    <!-- 5. DELETE MY ADMIN ACCOUNT -->
    <div class="card" style="background: var(--white); border-radius: 14px; padding: 26px; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04); border: 1px solid #fecaca; margin-top: 25px;">
        <div style="display: flex; align-items: center; gap: 14px; margin-bottom: 18px; padding-bottom: 16px; border-bottom: 1px solid var(--border);">
            <div style="width: 44px; height: 44px; border-radius: 12px; background: rgba(220, 38, 38, 0.12); color: #dc2626; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <i data-lucide="trash-2" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <h2 style="font-size: 22px; font-weight: 700; color: #dc2626; margin: 0 0 3px 0;">Delete My Admin Account</h2>
                <span style="font-size: 12px; color: var(--text-muted);">Permanently delete your administrator account (requires at least one other active Admin)</span>
            </div>
        </div>

        <p style="font-size: 14px; color: var(--text-muted); margin: 0 0 18px 0; line-height: 1.55;">
            Deleting your account is permanent and will sign you out immediately. All products, suppliers, categories, and inventory transaction history will be preserved.
        </p>

        <form method="POST" action="{{ route('settings.account.destroy') }}" onsubmit="return confirm('Are you sure you want to permanently delete your administrator account? This action cannot be undone.');">
            @csrf
            @method('DELETE')

            <div style="margin-bottom: 16px; max-width: 360px;">
                <label for="delete_password" style="display: block; font-size: 15px; font-weight: 700; color: var(--text-dark); margin-bottom: 8px;">Confirm Current Password *</label>
                <input type="password" id="delete_password" name="delete_password" placeholder="Enter your current password" required style="width: 100%; padding: 12px 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 16px; box-sizing: border-box; background: var(--input-bg); color: var(--text-dark);">
            </div>

            <div style="margin-bottom: 20px;">
                <label style="display: inline-flex; align-items: center; gap: 10px; cursor: pointer; font-size: 14px; font-weight: 600; color: var(--text-dark);">
                    <input type="checkbox" name="confirm_delete" value="1" required style="width: 18px; height: 18px; accent-color: #dc2626; cursor: pointer;">
                    <span>I understand that deleting my administrator account is permanent and cannot be undone.</span>
                </label>
            </div>

            <button type="submit" style="display: inline-flex; align-items: center; gap: 8px; background: #dc2626; color: white; border: none; padding: 12px 24px; border-radius: 8px; cursor: pointer; font-weight: 700; font-size: 16px;">
                <i data-lucide="user-x" style="width: 16px; height: 16px;"></i> Delete My Account
            </button>
        </form>
    </div>

</div>
@endsection
