@extends('layouts.app')

@section('content')
<div class="container" style="max-width: 760px; margin: 30px auto; padding: 0 24px 40px;">

    <!-- PAGE HEADER -->
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; margin-bottom: 25px;">
        <div>
            <h1 style="font-size: 30px; font-weight: 800; color: var(--text-dark); margin: 0 0 6px 0;">Edit Staff Member</h1>
            <p style="color: var(--text-muted); font-size: 14px; margin: 0;">Update account details, role title, status, or reset password for {{ $staff->name }}.</p>
        </div>

        <a href="{{ route('admin.staff.index') }}" style="display: inline-flex; align-items: center; gap: 8px; background: var(--white); color: var(--text-dark); border: 1px solid var(--border); padding: 10px 16px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 13px;">
            <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i> Back to Directory
        </a>
    </div>

    <!-- NOTIFICATIONS -->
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

    <!-- 1. GENERAL INFORMATION FORM -->
    <div class="card" style="background: var(--white); border-radius: 14px; padding: 26px; border: 1px solid var(--border); box-shadow: 0 2px 10px rgba(0,0,0,0.04); margin-bottom: 25px;">
        <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 20px; padding-bottom: 16px; border-bottom: 1px solid var(--border);">
            <div style="width: 40px; height: 40px; border-radius: 10px; background: rgba(37,99,235,0.12); color: #2563eb; display: flex; align-items: center; justify-content: center;">
                <i data-lucide="user" style="width: 20px; height: 20px;"></i>
            </div>
            <div>
                <h2 style="font-size: 22px; font-weight: 700; color: var(--text-dark); margin: 0 0 2px 0;">Account Profile Details</h2>
                <span style="font-size: 12px; color: var(--text-muted);">Update personal information and operational title</span>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.staff.update', $staff) }}">
            @csrf
            @method('PUT')

            <!-- FULL NAME -->
            <div style="margin-bottom: 18px;">
                <label for="name" style="display: block; font-size: 15px; font-weight: 700; color: var(--text-dark); margin-bottom: 8px;">Full Name *</label>
                <input type="text" id="name" name="name" value="{{ old('name', $staff->name) }}" required style="width: 100%; padding: 12px 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 16px; background: var(--input-bg); color: var(--text-dark); box-sizing: border-box;">
            </div>

            <!-- EMAIL -->
            <div style="margin-bottom: 18px;">
                <label for="email" style="display: block; font-size: 15px; font-weight: 700; color: var(--text-dark); margin-bottom: 8px;">Email Address *</label>
                <input type="email" id="email" name="email" value="{{ old('email', $staff->email) }}" required style="width: 100%; padding: 12px 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 16px; background: var(--input-bg); color: var(--text-dark); box-sizing: border-box;">
            </div>

            <!-- POSITION / ROLE TITLE -->
            <div style="margin-bottom: 18px;">
                <label for="position" style="display: block; font-size: 15px; font-weight: 700; color: var(--text-dark); margin-bottom: 8px;">Job Position / Title</label>
                <input type="text" id="position" name="position" value="{{ old('position', $staff->position) }}" placeholder="e.g. Inventory Clerk, Stockroom Associate" style="width: 100%; padding: 12px 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 16px; background: var(--input-bg); color: var(--text-dark); box-sizing: border-box;">
            </div>

            <!-- ACCOUNT STATUS -->
            <div style="margin-bottom: 22px;">
                <label for="status" style="display: block; font-size: 15px; font-weight: 700; color: var(--text-dark); margin-bottom: 8px;">Account Status</label>
                <select id="status" name="status" style="width: 100%; padding: 12px 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 16px; background: var(--input-bg); color: var(--text-dark); box-sizing: border-box;">
                    <option value="active" {{ old('status', $staff->status ?? 'active') === 'active' ? 'selected' : '' }}>Active — Allowed to log in</option>
                    <option value="inactive" {{ old('status', $staff->status ?? 'active') === 'inactive' ? 'selected' : '' }}>Inactive — Deactivated (Cannot log in)</option>
                </select>
            </div>

            <button type="submit" style="display: inline-flex; align-items: center; gap: 8px; background: #2563eb; color: white; border: none; padding: 12px 22px; border-radius: 8px; font-weight: 700; font-size: 16px; cursor: pointer;">
                <i data-lucide="save" style="width: 16px; height: 16px;"></i> Save Changes
            </button>
        </form>
    </div>

    <!-- 2. RESET PASSWORD FORM (Admin action) -->
    <div class="card" style="background: var(--white); border-radius: 14px; padding: 26px; border: 1px solid var(--border); box-shadow: 0 2px 10px rgba(0,0,0,0.04);">
        <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 16px; padding-bottom: 16px; border-bottom: 1px solid var(--border);">
            <div style="width: 40px; height: 40px; border-radius: 10px; background: rgba(220,38,38,0.1); color: #dc2626; display: flex; align-items: center; justify-content: center;">
                <i data-lucide="key-round" style="width: 20px; height: 20px;"></i>
            </div>
            <div>
                <h2 style="font-size: 22px; font-weight: 700; color: var(--text-dark); margin: 0 0 2px 0;">Reset Password</h2>
                <span style="font-size: 12px; color: var(--text-muted);">Assign a new secure password for this staff member</span>
            </div>
        </div>

        <p style="font-size: 14px; color: var(--text-muted); margin: 0 0 18px 0; line-height: 1.5;">
            As Administrator, you can overwrite this staff member's password if they have forgotten it or require a credential reset. The password will be securely encrypted with Bcrypt and cannot be viewed in plaintext.
        </p>

        <form method="POST" action="{{ route('admin.staff.reset-password', $staff) }}" onsubmit="return confirm('Are you sure you want to reset the password for {{ $staff->name }}?');">
            @csrf
            @method('PUT')

            <div style="margin-bottom: 16px;">
                <label for="new_password" style="display: block; font-size: 15px; font-weight: 700; color: var(--text-dark); margin-bottom: 8px;">New Password *</label>
                <input type="password" id="new_password" name="password" required minlength="8" placeholder="Minimum 8 characters" autocomplete="new-password" style="width: 100%; padding: 12px 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 16px; background: var(--input-bg); color: var(--text-dark); box-sizing: border-box;">
            </div>

            <div style="margin-bottom: 22px;">
                <label for="new_password_confirmation" style="display: block; font-size: 15px; font-weight: 700; color: var(--text-dark); margin-bottom: 8px;">Confirm New Password *</label>
                <input type="password" id="new_password_confirmation" name="password_confirmation" required minlength="8" placeholder="Confirm new password" autocomplete="new-password" style="width: 100%; padding: 12px 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 16px; background: var(--input-bg); color: var(--text-dark); box-sizing: border-box;">
            </div>

            <button type="submit" style="display: inline-flex; align-items: center; gap: 8px; background: #dc2626; color: white; border: none; padding: 12px 22px; border-radius: 8px; font-weight: 700; font-size: 16px; cursor: pointer;">
                <i data-lucide="shield-alert" style="width: 16px; height: 16px;"></i> Update Staff Password
            </button>
        </form>
    </div>

</div>
@endsection
