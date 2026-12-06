@extends('layouts.app')

@section('content')
<div class="container" style="max-width: 720px; margin: 30px auto; padding: 0 24px 40px;">

    <!-- PAGE HEADER -->
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; margin-bottom: 25px;">
        <div>
            <h1 style="font-size: 30px; font-weight: 800; color: var(--text-dark); margin: 0 0 6px 0;">Create Staff Account</h1>
            <p style="color: var(--text-muted); font-size: 14px; margin: 0;">Add a new authorized staff member with standard staff workspace access.</p>
        </div>

        <a href="{{ route('admin.staff.index') }}" style="display: inline-flex; align-items: center; gap: 8px; background: var(--white); color: var(--text-dark); border: 1px solid var(--border); padding: 10px 16px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 13px;">
            <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i> Back to Staff Directory
        </a>
    </div>

    @if($errors->any())
        <div style="background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; padding: 14px 18px; border-radius: 10px; margin-bottom: 22px; font-size: 14px;">
            <div style="font-weight: 700; display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
                <i data-lucide="alert-circle" style="width: 18px; height: 18px;"></i>
                Please correct the following:
            </div>
            <ul style="margin: 0; padding-left: 24px;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card" style="background: var(--white); border-radius: 14px; padding: 28px; border: 1px solid var(--border); box-shadow: 0 2px 10px rgba(0,0,0,0.04);">
        <form method="POST" action="{{ route('admin.staff.store') }}">
            @csrf

            <!-- FULL NAME -->
            <div style="margin-bottom: 18px;">
                <label for="name" style="display: block; font-size: 15px; font-weight: 700; color: var(--text-dark); margin-bottom: 8px;">Full Name *</label>
                <input type="text" id="name" name="name" value="{{ old('name') }}" placeholder="e.g. John Doe" required style="width: 100%; padding: 12px 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 16px; background: var(--input-bg); color: var(--text-dark); box-sizing: border-box;">
            </div>

            <!-- EMAIL -->
            <div style="margin-bottom: 18px;">
                <label for="email" style="display: block; font-size: 15px; font-weight: 700; color: var(--text-dark); margin-bottom: 8px;">Email Address *</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="e.g. john.doe@gymsupplement.com" required style="width: 100%; padding: 12px 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 16px; background: var(--input-bg); color: var(--text-dark); box-sizing: border-box;">
            </div>

            <!-- POSITION / ROLE -->
            <div style="margin-bottom: 18px;">
                <label for="position" style="display: block; font-size: 15px; font-weight: 700; color: var(--text-dark); margin-bottom: 8px;">Job Position / Title</label>
                <input type="text" id="position" name="position" value="{{ old('position') }}" placeholder="e.g. Inventory Clerk, Stock Specialist, POS Assistant" style="width: 100%; padding: 12px 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 16px; background: var(--input-bg); color: var(--text-dark); box-sizing: border-box;">
                <span style="font-size: 12px; color: var(--text-muted); display: block; margin-top: 5px;">Descriptive staff title displayed in their workspace topbar.</span>
            </div>

            <!-- STATUS -->
            <div style="margin-bottom: 22px;">
                <label for="status" style="display: block; font-size: 15px; font-weight: 700; color: var(--text-dark); margin-bottom: 8px;">Initial Account Status</label>
                <select id="status" name="status" style="width: 100%; padding: 12px 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 16px; background: var(--input-bg); color: var(--text-dark); box-sizing: border-box;">
                    <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>Active — Can sign in immediately</option>
                    <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>Inactive — Account deactivated on creation</option>
                </select>
            </div>

            <div style="border-top: 1px solid var(--border); padding-top: 20px; margin-bottom: 20px;">
                <div style="font-size: 16px; font-weight: 700; color: var(--text-dark); margin-bottom: 4px;">Initial Password Setup</div>
                <div style="font-size: 12px; color: var(--text-muted); margin-bottom: 16px;">Set an initial password (minimum 8 characters). Passwords are securely hashed with Bcrypt and never exposed.</div>

                <!-- PASSWORD -->
                <div style="margin-bottom: 16px;">
                    <label for="password" style="display: block; font-size: 15px; font-weight: 700; color: var(--text-dark); margin-bottom: 8px;">Password *</label>
                    <input type="password" id="password" name="password" required minlength="8" placeholder="Minimum 8 characters" autocomplete="new-password" style="width: 100%; padding: 12px 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 16px; background: var(--input-bg); color: var(--text-dark); box-sizing: border-box;">
                </div>

                <!-- PASSWORD CONFIRMATION -->
                <div style="margin-bottom: 24px;">
                    <label for="password_confirmation" style="display: block; font-size: 15px; font-weight: 700; color: var(--text-dark); margin-bottom: 8px;">Confirm Password *</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" required minlength="8" placeholder="Re-enter password" autocomplete="new-password" style="width: 100%; padding: 12px 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 16px; background: var(--input-bg); color: var(--text-dark); box-sizing: border-box;">
                </div>
            </div>

            <!-- BUTTONS -->
            <div style="display: flex; gap: 12px; align-items: center;">
                <button type="submit" style="display: inline-flex; align-items: center; gap: 8px; background: #2563eb; color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 700; font-size: 16px; cursor: pointer; box-shadow: 0 2px 8px rgba(37,99,235,0.25);">
                    <i data-lucide="user-plus" style="width: 16px; height: 16px;"></i> Create Staff Account
                </button>
                <a href="{{ route('admin.staff.index') }}" style="display: inline-flex; align-items: center; gap: 8px; background: transparent; color: var(--text-muted); border: 1px solid var(--border); padding: 12px 20px; border-radius: 8px; font-weight: 600; font-size: 14px; text-decoration: none;">
                    Cancel
                </a>
            </div>
        </form>
    </div>

</div>
@endsection
