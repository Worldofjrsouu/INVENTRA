@extends('layouts.app')

@section('title', 'User Account Management')

@section('content')
<div class="container" style="max-width: 1240px; margin: 28px auto; padding: 0 24px 40px;">

    <!-- PAGE HEADER -->
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; margin-bottom: 24px;">
        <div>
            <h1 style="font-size: 28px; font-weight: 800; color: var(--text-dark); margin: 0 0 6px 0;">User Account Management</h1>
            <p style="color: var(--text-muted); font-size: 14px; margin: 0;">Create, edit, activate, deactivate, and manage Admin, Inventory Staff, and Procurement Officer accounts in one place.</p>
        </div>

        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <a href="{{ route('admin.staff.create') }}" style="display: inline-flex; align-items: center; gap: 8px; background: #2563eb; color: white; padding: 10px 18px; border-radius: 9px; text-decoration: none; font-weight: 700; font-size: 13.5px;">
                <i data-lucide="user-plus" style="width: 16px; height: 16px;"></i> Create Account
            </a>
            <a href="{{ route('dashboard') }}" style="display: inline-flex; align-items: center; gap: 8px; background: var(--card-bg); color: var(--text-dark); border: 1px solid var(--border); padding: 10px 16px; border-radius: 9px; text-decoration: none; font-weight: 600; font-size: 13.5px;">
                <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i> Dashboard
            </a>
        </div>
    </div>

    @if(session('success'))
        <div style="background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; padding: 14px 18px; border-radius: 10px; margin-bottom: 20px; font-size: 14px; display: flex; align-items: center; gap: 10px;">
            <i data-lucide="check-circle-2" style="width: 18px; height: 18px; flex-shrink: 0;"></i>
            <span>{{ session('success') }}</span>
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

    <!-- STATS OVERVIEW -->
    <div class="inv-kpi-grid" style="margin-bottom: 22px;">
        <div class="inv-kpi-card is-blue">
            <div class="inv-kpi-label">Total Accounts</div>
            <div class="inv-kpi-value">{{ $stats['total'] }}</div>
            <div class="inv-kpi-sub">{{ $stats['admins'] }} Admin · {{ $stats['staff'] }} Staff · {{ $stats['procurement'] }} Procurement</div>
        </div>
        <div class="inv-kpi-card is-slate">
            <div class="inv-kpi-label">Active Accounts</div>
            <div class="inv-kpi-value" style="color: #16a34a;">{{ $stats['active'] }}</div>
            <div class="inv-kpi-sub">Permitted to sign in</div>
        </div>
        <div class="inv-kpi-card is-amber">
            <div class="inv-kpi-label">Inactive Accounts</div>
            <div class="inv-kpi-value" style="color: #dc2626;">{{ $stats['inactive'] }}</div>
            <div class="inv-kpi-sub">Sign-in blocked</div>
        </div>
        <div class="inv-kpi-card is-navy">
            <div class="inv-kpi-label">Administrators</div>
            <div class="inv-kpi-value">{{ $stats['admins'] }}</div>
            <div class="inv-kpi-sub">Protected role management</div>
        </div>
    </div>

    <!-- FILTER & SEARCH -->
    <div class="card" style="background: var(--card-bg); padding: 18px 20px; margin-bottom: 20px;">
        <form method="GET" action="{{ route('admin.staff.index') }}" style="display: flex; gap: 12px; align-items: center; flex-wrap: wrap;">
            <div style="flex: 1; min-width: 240px; position: relative;">
                <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Search by full name or email address..."
                    style="width: 100%; padding: 10px 14px 10px 38px; border: 1px solid var(--border); border-radius: 8px; font-size: 14.5px; background: var(--input-bg); color: var(--text-dark); box-sizing: border-box;">
                <i data-lucide="search" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); width: 16px; height: 16px; color: var(--text-muted);"></i>
            </div>

            <select name="role" aria-label="Filter by role" style="padding: 10px 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 14px; background: var(--input-bg); color: var(--text-dark);">
                <option value="all" {{ ($roleFilter ?? 'all') === 'all' ? 'selected' : '' }}>All Roles</option>
                <option value="admin" {{ ($roleFilter ?? 'all') === 'admin' ? 'selected' : '' }}>Admin</option>
                <option value="staff" {{ ($roleFilter ?? 'all') === 'staff' ? 'selected' : '' }}>Inventory Staff</option>
                <option value="procurement" {{ ($roleFilter ?? 'all') === 'procurement' ? 'selected' : '' }}>Procurement Officer</option>
            </select>

            <select name="status" aria-label="Filter by status" style="padding: 10px 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 14px; background: var(--input-bg); color: var(--text-dark);">
                <option value="all" {{ ($statusFilter ?? 'all') === 'all' ? 'selected' : '' }}>All Statuses</option>
                <option value="active" {{ ($statusFilter ?? 'all') === 'active' ? 'selected' : '' }}>Active</option>
                <option value="inactive" {{ ($statusFilter ?? 'all') === 'inactive' ? 'selected' : '' }}>Inactive</option>
            </select>

            <button type="submit" style="display: inline-flex; align-items: center; gap: 6px; background: #2563eb; color: white; border: none; padding: 10px 18px; border-radius: 8px; font-weight: 700; font-size: 13.5px; cursor: pointer;">
                Filter
            </button>

            @if(!empty($search) || (($roleFilter ?? 'all') !== 'all') || (($statusFilter ?? 'all') !== 'all'))
                <a href="{{ route('admin.staff.index') }}" style="padding: 10px 14px; border: 1px solid var(--border); border-radius: 8px; color: var(--text-muted); text-decoration: none; font-weight: 600; font-size: 13.5px;">
                    Clear
                </a>
            @endif
        </form>
    </div>

    <!-- UNIFIED USER ACCOUNTS TABLE -->
    <div class="card" style="background: var(--card-bg); overflow: hidden; padding: 0;">
        <div style="padding: 18px 22px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
            <h2 style="font-size: 18px; font-weight: 700; color: var(--text-dark); margin: 0;">User Accounts Directory</h2>
            <span style="font-size: 13px; color: var(--text-muted);">Showing {{ $staffMembers->total() }} account(s)</span>
        </div>

        <div style="width: 100%; overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; min-width: 820px;">
                <thead>
                    <tr style="border-bottom: 1px solid var(--border); text-align: left;">
                        <th style="padding: 13px 18px;">Full Name</th>
                        <th style="padding: 13px 18px;">Email Address</th>
                        <th style="padding: 13px 18px;">Account Role</th>
                        <th style="padding: 13px 18px;">Account Status</th>
                        <th style="padding: 13px 18px;">Date Created</th>
                        <th style="padding: 13px 18px; text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($staffMembers as $account)
                        <tr style="border-bottom: 1px solid var(--border);">
                            <td style="padding: 14px 18px;">
                                <div style="display: flex; align-items: center; gap: 11px;">
                                    <div style="width: 34px; height: 34px; border-radius: 50%; background: rgba(37,99,235,0.12); color: #2563eb; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 14px; flex-shrink: 0;">
                                        {{ strtoupper(substr($account->name, 0, 1)) }}
                                    </div>
                                    <span style="font-weight: 700; color: var(--text-dark);">{{ $account->name }}</span>
                                </div>
                            </td>
                            <td style="padding: 14px 18px; color: var(--text-muted);">{{ $account->email }}</td>
                            <td style="padding: 14px 18px;">
                                @if($account->role === 'admin')
                                    <span style="display: inline-block; padding: 4px 10px; border-radius: 6px; font-size: 12px; font-weight: 700; background: #0f172a; color: #f8fafc;">Admin</span>
                                @elseif($account->role === 'procurement')
                                    <span style="display: inline-block; padding: 4px 10px; border-radius: 6px; font-size: 12px; font-weight: 700; background: rgba(14,165,233,0.16); color: #0284c7;">Procurement Officer</span>
                                @else
                                    <span style="display: inline-block; padding: 4px 10px; border-radius: 6px; font-size: 12px; font-weight: 700; background: rgba(37,99,235,0.12); color: #2563eb;">Inventory Staff</span>
                                @endif
                            </td>
                            <td style="padding: 14px 18px;">
                                @if(($account->status ?? 'active') === 'active')
                                    <span style="display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 700; background: #ecfdf5; color: #047857;">
                                        <span style="width: 6px; height: 6px; border-radius: 50%; background: #10b981;"></span> Active
                                    </span>
                                @else
                                    <span style="display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 700; background: #fef2f2; color: #b91c1c;">
                                        <span style="width: 6px; height: 6px; border-radius: 50%; background: #ef4444;"></span> Inactive
                                    </span>
                                @endif
                            </td>
                            <td style="padding: 14px 18px; font-size: 13px; color: var(--text-muted); white-space: nowrap;">
                                {{ $account->created_at ? $account->created_at->format('M d, Y') : '—' }}
                            </td>
                            <td style="padding: 14px 18px; text-align: right; white-space: nowrap;">
                                <div style="display: inline-flex; align-items: center; gap: 8px;">
                                    <a href="{{ route('admin.staff.edit', $account) }}" style="display: inline-flex; align-items: center; gap: 4px; padding: 6px 12px; border-radius: 6px; background: rgba(37,99,235,0.1); color: #2563eb; text-decoration: none; font-size: 12.5px; font-weight: 600;">
                                        <i data-lucide="edit-3" style="width: 14px; height: 14px;"></i> Edit
                                    </a>

                                    <form method="POST" action="{{ route('admin.staff.toggle-status', $account) }}" style="display: inline;" onsubmit="return confirm('Are you sure you want to {{ ($account->status ?? 'active') === 'active' ? 'deactivate' : 'activate' }} {{ $account->name }}?');">
                                        @csrf
                                        @method('PATCH')
                                        @if(($account->status ?? 'active') === 'active')
                                            <button type="submit" style="display: inline-flex; align-items: center; gap: 4px; padding: 6px 12px; border-radius: 6px; background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; font-size: 12px; font-weight: 600; cursor: pointer;">
                                                <i data-lucide="user-x" style="width: 14px; height: 14px;"></i> Deactivate
                                            </button>
                                        @else
                                            <button type="submit" style="display: inline-flex; align-items: center; gap: 4px; padding: 6px 12px; border-radius: 6px; background: #ecfdf5; color: #16a34a; border: 1px solid #a7f3d0; font-size: 12px; font-weight: 600; cursor: pointer;">
                                                <i data-lucide="user-check" style="width: 14px; height: 14px;"></i> Activate
                                            </button>
                                        @endif
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="padding: 36px; text-align: center; color: var(--text-muted);">
                                No user accounts matched your current filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($staffMembers->hasPages())
            <div style="padding: 16px 22px; border-top: 1px solid var(--border);">
                {{ $staffMembers->links('vendor.pagination.custom') }}
            </div>
        @endif
    </div>

</div>
@endsection
