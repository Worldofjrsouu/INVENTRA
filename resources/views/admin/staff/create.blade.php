@extends('layouts.app')

@section('title', 'Create Account')

@section('content')
<div class="container" style="max-width: 760px; margin: 28px auto; padding: 0 24px 40px;">

    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; margin-bottom: 22px;">
        <div>
            <h1 style="font-size: 28px; font-weight: 800; color: var(--text-dark); margin: 0 0 6px 0;">Create Account</h1>
            <p style="color: var(--text-muted); font-size: 14px; margin: 0;">Create an Admin, Inventory Staff, or Procurement Officer account through User Account Management.</p>
        </div>

        <a href="{{ route('admin.staff.index') }}" style="display: inline-flex; align-items: center; gap: 8px; background: var(--card-bg); color: var(--text-dark); border: 1px solid var(--border); padding: 10px 16px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 13px;">
            <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i> Back to User Accounts
        </a>
    </div>

    @if($errors->any())
        <div style="background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; padding: 14px 18px; border-radius: 10px; margin-bottom: 20px; font-size: 14px;">
            <strong style="display: block; margin-bottom: 6px;">Please correct the following:</strong>
            <ul style="margin: 0; padding-left: 20px;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card" style="background: var(--card-bg); padding: 28px;">
        <form method="POST" action="{{ route('admin.staff.store') }}">
            @csrf

            <!-- STRUCTURED NAME FIELDS -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; margin-bottom: 16px;">
                <div>
                    <label for="first_name" style="display: block; font-size: 14px; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">First Name *</label>
                    <input type="text" id="first_name" name="first_name" value="{{ old('first_name') }}" placeholder="First name" required
                        style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark); box-sizing: border-box;">
                </div>

                <div>
                    <label for="middle_name" style="display: block; font-size: 14px; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Middle Name (Optional)</label>
                    <input type="text" id="middle_name" name="middle_name" value="{{ old('middle_name') }}" placeholder="Middle name"
                        style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark); box-sizing: border-box;">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 14px; margin-bottom: 16px;">
                <div>
                    <label for="last_name" style="display: block; font-size: 14px; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Last Name *</label>
                    <input type="text" id="last_name" name="last_name" value="{{ old('last_name') }}" placeholder="Last name" required
                        style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark); box-sizing: border-box;">
                </div>

                <div>
                    <label for="name_suffix" style="display: block; font-size: 14px; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Suffix (Optional)</label>
                    <select id="name_suffix" name="name_suffix" style="width: 100%; padding: 11px 12px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark); box-sizing: border-box;">
                        <option value="">None</option>
                        @foreach(['Jr.', 'Sr.', 'II', 'III', 'IV'] as $suffix)
                            <option value="{{ $suffix }}" {{ old('name_suffix') === $suffix ? 'selected' : '' }}>{{ $suffix }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- EMAIL -->
            <div style="margin-bottom: 16px;">
                <label for="email" style="display: block; font-size: 14px; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Email Address *</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="user@example.com" required
                    style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark); box-sizing: border-box;">
            </div>

            <!-- ACCOUNT ROLE & STATUS -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; margin-bottom: 18px;">
                <div>
                    <label for="role" style="display: block; font-size: 14px; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Account Role *</label>
                    <select id="role" name="role" required onchange="toggleAdminPasswordConfirm()"
                        style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark); box-sizing: border-box;">
                        <option value="staff" {{ old('role', 'staff') === 'staff' ? 'selected' : '' }}>Inventory Staff</option>
                        <option value="procurement" {{ old('role') === 'procurement' ? 'selected' : '' }}>Procurement Officer</option>
                        <option value="admin" {{ old('role') === 'admin' ? 'selected' : '' }}>Admin</option>
                    </select>
                </div>

                <div>
                    <label for="status" style="display: block; font-size: 14px; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Account Status *</label>
                    <select id="status" name="status"
                        style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark); box-sizing: border-box;">
                        <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>Active — Can sign in immediately</option>
                        <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>Inactive — Sign-in blocked</option>
                    </select>
                </div>
            </div>

            <!-- ADMIN SECURITY VERIFICATION (SHOWN ONLY WHEN ROLE = ADMIN) -->
            <div id="adminPasswordConfirmGroup" style="display: {{ old('role') === 'admin' ? 'block' : 'none' }}; background: rgba(245, 158, 11, 0.08); border: 1px solid rgba(245, 158, 11, 0.35); border-radius: 10px; padding: 14px 16px; margin-bottom: 18px;">
                <label for="admin_password" style="display: block; font-size: 14px; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Your Current Admin Password *</label>
                <input type="password" id="admin_password" name="admin_password" placeholder="Confirm your current Admin password to authorize Admin creation" autocomplete="current-password"
                    {{ old('role') === 'admin' ? 'required' : 'disabled' }}
                    style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark); box-sizing: border-box;">
            </div>

            <div style="border-top: 1px solid var(--border); padding-top: 18px; margin-bottom: 20px;">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px;">
                    <div>
                        <label for="password" style="display: block; font-size: 14px; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Password *</label>
                        <input type="password" id="password" name="password" required minlength="8" placeholder="Minimum 8 characters" autocomplete="new-password"
                            style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark); box-sizing: border-box;">
                    </div>

                    <div>
                        <label for="password_confirmation" style="display: block; font-size: 14px; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Confirm Password *</label>
                        <input type="password" id="password_confirmation" name="password_confirmation" required minlength="8" placeholder="Re-enter password" autocomplete="new-password"
                            style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark); box-sizing: border-box;">
                    </div>
                </div>
            </div>

            <div style="display: flex; gap: 10px; align-items: center;">
                <button type="submit" style="display: inline-flex; align-items: center; gap: 8px; background: #2563eb; color: white; border: none; padding: 11px 22px; border-radius: 8px; font-weight: 700; font-size: 15px; cursor: pointer;">
                    <i data-lucide="user-plus" style="width: 16px; height: 16px;"></i> Create Account
                </button>
                <a href="{{ route('admin.staff.index') }}" style="padding: 11px 18px; border: 1px solid var(--border); border-radius: 8px; color: var(--text-muted); text-decoration: none; font-weight: 600;">Cancel</a>
            </div>
        </form>
    </div>

</div>

<script>
    function toggleAdminPasswordConfirm() {
        const roleSelect = document.getElementById('role');
        const group = document.getElementById('adminPasswordConfirmGroup');
        const input = document.getElementById('admin_password');
        const isAdmin = roleSelect && roleSelect.value === 'admin';
        if (group && input) {
            group.style.display = isAdmin ? 'block' : 'none';
            input.disabled = !isAdmin;
            input.required = isAdmin;
        }
    }
</script>
@endsection
