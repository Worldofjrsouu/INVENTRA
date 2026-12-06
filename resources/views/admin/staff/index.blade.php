@extends('layouts.app')

@section('content')
<div class="container" style="max-width: 1200px; margin: 30px auto; padding: 0 24px 40px;">

    <!-- PAGE HEADER -->
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; margin-bottom: 25px;">
        <div>
            <h1 style="font-size: 30px; font-weight: 800; color: var(--text-dark); margin: 0 0 6px 0;">Staff Accounts Management</h1>
            <p style="color: var(--text-muted); font-size: 14px; margin: 0;">Create, view, update, deactivate, and securely reset passwords for Staff accounts.</p>
        </div>

        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <a href="{{ route('admin.staff.create') }}" style="display: inline-flex; align-items: center; gap: 8px; background: #2563eb; color: white; padding: 10px 18px; border-radius: 8px; text-decoration: none; font-weight: 700; font-size: 13px; box-shadow: 0 2px 8px rgba(37,99,235,0.25);">
                <i data-lucide="user-plus" style="width: 16px; height: 16px;"></i> Create New Staff
            </a>
            <a href="{{ route('dashboard') }}" style="display: inline-flex; align-items: center; gap: 8px; background: var(--white); color: var(--text-dark); border: 1px solid var(--border); padding: 10px 16px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 13px;">
                <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i> Dashboard
            </a>
        </div>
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

    <!-- STATS OVERVIEW -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 18px; margin-bottom: 25px;">
        <div class="card" style="background: var(--white); border-radius: 12px; padding: 20px; border: 1px solid var(--border); box-shadow: 0 2px 8px rgba(0,0,0,0.03);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                <span style="font-size: 14px; font-weight: 600; color: var(--text-muted);">Total Staff</span>
                <div style="width: 36px; height: 36px; border-radius: 10px; background: rgba(37,99,235,0.12); color: #2563eb; display: flex; align-items: center; justify-content: center;">
                    <i data-lucide="users" style="width: 18px; height: 18px;"></i>
                </div>
            </div>
            <div style="font-size: 32px; font-weight: 800; color: var(--text-dark);">{{ $stats['total'] }}</div>
            <span style="font-size: 12px; color: var(--text-muted);">Registered staff members</span>
        </div>

        <div class="card" style="background: var(--white); border-radius: 12px; padding: 20px; border: 1px solid var(--border); box-shadow: 0 2px 8px rgba(0,0,0,0.03);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                <span style="font-size: 14px; font-weight: 600; color: var(--text-muted);">Active Accounts</span>
                <div style="width: 36px; height: 36px; border-radius: 10px; background: rgba(22,163,74,0.12); color: #16a34a; display: flex; align-items: center; justify-content: center;">
                    <i data-lucide="user-check" style="width: 18px; height: 18px;"></i>
                </div>
            </div>
            <div style="font-size: 32px; font-weight: 800; color: #16a34a;">{{ $stats['active'] }}</div>
            <span style="font-size: 12px; color: var(--text-muted);">Permitted to sign in</span>
        </div>

        <div class="card" style="background: var(--white); border-radius: 12px; padding: 20px; border: 1px solid var(--border); box-shadow: 0 2px 8px rgba(0,0,0,0.03);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                <span style="font-size: 14px; font-weight: 600; color: var(--text-muted);">Deactivated</span>
                <div style="width: 36px; height: 36px; border-radius: 10px; background: rgba(220,38,38,0.12); color: #dc2626; display: flex; align-items: center; justify-content: center;">
                    <i data-lucide="user-x" style="width: 18px; height: 18px;"></i>
                </div>
            </div>
            <div style="font-size: 32px; font-weight: 800; color: #dc2626;">{{ $stats['inactive'] }}</div>
            <span style="font-size: 12px; color: var(--text-muted);">Access blocked</span>
        </div>
    </div>

    <!-- FILTER & SEARCH -->
    <div class="card" style="background: var(--white); border-radius: 12px; padding: 18px 22px; border: 1px solid var(--border); margin-bottom: 22px;">
        <form method="GET" action="{{ route('admin.staff.index') }}" style="display: flex; gap: 12px; align-items: center; flex-wrap: wrap;">
            <div style="flex: 1; min-width: 250px; position: relative;">
                <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Search by name, email, or position..." style="width: 100%; padding: 11px 14px 11px 38px; border: 1px solid var(--border); border-radius: 8px; font-size: 16px; background: var(--input-bg); color: var(--text-dark); box-sizing: border-box;">
                <i data-lucide="search" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); width: 16px; height: 16px; color: var(--text-muted);"></i>
            </div>

            <button type="submit" style="display: inline-flex; align-items: center; gap: 6px; background: #2563eb; color: white; border: none; padding: 11px 18px; border-radius: 8px; font-weight: 600; font-size: 13px; cursor: pointer;">
                <i data-lucide="search" style="width: 15px; height: 15px;"></i> Filter
            </button>

            @if(!empty($search))
                <a href="{{ route('admin.staff.index') }}" style="display: inline-flex; align-items: center; gap: 6px; background: transparent; color: var(--text-muted); border: 1px solid var(--border); padding: 11px 16px; border-radius: 8px; font-weight: 600; font-size: 13px; text-decoration: none;">
                    Clear
                </a>
            @endif
        </form>
    </div>

    <!-- STAFF TABLE CARD -->
    <div class="card" style="background: var(--white); border-radius: 14px; border: 1px solid var(--border); overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.03);">
        <div style="padding: 18px 24px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center;">
            <h2 style="font-size: 22px; font-weight: 700; color: var(--text-dark); margin: 0;">Staff Directory</h2>
            <span style="font-size: 13px; color: var(--text-muted);">Showing {{ $staffMembers->total() }} total staff</span>
        </div>

        <div style="width: 100%; overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; min-width: 750px;">
                <thead>
                    <tr style="border-bottom: 1px solid var(--border);">
                        <th style="padding: 14px 20px; text-align: left; font-size: 15px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: var(--text-muted);">Staff Member</th>
                        <th style="padding: 14px 20px; text-align: left; font-size: 15px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: var(--text-muted);">Position / Title</th>
                        <th style="padding: 14px 20px; text-align: left; font-size: 15px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: var(--text-muted);">Role</th>
                        <th style="padding: 14px 20px; text-align: left; font-size: 15px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: var(--text-muted);">Status</th>
                        <th style="padding: 14px 20px; text-align: left; font-size: 15px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: var(--text-muted);">Created</th>
                        <th style="padding: 14px 20px; text-align: right; font-size: 15px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: var(--text-muted);">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($staffMembers as $staff)
                        <tr style="border-bottom: 1px solid var(--border); transition: background 0.15s ease;">
                            <td style="padding: 16px 20px;">
                                <div style="display: flex; align-items: center; gap: 12px;">
                                    <div style="width: 38px; height: 38px; border-radius: 50%; background: rgba(37,99,235,0.12); color: #2563eb; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 16px; flex-shrink: 0;">
                                        {{ strtoupper(substr($staff->name, 0, 1)) }}
                                    </div>
                                    <div>
                                        <div style="font-weight: 700; font-size: 14px; color: var(--text-dark);">{{ $staff->name }}</div>
                                        <div style="font-size: 12px; color: var(--text-muted);">{{ $staff->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td style="padding: 16px 20px; font-size: 13px; color: var(--text-dark);">
                                {{ $staff->position ?: 'Staff Member' }}
                            </td>
                            <td style="padding: 16px 20px;">
                                <span style="display: inline-block; padding: 4px 10px; border-radius: 6px; font-size: 13px; font-weight: 700; background: rgba(37,99,235,0.12); color: #2563eb; text-transform: uppercase;">
                                    Staff
                                </span>
                            </td>
                            <td style="padding: 16px 20px;">
                                @if(($staff->status ?? 'active') === 'active')
                                    <span style="display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 20px; font-size: 13px; font-weight: 700; background: #ecfdf5; color: #047857;">
                                        <span style="width: 6px; height: 6px; border-radius: 50%; background: #10b981;"></span> Active
                                    </span>
                                @else
                                    <span style="display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 20px; font-size: 13px; font-weight: 700; background: #fef2f2; color: #b91c1c;">
                                        <span style="width: 6px; height: 6px; border-radius: 50%; background: #ef4444;"></span> Deactivated
                                    </span>
                                @endif
                            </td>
                            <td style="padding: 16px 20px; font-size: 13px; color: var(--text-muted);">
                                {{ $staff->created_at ? $staff->created_at->format('M d, Y') : '—' }}
                            </td>
                            <td style="padding: 16px 20px; text-align: right;">
                                <div style="display: inline-flex; align-items: center; gap: 8px;">
                                    <!-- Edit Link -->
                                    <a href="{{ route('admin.staff.edit', $staff) }}" title="Edit Staff Information" style="display: inline-flex; align-items: center; gap: 4px; padding: 6px 12px; border-radius: 6px; background: rgba(37,99,235,0.1); color: #2563eb; text-decoration: none; font-size: 13px; font-weight: 600;">
                                        <i data-lucide="edit-3" style="width: 14px; height: 14px;"></i> Edit
                                    </a>

                                    <!-- Deactivate / Activate Form -->
                                    <form method="POST" action="{{ route('admin.staff.toggle-status', $staff) }}" style="display: inline;" onsubmit="return confirm('Are you sure you want to {{ ($staff->status ?? 'active') === 'active' ? 'deactivate' : 'activate' }} {{ $staff->name }}?');">
                                        @csrf
                                        @method('PATCH')
                                        @if(($staff->status ?? 'active') === 'active')
                                            <button type="submit" title="Deactivate Account" style="display: inline-flex; align-items: center; gap: 4px; padding: 6px 12px; border-radius: 6px; background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; font-size: 12px; font-weight: 600; cursor: pointer;">
                                                <i data-lucide="user-x" style="width: 14px; height: 14px;"></i> Deactivate
                                            </button>
                                        @else
                                            <button type="submit" title="Activate Account" style="display: inline-flex; align-items: center; gap: 4px; padding: 6px 12px; border-radius: 6px; background: #ecfdf5; color: #16a34a; border: 1px solid #a7f3d0; font-size: 12px; font-weight: 600; cursor: pointer;">
                                                <i data-lucide="user-check" style="width: 14px; height: 14px;"></i> Activate
                                            </button>
                                        @endif
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="padding: 40px; text-align: center; color: var(--text-muted);">
                                <i data-lucide="users" style="width: 36px; height: 36px; margin: 0 auto 10px; color: var(--text-muted); display: block;"></i>
                                <strong style="display: block; font-size: 15px; margin-bottom: 4px; color: var(--text-dark);">No Staff Accounts Found</strong>
                                @if(!empty($search))
                                    No staff accounts match "{{ $search }}". Try clearing your search.
                                @else
                                    No staff members are registered in the system yet. Click "Create New Staff" to add one.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($staffMembers->hasPages())
            <div style="padding: 16px 24px; border-top: 1px solid var(--border);">
                {{ $staffMembers->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
