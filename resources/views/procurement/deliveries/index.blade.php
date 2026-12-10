@extends('layouts.app')

@section('title', 'Supplier Deliveries')

@section('content')
<div class="container" style="width: 100%; max-width: 100%; margin: 0; padding: 28px; box-sizing: border-box;">

    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; margin-bottom: 22px;">
        <div>
            <h1 style="margin: 0 0 4px; color: var(--text-dark);">Supplier Delivery Monitoring</h1>
            <p style="margin: 0; font-size: 14px; color: var(--text-muted);">Coordinate incoming supplement deliveries and track progress. Physical stock-in confirmation is performed by Inventory Staff.</p>
        </div>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <a href="{{ route('procurement.deliveries.create') }}" style="display: inline-flex; align-items: center; gap: 7px; background: #2563eb; color: #ffffff; padding: 10px 18px; border-radius: 9px; text-decoration: none; font-weight: 700; font-size: 13.5px;">
                <i data-lucide="plus" style="width: 16px; height: 16px;"></i> Record Delivery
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

    @if(!$tableReady)
        <div style="background: #fef3c7; color: #92400e; border: 1px solid #fde68a; padding: 14px 18px; border-radius: 10px; margin-bottom: 18px; font-size: 14px;">
            <strong>Pending Migration:</strong> The <code>supplier_deliveries</code> table has not been migrated yet. Run <code>php artisan migrate</code> when approved.
        </div>
    @endif

    <!-- STATUS SUMMARY -->
    <div class="inv-kpi-grid" style="margin-bottom: 22px;">
        <div class="inv-kpi-card is-slate">
            <div class="inv-kpi-label">Pending</div>
            <div class="inv-kpi-value">{{ $stats['pending'] }}</div>
            <div class="inv-kpi-sub">Scheduled with supplier</div>
        </div>
        <div class="inv-kpi-card is-blue">
            <div class="inv-kpi-label">In Transit</div>
            <div class="inv-kpi-value">{{ $stats['in_transit'] }}</div>
            <div class="inv-kpi-sub">On the way to gym</div>
        </div>
        <div class="inv-kpi-card is-amber">
            <div class="inv-kpi-label">Delayed</div>
            <div class="inv-kpi-value" style="color: #b45309;">{{ $stats['delayed'] }}</div>
            <div class="inv-kpi-sub">Requires supplier follow-up</div>
        </div>
        <div class="inv-kpi-card is-navy">
            <div class="inv-kpi-label">Received / Partial</div>
            <div class="inv-kpi-value">{{ $stats['received'] }} / {{ $stats['partially_received'] ?? 0 }}</div>
            <div class="inv-kpi-sub">{{ $stats['open_discrepancies'] ?? 0 }} open discrepancy(s)</div>
        </div>
    </div>

    <div class="card" style="background: var(--card-bg); padding: 22px;">
        <form method="GET" action="{{ route('procurement.deliveries.index') }}" style="display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 18px; align-items: center;">
            <input type="text" name="search" value="{{ $search }}" placeholder="Search supplier, product, reference, or notes..."
                style="flex: 1; min-width: 220px; padding: 10px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">

            <select name="status" style="padding: 10px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">
                <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>All Statuses</option>
                <option value="pending" {{ $statusFilter === 'pending' ? 'selected' : '' }}>Pending</option>
                <option value="in_transit" {{ $statusFilter === 'in_transit' ? 'selected' : '' }}>In Transit</option>
                <option value="delayed" {{ $statusFilter === 'delayed' ? 'selected' : '' }}>Delayed</option>
                <option value="partially_received" {{ $statusFilter === 'partially_received' ? 'selected' : '' }}>Partially Received</option>
                <option value="overdue" {{ $statusFilter === 'overdue' ? 'selected' : '' }}>Overdue ({{ $stats['overdue'] ?? 0 }})</option>
                <option value="received" {{ $statusFilter === 'received' ? 'selected' : '' }}>Received</option>
            </select>

            <button type="submit" style="background: #2563eb; color: #ffffff; border: none; padding: 10px 18px; border-radius: 8px; font-weight: 700; cursor: pointer;">Filter</button>
            @if($search !== '' || $statusFilter !== 'all')
                <a href="{{ route('procurement.deliveries.index') }}" style="padding: 10px 14px; border: 1px solid var(--border); border-radius: 8px; color: var(--text-muted); text-decoration: none; font-weight: 600;">Clear</a>
            @endif
        </form>

        <div style="width: 100%; overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; min-width: 860px;">
                <thead>
                    <tr style="border-bottom: 1px solid var(--border); text-align: left;">
                        <th style="padding: 12px;">ID / Ref</th>
                        <th style="padding: 12px;">Supplier &amp; Product</th>
                        <th style="padding: 12px;">Expected Qty</th>
                        <th style="padding: 12px;">Actual Received</th>
                        <th style="padding: 12px;">Expected Date</th>
                        <th style="padding: 12px;">Status</th>
                        <th style="padding: 12px;">Notes / Discrepancy</th>
                        <th style="padding: 12px; text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($deliveries as $delivery)
                        <tr style="border-bottom: 1px solid var(--border);">
                            <td style="padding: 13px 12px; font-weight: 700;">
                                #{{ $delivery->id }}
                                @if($delivery->supplier_reference)
                                    <div style="font-size: 12px; color: var(--text-muted);">{{ $delivery->supplier_reference }}</div>
                                @endif
                            </td>
                            <td style="padding: 13px 12px;">
                                <div style="font-weight: 700; color: var(--text-dark);">{{ $delivery->product?->product_name ?? 'Product' }}</div>
                                <div style="font-size: 12px; color: var(--text-muted);">{{ $delivery->supplier?->supplier_name ?? 'Supplier' }}</div>
                            </td>
                            <td style="padding: 13px 12px; font-weight: 700;">{{ number_format($delivery->expected_quantity) }}</td>
                            <td style="padding: 13px 12px;">
                                @if($delivery->actual_received_quantity !== null)
                                    <strong>{{ number_format($delivery->actual_received_quantity) }}</strong>
                                    @php $diff = $delivery->discrepancyQuantity(); @endphp
                                    @if($diff !== 0)
                                        <span style="display: block; font-size: 12px; font-weight: 700; color: #dc2626;">
                                            ({{ $diff > 0 ? '+' : '' }}{{ $diff }} diff)
                                        </span>
                                    @endif
                                @else
                                    <span style="color: var(--text-muted);">Awaiting Staff</span>
                                @endif
                            </td>
                            <td style="padding: 13px 12px; white-space: nowrap;">
                                {{ $delivery->expected_delivery_date?->format('M d, Y') ?? '—' }}
                                @if($delivery->isOverdue())
                                    <div style="font-size: 11.5px; font-weight: 700; color: #dc2626;">Overdue by {{ $delivery->daysOverdue() }} day(s)</div>
                                @endif
                            </td>
                            <td style="padding: 13px 12px;">
                                @php
                                    $badgeStyle = match($delivery->status) {
                                        'received'           => 'background:#dcfce7;color:#15803d;',
                                        'partially_received' => 'background:#ffedd5;color:#c2410c;',
                                        'delayed'            => 'background:#fee2e2;color:#dc2626;',
                                        'in_transit'         => 'background:#dbeafe;color:#1d4ed8;',
                                        default              => 'background:#fef3c7;color:#b45309;',
                                    };
                                @endphp
                                <span style="display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 700; {{ $badgeStyle }}">
                                    {{ $delivery->statusLabel() }}
                                </span>
                            </td>
                            <td style="padding: 13px 12px; font-size: 12.5px; color: var(--text-muted); max-width: 240px;">
                                @if($delivery->hasDiscrepancy())
                                    <div style="margin-bottom: 3px;">
                                        @if($delivery->hasOpenDiscrepancy())
                                            <span style="display:inline-block; padding:2px 7px; border-radius:999px; font-size:11px; font-weight:700; background:#fee2e2; color:#dc2626;">Escalated (Open)</span>
                                        @elseif(($delivery->discrepancy_status ?? '') === 'resolved')
                                            <span style="display:inline-block; padding:2px 7px; border-radius:999px; font-size:11px; font-weight:700; background:#dcfce7; color:#15803d;">Resolved by Admin</span>
                                        @endif
                                    </div>
                                @endif
                                @if($delivery->discrepancy_notes)
                                    <div style="color: #dc2626; font-weight: 600;">Discrepancy: {{ \Illuminate\Support\Str::limit($delivery->discrepancy_notes, 60) }}</div>
                                @endif
                                <div>{{ $delivery->notes ? \Illuminate\Support\Str::limit($delivery->notes, 60) : '—' }}</div>
                            </td>
                            <td style="padding: 13px 12px; text-align: right;">
                                <a href="{{ route('procurement.deliveries.edit', $delivery) }}" style="display: inline-flex; align-items: center; padding: 6px 12px; border-radius: 7px; background: rgba(37,99,235,0.1); color: #2563eb; text-decoration: none; font-size: 13px; font-weight: 600;">
                                    {{ $delivery->isReceived() ? 'Notes' : 'Update' }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="padding: 32px; text-align: center; color: var(--text-muted);">No supplier delivery records found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($tableReady && method_exists($deliveries, 'hasPages') && $deliveries->hasPages())
            <div style="margin-top: 18px;">
                {{ $deliveries->links('vendor.pagination.custom') }}
            </div>
        @endif
    </div>

</div>
@endsection
