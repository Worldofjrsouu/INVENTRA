@extends('layouts.app')

@section('content')
<div class="container" style="width: 100%; max-width: 100%; margin: 0; padding: 30px; box-sizing: border-box;">

    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; margin-bottom: 25px;">
        <div>
            <h1 style="font-size: 28px; font-weight: 800; color: var(--text-dark); margin: 0 0 6px 0;">Supplier Directory</h1>
            <p style="color: var(--text-muted); font-size: 14px; margin: 0;">View verified product suppliers and contact information.</p>
        </div>

        <a href="{{ route('staff.dashboard') }}" style="display: inline-flex; align-items: center; gap: 8px; background: #0f172a; color: white; padding: 10px 18px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 13px;">
            <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i> Dashboard
        </a>
    </div>

    <div class="card" style="background: var(--card-bg); border-radius: 14px; padding: 26px; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04); border: 1px solid var(--border);">

        <!-- SEARCH FORM -->
        <form action="{{ route('staff.suppliers.index') }}" method="GET" style="display: flex; gap: 12px; margin-bottom: 24px; flex-wrap: wrap;">
            <input type="text" name="search" placeholder="Search supplier or contact person..." value="{{ $search }}" style="flex: 1; min-width: 220px; padding: 11px 15px; border: 1px solid var(--border); border-radius: 8px; font-size: 16px; background: var(--input-bg); color: var(--text-dark);">
            <button type="submit" style="display: inline-flex; align-items: center; gap: 8px; background: #2563eb; color: white; border: none; padding: 11px 22px; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 16px;">
                <i data-lucide="search" style="width: 16px; height: 16px;"></i> Search
            </button>
            @if($search)
                <a href="{{ route('staff.suppliers.index') }}" style="display: inline-flex; align-items: center; gap: 6px; background: transparent; color: var(--text-muted); border: 1px solid var(--border); padding: 11px 16px; border-radius: 8px; text-decoration: none; font-size: 13px; font-weight: 600;">
                    <i data-lucide="x" style="width: 15px; height: 15px;"></i> Clear
                </a>
            @endif
        </form>

        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; min-width: 700px; font-size: 16px;">
                <thead>
                    <tr style="border-bottom: 1px solid var(--border);">
                        <th style="padding: 14px 16px; text-align: left; font-size: 15px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">ID</th>
                        <th style="padding: 14px 16px; text-align: left; font-size: 15px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">Supplier Name</th>
                        <th style="padding: 14px 16px; text-align: left; font-size: 15px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">Contact Person</th>
                        <th style="padding: 14px 16px; text-align: left; font-size: 15px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">Phone Number</th>
                        <th style="padding: 14px 16px; text-align: left; font-size: 15px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">Email</th>
                        <th style="padding: 14px 16px; text-align: left; font-size: 15px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">Details</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($suppliers as $supplier)
                        <tr style="border-bottom: 1px solid var(--border);">
                            <td style="padding: 14px 16px; font-weight: 700; color: #2563eb; font-size: 14px;">#{{ $supplier->id }}</td>
                            <td style="padding: 14px 16px; font-weight: 600; color: var(--text-dark); font-size: 14px;">
                                <a href="{{ route('staff.suppliers.show', $supplier) }}" style="color: inherit; text-decoration: none;">
                                    {{ $supplier->supplier_name }}
                                </a>
                            </td>
                            <td style="padding: 14px 16px; color: var(--text-muted); font-size: 14px;">{{ $supplier->contact_person ?? 'N/A' }}</td>
                            <td style="padding: 14px 16px; color: var(--text-muted); font-size: 14px;">{{ $supplier->phone_number ?? 'N/A' }}</td>
                            <td style="padding: 14px 16px; color: var(--text-muted); font-size: 14px;">{{ $supplier->email ?? 'N/A' }}</td>
                            <td style="padding: 14px 16px;">
                                <a href="{{ route('staff.suppliers.show', $supplier) }}" style="display: inline-flex; align-items: center; gap: 6px; background: #eff6ff; color: #2563eb; padding: 6px 12px; border-radius: 6px; text-decoration: none; font-weight: 600; font-size: 13px; border: 1px solid #dbeafe;">
                                    <i data-lucide="eye" style="width: 14px; height: 14px;"></i> View Profile
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 30px; color: var(--text-muted);">
                                No suppliers found matching your query.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div style="margin-top: 18px;">
            {{ $suppliers->links('vendor.pagination.custom') }}
        </div>
    </div>

</div>
@endsection
