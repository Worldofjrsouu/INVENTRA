@extends('layouts.app')

@section('title', 'Suppliers')

@section('content')
<div class="container" style="width: 100%; max-width: 100%; margin: 0; padding: 28px; box-sizing: border-box;">

    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; margin-bottom: 22px;">
        <div>
            <h1 style="margin: 0 0 4px; color: var(--text-dark);">Supplier Management</h1>
            <p style="margin: 0; font-size: 14px; color: var(--text-muted);">Maintain supplier contact details and coordinate supplement deliveries.</p>
        </div>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <a href="{{ route('procurement.supplier-recommendations.create') }}" style="display: inline-flex; align-items: center; gap: 7px; background: #2563eb; color: #ffffff; padding: 10px 18px; border-radius: 9px; text-decoration: none; font-weight: 700; font-size: 13.5px;">
                <i data-lucide="send" style="width: 16px; height: 16px;"></i> Recommend Supplier
            </a>
            <a href="{{ route('procurement.supplier-recommendations.index') }}" style="display: inline-flex; align-items: center; gap: 7px; background: var(--card-bg); color: var(--text-dark); border: 1px solid var(--border); padding: 10px 16px; border-radius: 9px; text-decoration: none; font-weight: 600; font-size: 13.5px;">
                <i data-lucide="clipboard-list" style="width: 16px; height: 16px;"></i> My Recommendations
            </a>
            <a href="{{ route('procurement.dashboard') }}" style="display: inline-flex; align-items: center; gap: 7px; background: var(--card-bg); color: var(--text-dark); border: 1px solid var(--border); padding: 10px 16px; border-radius: 9px; text-decoration: none; font-weight: 600; font-size: 13.5px;">
                <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i> Dashboard
            </a>
        </div>
    </div>

    @if(session('success'))
        <div style="background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; padding: 13px 16px; border-radius: 10px; margin-bottom: 18px; font-size: 14px; font-weight: 600;">
            ✓ {{ session('success') }}
        </div>
    @endif

    <div class="card" style="background: var(--card-bg); padding: 22px;">
        <form method="GET" action="{{ route('procurement.suppliers.index') }}" style="display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 20px;">
            <input type="text" name="search" value="{{ $search }}" placeholder="Search supplier name, contact person, phone, or email..."
                style="flex: 1; min-width: 240px; padding: 10px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">
            <button type="submit" style="background: #2563eb; color: #ffffff; border: none; padding: 10px 18px; border-radius: 8px; font-weight: 700; cursor: pointer;">Search</button>
            @if($search !== '')
                <a href="{{ route('procurement.suppliers.index') }}" style="padding: 10px 14px; border: 1px solid var(--border); border-radius: 8px; color: var(--text-muted); text-decoration: none; font-weight: 600;">Clear</a>
            @endif
        </form>

        <div style="width: 100%; overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; min-width: 780px;">
                <thead>
                    <tr style="border-bottom: 1px solid var(--border); text-align: left;">
                        <th style="padding: 12px 14px;">Supplier Name</th>
                        <th style="padding: 12px 14px;">Contact Person</th>
                        <th style="padding: 12px 14px;">Phone / Email</th>
                        <th style="padding: 12px 14px;">Supplied Products</th>
                        <th style="padding: 12px 14px;">Replenishment</th>
                        <th style="padding: 12px 14px; text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($suppliers as $supplier)
                        <tr style="border-bottom: 1px solid var(--border);">
                            <td style="padding: 13px 14px; font-weight: 700; color: var(--text-dark);">
                                <a href="{{ route('procurement.suppliers.show', $supplier) }}" style="color: inherit; text-decoration: none;">
                                    {{ $supplier->supplier_name }}
                                </a>
                            </td>
                            <td style="padding: 13px 14px; color: var(--text-muted);">{{ $supplier->contact_person ?: '—' }}</td>
                            <td style="padding: 13px 14px; font-size: 13px;">
                                <div>{{ $supplier->phone_number ?: '—' }}</div>
                                <div style="color: var(--text-muted);">{{ $supplier->email ?: '' }}</div>
                            </td>
                            <td style="padding: 13px 14px; font-weight: 600;">{{ $supplier->products_count }}</td>
                            <td style="padding: 13px 14px;">
                                @if($supplier->low_stock_products_count > 0)
                                    <span style="display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 700; background: #fef3c7; color: #b45309;">
                                        {{ $supplier->low_stock_products_count }} Low/Out
                                    </span>
                                @else
                                    <span style="display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 700; background: #dcfce7; color: #15803d;">
                                        Healthy
                                    </span>
                                @endif
                            </td>
                            <td style="padding: 13px 14px; text-align: right; white-space: nowrap;">
                                <a href="{{ route('procurement.suppliers.show', $supplier) }}" style="display: inline-flex; align-items: center; padding: 6px 12px; border-radius: 7px; border: 1px solid var(--border); color: var(--text-dark); text-decoration: none; font-size: 13px; font-weight: 600; margin-right: 6px;">View Profile</a>
                                <a href="{{ route('procurement.suppliers.edit', $supplier) }}" style="display: inline-flex; align-items: center; padding: 6px 12px; border-radius: 7px; background: rgba(37,99,235,0.1); color: #2563eb; text-decoration: none; font-size: 13px; font-weight: 600;">Edit</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="padding: 32px; text-align: center; color: var(--text-muted);">No suppliers found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($suppliers->hasPages())
            <div style="margin-top: 18px;">
                {{ $suppliers->links('vendor.pagination.custom') }}
            </div>
        @endif
    </div>

</div>
@endsection
