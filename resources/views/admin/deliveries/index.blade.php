@extends('layouts.app')

@section('title', 'Supplier Delivery Oversight')

@section('content')
<div class="container" style="width: 100%; max-width: 100%; margin: 0; padding: 28px; box-sizing: border-box;">

    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; margin-bottom: 22px;">
        <div>
            <h1 style="margin: 0 0 4px; color: var(--text-dark);">Supplier Delivery Monitoring Oversight</h1>
            <p style="margin: 0; font-size: 14px; color: var(--text-muted);">End-to-end visibility of Procurement delivery schedules, Staff physical verification, discrepancies, and linked stock-in transactions.</p>
        </div>
        <a href="{{ route('dashboard') }}" style="display: inline-flex; align-items: center; gap: 7px; background: var(--card-bg); color: var(--text-dark); border: 1px solid var(--border); padding: 10px 16px; border-radius: 9px; text-decoration: none; font-weight: 600; font-size: 13.5px;">
            <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i> Dashboard
        </a>
    </div>

    @if(session('success'))
        <div style="background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; padding: 13px 16px; border-radius: 10px; margin-bottom: 18px; font-size: 14px; font-weight: 600;">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div style="background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; padding: 13px 16px; border-radius: 10px; margin-bottom: 18px; font-size: 14px;">
            <strong>Error:</strong> {{ $errors->first() }}
        </div>
    @endif

    @if(!$tableReady)
        <div style="background: #fef3c7; color: #92400e; border: 1px solid #fde68a; padding: 14px 18px; border-radius: 10px; margin-bottom: 18px; font-size: 14px;">
            <strong>Pending Migration:</strong> The <code>supplier_deliveries</code> table has not been migrated yet.
        </div>
    @endif

    <div class="inv-kpi-grid" style="margin-bottom: 22px;">
        <div class="inv-kpi-card is-slate">
            <div class="inv-kpi-label">Pending</div>
            <div class="inv-kpi-value">{{ $stats['pending'] }}</div>
            <div class="inv-kpi-sub">Scheduled deliveries</div>
        </div>
        <div class="inv-kpi-card is-blue">
            <div class="inv-kpi-label">In Transit</div>
            <div class="inv-kpi-value">{{ $stats['in_transit'] }}</div>
            <div class="inv-kpi-sub">En route</div>
        </div>
        <div class="inv-kpi-card is-amber">
            <div class="inv-kpi-label">Delayed</div>
            <div class="inv-kpi-value" style="color: #b45309;">{{ $stats['delayed'] }}</div>
            <div class="inv-kpi-sub">Needs follow-up</div>
        </div>
        <div class="inv-kpi-card is-navy">
            <div class="inv-kpi-label">Received / Partial</div>
            <div class="inv-kpi-value">{{ $stats['received'] }} / {{ $stats['partially_received'] ?? 0 }}</div>
            <div class="inv-kpi-sub">{{ $stats['open_discrepancies'] ?? 0 }} open discrepancy(s)</div>
        </div>
    </div>

    <div class="card" style="background: var(--card-bg); padding: 22px;">
        <form method="GET" action="{{ route('admin.deliveries.index') }}" style="display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 18px; align-items: center;">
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

            @if($hasDiscrepancyCol ?? false)
                <select name="discrepancy" style="padding: 10px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">
                    <option value="all" {{ ($discrepancyFilter ?? 'all') === 'all' ? 'selected' : '' }}>All Discrepancies</option>
                    <option value="open" {{ ($discrepancyFilter ?? 'all') === 'open' ? 'selected' : '' }}>Escalated (Open)</option>
                    <option value="resolved" {{ ($discrepancyFilter ?? 'all') === 'resolved' ? 'selected' : '' }}>Resolved</option>
                </select>
            @endif

            <button type="submit" style="background: #2563eb; color: #ffffff; border: none; padding: 10px 18px; border-radius: 8px; font-weight: 700; cursor: pointer;">Filter</button>
            @if($search !== '' || $statusFilter !== 'all' || ($discrepancyFilter ?? 'all') !== 'all')
                <a href="{{ route('admin.deliveries.index') }}" style="padding: 10px 14px; border: 1px solid var(--border); border-radius: 8px; color: var(--text-muted); text-decoration: none; font-weight: 600;">Clear</a>
            @endif
        </form>

        <div style="width: 100%; overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; min-width: 920px;">
                <thead>
                    <tr style="border-bottom: 1px solid var(--border); text-align: left;">
                        <th style="padding: 12px;">ID / Ref</th>
                        <th style="padding: 12px;">Product &amp; Supplier</th>
                        <th style="padding: 12px;">Expected / Actual</th>
                        <th style="padding: 12px;">Status</th>
                        <th style="padding: 12px;">Coordinated By</th>
                        <th style="padding: 12px;">Verified By</th>
                        <th style="padding: 12px;">Stock-In Tx &amp; Discrepancy</th>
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
                            <td style="padding: 13px 12px;">
                                <strong>{{ number_format($delivery->expected_quantity) }}</strong>
                                /
                                <strong>{{ $delivery->actual_received_quantity !== null ? number_format($delivery->actual_received_quantity) : '—' }}</strong>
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
                            <td style="padding: 13px 12px; font-size: 13px;">
                                {{ $delivery->creator?->name ?? '—' }}
                                <div style="font-size: 11.5px; color: var(--text-muted);">Due {{ $delivery->expected_delivery_date?->format('M d, Y') }}</div>
                                @if($delivery->isOverdue())
                                    <div style="font-size: 11.5px; font-weight: 700; color: #dc2626;">Overdue by {{ $delivery->daysOverdue() }} day(s)</div>
                                @endif
                            </td>
                            <td style="padding: 13px 12px; font-size: 13px;">
                                {{ $delivery->receiver?->name ?? '—' }}
                                @if($delivery->received_at)
                                    <div style="font-size: 11.5px; color: var(--text-muted);">{{ $delivery->received_at->format('M d, Y h:i A') }}</div>
                                @endif
                            </td>
                            <td style="padding: 13px 12px; font-size: 12.5px;">
                                @if($delivery->inventory_transaction_id)
                                    <span style="font-weight: 700; color: #16a34a;">Tx #{{ $delivery->inventory_transaction_id }}</span>
                                @else
                                    <span style="color: var(--text-muted);">Not stocked in</span>
                                @endif
                                @if($delivery->hasDiscrepancy())
                                    <div style="margin-top: 4px;">
                                        @if($delivery->hasOpenDiscrepancy())
                                            <span style="display:inline-block; padding:2px 8px; border-radius:999px; font-size:11px; font-weight:700; background:#fee2e2; color:#dc2626;">Escalated (Open)</span>
                                        @elseif(($delivery->discrepancy_status ?? '') === 'resolved')
                                            <span style="display:inline-block; padding:2px 8px; border-radius:999px; font-size:11px; font-weight:700; background:#dcfce7; color:#15803d;">Resolved</span>
                                        @endif
                                    </div>
                                @endif
                                @if($delivery->discrepancy_notes)
                                    <div style="color: #dc2626; margin-top: 2px;">{{ \Illuminate\Support\Str::limit($delivery->discrepancy_notes, 70) }}</div>
                                @endif
                                @if(($delivery->discrepancy_status ?? '') === 'resolved' && $delivery->discrepancy_resolution_notes)
                                    <div style="color: #15803d; margin-top: 2px;">
                                        Resolution ({{ $delivery->discrepancyResolver?->name ?? 'Admin' }}): {{ \Illuminate\Support\Str::limit($delivery->discrepancy_resolution_notes, 70) }}
                                    </div>
                                @endif
                                @if($delivery->hasOpenDiscrepancy())
                                    <button type="button"
                                        onclick='openResolveDiscrepancyModal(@json($delivery->id), @json($delivery->product?->product_name ?? "Product"), @json($delivery->discrepancy_notes ?? ""))'
                                        style="margin-top: 6px; background: #2563eb; color: #ffffff; border: none; padding: 5px 10px; border-radius: 6px; font-size: 11.5px; font-weight: 700; cursor: pointer;">
                                        Resolve Discrepancy
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="padding: 32px; text-align: center; color: var(--text-muted);">No supplier delivery monitoring records yet.</td>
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

