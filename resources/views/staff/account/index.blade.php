@extends('layouts.app')

@section('content')
<div class="container" style="width: 100%; max-width: 100%; margin: 0; padding: 30px; box-sizing: border-box;">

    <!-- PAGE HEADER -->
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; margin-bottom: 28px;">
        <div>
            <h1 style="font-size: 30px; font-weight: 800; color: var(--text-dark); margin: 0 0 6px 0;">Staff Settings</h1>
            <p style="color: var(--text-muted); font-size: 14px; margin: 0;">Configure your workstation position settings, staff profile, and appearance.</p>
        </div>

        <a href="{{ route('staff.dashboard') }}" style="display: inline-flex; align-items: center; gap: 8px; background: #2563eb; color: white; padding: 10px 18px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 13px;">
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

    <!-- 1. STAFF POSITION & ROLE CARD -->
    <div class="card" style="background: var(--white); border-radius: 14px; padding: 26px; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04); border: 1px solid var(--border); margin-bottom: 25px;">
        <div style="display: flex; align-items: center; gap: 14px; margin-bottom: 18px; padding-bottom: 16px; border-bottom: 1px solid var(--border);">
            <div style="width: 44px; height: 44px; border-radius: 12px; background: rgba(37, 99, 235, 0.12); color: #2563eb; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <i data-lucide="id-card" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <h2 style="font-size: 22px; font-weight: 700; color: var(--text-dark); margin: 0 0 3px 0;">Staff Position & Station Info</h2>
                <span style="font-size: 12px; color: var(--text-muted);">Current operational role, department, and workspace permissions</span>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 16px;">
            <div style="padding: 16px; background: rgba(37, 99, 235, 0.04); border-radius: 10px; border: 1px solid var(--border);">
                <div style="display: flex; align-items: center; gap: 8px; color: var(--text-muted); font-size: 12px; font-weight: 600;">
                    <i data-lucide="user-check" style="width: 15px; height: 15px;"></i> Position Title
                </div>
                <div style="font-size: 14px; font-weight: 700; color: var(--text-dark); margin-top: 6px;">
                    {{ $user->position ?: 'Staff Member' }}
                </div>
                <span style="display: inline-block; margin-top: 6px; padding: 3px 8px; border-radius: 6px; font-size: 13px; font-weight: 700; background: #dbeafe; color: #1e40af;">
                    STAFF ROLE
                </span>
            </div>

            <div style="padding: 16px; background: rgba(37, 99, 235, 0.04); border-radius: 10px; border: 1px solid var(--border);">
                <div style="display: flex; align-items: center; gap: 8px; color: var(--text-muted); font-size: 12px; font-weight: 600;">
                    <i data-lucide="shield" style="width: 15px; height: 15px;"></i> Position Clearance
                </div>
                <div style="font-size: 13px; font-weight: 600; color: var(--text-dark); margin-top: 6px;">
                    Products, Inventory, Suppliers
                </div>
                <span style="font-size: 11px; color: var(--text-muted); display: block; margin-top: 4px;">
                    (Admin functions restricted)
                </span>
            </div>

            <div style="padding: 16px; background: rgba(37, 99, 235, 0.04); border-radius: 10px; border: 1px solid var(--border);">
                <div style="display: flex; align-items: center; gap: 8px; color: var(--text-muted); font-size: 12px; font-weight: 600;">
                    <i data-lucide="mail" style="width: 15px; height: 15px;"></i> Staff Email
                </div>
                <div style="font-size: 13px; font-weight: 700; color: var(--text-dark); margin-top: 6px; overflow-wrap: anywhere;">
                    {{ $user->email }}
                </div>
            </div>

            <div style="padding: 16px; background: rgba(37, 99, 235, 0.04); border-radius: 10px; border: 1px solid var(--border);">
                <div style="display: flex; align-items: center; gap: 8px; color: var(--text-muted); font-size: 12px; font-weight: 600;">
                    <i data-lucide="activity" style="width: 15px; height: 15px;"></i> Workspace Status
                </div>
                <div style="font-size: 14px; font-weight: 700; color: #16a34a; margin-top: 6px; display: flex; align-items: center; gap: 6px;">
                    <span style="width: 8px; height: 8px; border-radius: 50%; background: #16a34a; display: inline-block;"></span> Active & Ready
                </div>
                <span style="font-size: 11px; color: var(--text-muted); display: block; margin-top: 4px;">
                    Session Verified
                </span>
            </div>
        </div>
    </div>

    <!-- 2. APPEARANCE & THEME (White Mode & Dark Mode) -->
    <div class="card" style="background: var(--white); border-radius: 14px; padding: 26px; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04); border: 1px solid var(--border); margin-bottom: 25px;">
        <div style="display: flex; align-items: center; gap: 14px; margin-bottom: 18px; padding-bottom: 16px; border-bottom: 1px solid var(--border);">
            <div style="width: 44px; height: 44px; border-radius: 12px; background: rgba(168, 85, 247, 0.12); color: #a855f7; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <i data-lucide="palette" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <h2 style="font-size: 22px; font-weight: 700; color: var(--text-dark); margin: 0 0 3px 0;">Appearance & Theme</h2>
                <span style="font-size: 12px; color: var(--text-muted);">Choose between Light (White) Mode and Dark Mode for your workstation</span>
            </div>
        </div>

        <p style="font-size: 16px; color: var(--text-muted); margin: 0 0 18px 0;">
            Adjust the interface appearance to reduce eye strain during gym counter shifts. Your preference is automatically remembered on this device.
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

    <!-- 4. STAFF PROFILE SETTINGS -->
    <div class="card" style="background: var(--white); border-radius: 14px; padding: 26px; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04); border: 1px solid var(--border); margin-bottom: 25px;">
        <div style="display: flex; align-items: center; gap: 14px; margin-bottom: 18px; padding-bottom: 16px; border-bottom: 1px solid var(--border);">
            <div style="width: 44px; height: 44px; border-radius: 12px; background: rgba(37, 99, 235, 0.12); color: #2563eb; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <i data-lucide="user" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <h2 style="font-size: 22px; font-weight: 700; color: var(--text-dark); margin: 0 0 3px 0;">Staff Profile</h2>
                <span style="font-size: 12px; color: var(--text-muted);">Update your full legal name and work email address</span>
            </div>
        </div>

        <form action="{{ route('staff.settings.update') }}" method="POST">
            @csrf
            @method('PUT')

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 18px; margin-bottom: 22px;">
                <div>
                    <label for="name" style="display: block; font-size: 15px; font-weight: 700; color: var(--text-dark); margin-bottom: 8px;">Staff Full Name</label>
                    <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required style="width: 100%; padding: 12px 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 16px; box-sizing: border-box; background: var(--input-bg); color: var(--text-dark);">
                </div>

                <div>
                    <label for="email" style="display: block; font-size: 15px; font-weight: 700; color: var(--text-dark); margin-bottom: 8px;">Staff Email Address</label>
                    <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required style="width: 100%; padding: 12px 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 16px; box-sizing: border-box; background: var(--input-bg); color: var(--text-dark);">
                </div>

                <div>
                    <label for="position" style="display: block; font-size: 15px; font-weight: 700; color: var(--text-dark); margin-bottom: 8px;">Position / Job Title</label>
                    <input type="text" id="position" name="position" value="{{ old('position', $user->position) }}" placeholder="e.g. Inventory Clerk, Stockroom Manager" style="width: 100%; padding: 12px 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 16px; box-sizing: border-box; background: var(--input-bg); color: var(--text-dark);">
                    <span style="font-size: 11px; color: var(--text-muted); display: block; margin-top: 5px;">This will appear in your profile and dashboard header</span>
                </div>
            </div>

            <button type="submit" style="display: inline-flex; align-items: center; gap: 8px; background: #2563eb; color: white; border: none; padding: 12px 24px; border-radius: 8px; cursor: pointer; font-weight: 700; font-size: 16px;">
                <i data-lucide="save" style="width: 16px; height: 16px;"></i> Save Profile Details
            </button>
        </form>
    </div>

    <!-- 5. CHANGE PASSWORD -->
    <div class="card" style="background: var(--white); border-radius: 14px; padding: 26px; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04); border: 1px solid var(--border);">
        <div style="display: flex; align-items: center; gap: 14px; margin-bottom: 18px; padding-bottom: 16px; border-bottom: 1px solid var(--border);">
            <div style="width: 44px; height: 44px; border-radius: 12px; background: rgba(239, 68, 68, 0.12); color: #ef4444; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <i data-lucide="lock" style="width: 24px; height: 24px;"></i>
            </div>
            <div>
                <h2 style="font-size: 22px; font-weight: 700; color: var(--text-dark); margin: 0 0 3px 0;">Security & Password</h2>
                <span style="font-size: 12px; color: var(--text-muted);">Change your password to keep your workstation account secure</span>
            </div>
        </div>

        <form action="{{ route('staff.settings.password.update') }}" method="POST">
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

</div>
@endsection
