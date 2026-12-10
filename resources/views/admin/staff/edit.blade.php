@extends('layouts.app')

@section('title', 'Edit Account')

@section('content')
<div class="container" style="max-width: 760px; margin: 28px auto; padding: 0 24px 40px;">

    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; margin-bottom: 22px;">
        <div>
            <h1 style="font-size: 28px; font-weight: 800; color: var(--text-dark); margin: 0 0 6px 0;">Edit User Account</h1>
            <p style="color: var(--text-muted); font-size: 14px; margin: 0;">Update profile details, role, status, or reset password for {{ $staff->name }}.</p>
        </div>

        <a href="{{ route('admin.staff.index') }}" style="display: inline-flex; align-items: center; gap: 8px; background: var(--card-bg); color: var(--text-dark); border: 1px solid var(--border); padding: 10px 16px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 13px;">
            <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i> Back to User Accounts
        </a>
    </div>

    @if(session('success'))
        <div style="background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; padding: 13px 16px; border-radius: 10px; margin-bottom: 20px; font-size: 14px; font-weight: 600;">
            ✓ {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div style="background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; padding: 14px 18px; border-radius: 10px; margin-bottom: 20px; font-size: 14px;">
            <strong style="display: block; margin-bottom: 6px;">Please check the following errors:</strong>
            <ul style="margin: 0; padding-left: 20px;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @php
        $hasStructured = !empty($staff->first_name) || !empty($staff->last_name);
    @endphp

    <!-- 1. ACCOUNT DETAILS -->
    <div class="card" style="background: var(--card-bg); padding: 26px; margin-bottom: 22px;">
        <h2 style="margin: 0 0 18px; color: var(--text-dark);">Account Profile &amp; Role</h2>

        <form method="POST" action="{{ route('admin.staff.update', $staff) }}">
            @csrf
            @method('PUT')

            @if($hasStructured)
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; margin-bottom: 14px;">
                    <div>
                        <label for="first_name" style="display: block; font-size: 14px; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">First Name *</label>
                        <input type="text" id="first_name" name="first_name" value="{{ old('first_name', $staff->first_name) }}" required
                            style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark); box-sizing: border-box;">
                    </div>
                    <div>
                        <label for="middle_name" style="display: block; font-size: 14px; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Middle Name (Optional)</label>
                        <input type="text" id="middle_name" name="middle_name" value="{{ old('middle_name', $staff->middle_name) }}"
                            style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark); box-sizing: border-box;">
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 14px; margin-bottom: 16px;">
                    <div>
                        <label for="last_name" style="display: block; font-size: 14px; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Last Name *</label>
                        <input type="text" id="last_name" name="last_name" value="{{ old('last_name', $staff->last_name) }}" required
                            style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark); box-sizing: border-box;">
                    </div>
                    <div>
                        <label for="name_suffix" style="display: block; font-size: 14px; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Suffix (Optional)</label>
                        <select id="name_suffix" name="name_suffix" style="width: 100%; padding: 11px 12px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark); box-sizing: border-box;">
                            <option value="">None</option>
                            @foreach(['Jr.', 'Sr.', 'II', 'III', 'IV'] as $suffix)
                                <option value="{{ $suffix }}" {{ old('name_suffix', $staff->name_suffix) === $suffix ? 'selected' : '' }}>{{ $suffix }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            @else
                <div style="margin-bottom: 16px;">
                    <label for="name" style="display: block; font-size: 14px; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Full Name *</label>
                    <input type="text" id="name" name="name" value="{{ old('name', $staff->name) }}" required
                        style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark); box-sizing: border-box;">
                </div>
            @endif

            <div style="margin-bottom: 16px;">
                <label for="email" style="display: block; font-size: 14px; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Email Address *</label>
                <input type="email" id="email" name="email" value="{{ old('email', $staff->email) }}" required
                    style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark); box-sizing: border-box;">
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; margin-bottom: 18px;">
                <div>
                    <label for="role" style="display: block; font-size: 14px; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Account Role *</label>
                    <select id="role" name="role" required onchange="toggleEditAdminPassword()"
                        style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark); box-sizing: border-box;">
                        <option value="admin" {{ old('role', $staff->role) === 'admin' ? 'selected' : '' }}>Admin</option>
                        <option value="staff" {{ old('role', $staff->role) === 'staff' ? 'selected' : '' }}>Inventory Staff</option>
                        <option value="procurement" {{ old('role', $staff->role) === 'procurement' ? 'selected' : '' }}>Procurement Officer</option>
                    </select>
                </div>

                <div>
                    <label for="status" style="display: block; font-size: 14px; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Account Status *</label>
                    <select id="status" name="status"
                        style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark); box-sizing: border-box;">
                        <option value="active" {{ old('status', $staff->status ?? 'active') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ old('status', $staff->status ?? 'active') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    </select>
                </div>
            </div>

            <div id="editAdminPasswordGroup" style="display: {{ ($staff->role !== 'admin' && old('role') === 'admin') ? 'block' : 'none' }}; background: rgba(245, 158, 11, 0.08); border: 1px solid rgba(245, 158, 11, 0.35); border-radius: 10px; padding: 14px 16px; margin-bottom: 18px;">
                <label for="admin_password" style="display: block; font-size: 14px; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Your Current Admin Password *</label>
                <input type="password" id="admin_password" name="admin_password" placeholder="Required when promoting an account to Admin" autocomplete="current-password"
                    {{ ($staff->role !== 'admin' && old('role') === 'admin') ? 'required' : 'disabled' }}
                    style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark); box-sizing: border-box;">
            </div>

            <button type="submit" style="display: inline-flex; align-items: center; gap: 8px; background: #2563eb; color: white; border: none; padding: 11px 22px; border-radius: 8px; font-weight: 700; font-size: 15px; cursor: pointer;">
                <i data-lucide="save" style="width: 16px; height: 16px;"></i> Save Changes
            </button>
        </form>
    </div>

    <!-- 2. RESET PASSWORD -->
    <div class="card" style="background: var(--card-bg); padding: 26px;">
        <h2 style="margin: 0 0 10px; color: var(--text-dark);">Reset Password</h2>
        <p style="font-size: 13.5px; color: var(--text-muted); margin: 0 0 18px;">Assign a new secure password for {{ $staff->name }}. Passwords are encrypted and never shown in plaintext.</p>

        <form method="POST" action="{{ route('admin.staff.reset-password', $staff) }}" onsubmit="return confirm('Reset password for {{ $staff->name }}?');">
            @csrf
            @method('PUT')

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; margin-bottom: 18px;">
                <div>
                    <label for="new_password" style="display: block; font-size: 14px; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">New Password *</label>
                    <input type="password" id="new_password" name="password" required minlength="8" placeholder="Minimum 8 characters" autocomplete="new-password"
                        style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark); box-sizing: border-box;">
                </div>
                <div>
                    <label for="new_password_confirmation" style="display: block; font-size: 14px; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Confirm New Password *</label>
                    <input type="password" id="new_password_confirmation" name="password_confirmation" required minlength="8" placeholder="Confirm new password" autocomplete="new-password"
                        style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark); box-sizing: border-box;">
                </div>
            </div>

            <button type="submit" style="display: inline-flex; align-items: center; gap: 8px; background: #dc2626; color: white; border: none; padding: 11px 22px; border-radius: 8px; font-weight: 700; font-size: 14.5px; cursor: pointer;">
                <i data-lucide="key-round" style="width: 16px; height: 16px;"></i> Update Password
            </button>
        </form>
    </div>

</div>

<script>
    const originalUserRole = @json($staff->role);
    function toggleEditAdminPassword() {
        const roleSelect = document.getElementById('role');
        const group = document.getElementById('editAdminPasswordGroup');
        const input = document.getElementById('admin_password');
        const needsConfirm = originalUserRole !== 'admin' && roleSelect && roleSelect.value === 'admin';
        if (group && input) {
            group.style.display = needsConfirm ? 'block' : 'none';
            input.disabled = !needsConfirm;
            input.required = needsConfirm;
        }
    }
</script>
@endsection