<!-- ADMIN RESOLVE DISCREPANCY MODAL -->
<div id="resolveDiscrepancyModal" style="display:none; position:fixed; inset:0; z-index:2000; background:rgba(15,23,42,0.6); backdrop-filter:blur(4px); align-items:center; justify-content:center; padding:16px;">
    <div style="background:var(--card-bg); border:1px solid var(--border); border-radius:14px; width:100%; max-width:500px; padding:24px;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; padding-bottom:12px; border-bottom:1px solid var(--border);">
            <h3 id="resolveModalTitle" style="margin:0; color:var(--text-dark);">Resolve Delivery Discrepancy</h3>
            <button type="button" onclick="closeResolveDiscrepancyModal()" style="background:none; border:none; font-size:22px; cursor:pointer; color:var(--text-muted);">&times;</button>
        </div>
        <p id="resolveStaffNote" style="margin:0 0 14px; font-size:13px; color:#dc2626;"></p>
        <form id="resolveDiscrepancyForm" method="POST">
            @csrf
            <div style="margin-bottom:18px;">
                <label for="discrepancy_resolution_notes" style="display:block; font-weight:700; color:var(--text-dark); margin-bottom:6px;">Admin Resolution Notes *</label>
                <textarea id="discrepancy_resolution_notes" name="discrepancy_resolution_notes" rows="3" required maxlength="1000" placeholder="Record supplier credit/replacement agreement or audit decision..."
                    style="width:100%; padding:10px 12px; border:1px solid var(--border); border-radius:8px; background:var(--input-bg); color:var(--text-dark); font-family:inherit; box-sizing:border-box;"></textarea>
            </div>
            <div style="display:flex; justify-content:flex-end; gap:10px;">
                <button type="button" onclick="closeResolveDiscrepancyModal()" style="padding:10px 16px; border-radius:8px; border:1px solid var(--border); background:transparent; color:var(--text-dark); font-weight:600; cursor:pointer;">Cancel</button>
                <button type="submit" style="background:#16a34a; color:#ffffff; border:none; padding:10px 18px; border-radius:8px; font-weight:700; cursor:pointer;">Mark Resolved</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openResolveDiscrepancyModal(id, productName, staffNote) {
        document.getElementById('resolveDiscrepancyForm').action = "{{ url('/deliveries') }}/" + id + "/resolve-discrepancy";
        document.getElementById('resolveModalTitle').textContent = 'Resolve Discrepancy — Delivery #' + id + ' (' + productName + ')';
        document.getElementById('resolveStaffNote').textContent = staffNote ? ('Reported Discrepancy: ' + staffNote) : '';
        document.getElementById('resolveDiscrepancyModal').style.display = 'flex';
    }
    function closeResolveDiscrepancyModal() {
        document.getElementById('resolveDiscrepancyModal').style.display = 'none';
    }
</script>
@endsection
