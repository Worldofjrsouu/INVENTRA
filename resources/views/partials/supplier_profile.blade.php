@php
    $isArchived = method_exists($supplier, 'trashed') && $supplier->trashed();

    $indexRoute = match ($role) {
        'admin'       => $isArchived ? route('suppliers.index', ['tab' => 'archived']) : route('suppliers.index'),
        'procurement' => route('procurement.suppliers.index'),
        default       => route('staff.suppliers.index'),
    };

    $showRouteBase = match ($role) {
        'admin'       => route('suppliers.show', $supplier->id),
        'procurement' => route('procurement.suppliers.show', $supplier),
        default       => route('staff.suppliers.show', $supplier),
    };

    $tabUrl = fn (string $tab) => $showRouteBase . '?tab=' . $tab;

    $productShowUrl = fn ($product) => match ($role) {
        'admin'       => route('products.show', $product->id),
        'procurement' => route('procurement.products.show', $product),
        default       => route('staff.products.show', $product),
    };

    $requestShowUrl = function ($req) use ($role) {
        if (!$req) {
            return null;
        }
        return match ($role) {
            'admin'       => route('admin.replenishment-requests.show', $req),
            'procurement' => $req->isApproved() ? route('procurement.replenishment-requests.show', $req) : null,
            default       => ((int) $req->requested_by === (int) auth()->id()) ? route('staff.replenishment-requests.show', $req) : null,
        };
    };

    $deliveryOpenUrl = function ($delivery) use ($role, $supplier) {
        $searchTerm = $delivery->supplier_reference ?: $supplier->supplier_name;

        return match ($role) {
            'admin'       => route('admin.deliveries.index', ['search' => $searchTerm]),
            'procurement' => !$delivery->isReceived()
                ? route('procurement.deliveries.edit', $delivery)
                : route('procurement.deliveries.index', ['search' => $searchTerm]),
            default       => route('staff.deliveries.index', [
                'status' => $delivery->isPartiallyReceived()
                    ? 'partially_received'
                    : ($delivery->isReceived() ? 'received' : 'incoming'),
            ]),
        };
    };

    $deliveryOpenLabel = function ($delivery) use ($role) {
        return match ($role) {
            'procurement' => !$delivery->isReceived() ? 'Manage Delivery' : 'View in Deliveries',
            'staff'       => !$delivery->isReceived() ? 'Verify Delivery' : 'View in Deliveries',
            default       => 'Open Delivery',
        };
    };

    $today = \Illuminate\Support\Carbon::today();
    $soonCutoff = $today->copy()->addDays(60);
@endphp

<style>
    .sp-wrap {
        width: 100%;
        max-width: 1280px;
        margin: 0 auto;
        padding: 24px 20px 40px;
        box-sizing: border-box;
    }
    .sp-topbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 18px;
    }
    .sp-back {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: #2563eb;
        text-decoration: none;
        font-weight: 600;
        font-size: 14px;
    }
    .sp-back:hover {
        text-decoration: underline;
    }
    .sp-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }
    .sp-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 9px 15px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        border: 1px solid transparent;
        line-height: 1.2;
    }
    .sp-btn-primary {
        background: #2563eb;
        color: #ffffff;
    }
    .sp-btn-primary:hover {
        background: #1d4ed8;
    }
    .sp-btn-secondary {
        background: var(--card-bg);
        color: var(--text-dark);
        border-color: var(--border);
    }
    .sp-btn-danger {
        background: rgba(220, 38, 38, 0.12);
        color: #dc2626;
        border-color: rgba(220, 38, 38, 0.3);
    }
    .sp-btn-success {
        background: rgba(22, 163, 74, 0.14);
        color: #16a34a;
        border-color: rgba(22, 163, 74, 0.35);
    }
    .sp-card {
        background: var(--card-bg);
        border: 1px solid var(--border);
        border-radius: 14px;
        padding: 22px 24px;
        margin-bottom: 20px;
    }
    .sp-hero-head {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        flex-wrap: wrap;
        gap: 14px;
        padding-bottom: 18px;
        border-bottom: 1px solid var(--border);
        margin-bottom: 18px;
    }
    .sp-title-row {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }
    .sp-title-row h1 {
        margin: 0;
        font-size: 26px;
        font-weight: 800;
        color: var(--text-dark);
        line-height: 1.2;
    }
    .sp-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
    }
    .sp-badge-green  { background: rgba(22, 163, 74, 0.14); color: #15803d; }
    .sp-badge-red    { background: rgba(220, 38, 38, 0.14); color: #dc2626; }
    .sp-badge-amber  { background: rgba(217, 119, 6, 0.16); color: #b45309; }
    .sp-badge-blue   { background: rgba(37, 99, 235, 0.14); color: #2563eb; }
    .sp-badge-indigo { background: rgba(79, 70, 229, 0.14); color: #4f46e5; }
    .sp-badge-slate  { background: rgba(100, 116, 139, 0.16); color: #475569; }

    html.dark .sp-badge-green, body.dark-mode .sp-badge-green   { color: #4ade80; }
    html.dark .sp-badge-red, body.dark-mode .sp-badge-red       { color: #f87171; }
    html.dark .sp-badge-amber, body.dark-mode .sp-badge-amber   { color: #fbbf24; }
    html.dark .sp-badge-blue, body.dark-mode .sp-badge-blue     { color: #60a5fa; }
    html.dark .sp-badge-indigo, body.dark-mode .sp-badge-indigo { color: #a5b4fc; }
    html.dark .sp-badge-slate, body.dark-mode .sp-badge-slate   { color: #cbd5e1; }

    .sp-meta-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
        gap: 14px 20px;
    }
    .sp-meta-item {
        display: flex;
        flex-direction: column;
        gap: 3px;
        min-width: 0;
    }
    .sp-meta-label {
        font-size: 11.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--text-muted);
    }
    .sp-meta-value {
        font-size: 14px;
        font-weight: 600;
        color: var(--text-dark);
        overflow-wrap: anywhere;
    }
    .sp-kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(155px, 1fr));
        gap: 12px;
        margin-bottom: 20px;
    }
    .sp-kpi {
        background: var(--card-bg);
        border: 1px solid var(--border);
        border-radius: 12px;
        padding: 15px 16px;
        display: flex;
        flex-direction: column;
        gap: 4px;
    }
    .sp-kpi-lbl {
        font-size: 12px;
        font-weight: 600;
        color: var(--text-muted);
    }
    .sp-kpi-num {
        font-size: 24px;
        font-weight: 800;
        color: var(--text-dark);
        line-height: 1.15;
    }
    .sp-kpi-sub {
        font-size: 11.5px;
        color: var(--text-muted);
    }
    .sp-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 18px;
        border-bottom: 1px solid var(--border);
        padding-bottom: 12px;
    }
    .sp-tab {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 8px 14px;
        border-radius: 8px;
        text-decoration: none;
        font-size: 13.5px;
        font-weight: 700;
        color: var(--text-muted);
        border: 1px solid var(--border);
        background: var(--card-bg);
        transition: all 0.15s ease;
    }
    .sp-tab:hover {
        color: var(--text-dark);
        border-color: #2563eb;
    }
    .sp-tab.is-active {
        background: #2563eb;
        color: #ffffff;
        border-color: #2563eb;
    }
    .sp-tab-count {
        font-size: 11.5px;
        padding: 1px 7px;
        border-radius: 999px;
        background: rgba(148, 163, 184, 0.22);
    }
    .sp-tab.is-active .sp-tab-count {
        background: rgba(255, 255, 255, 0.22);
        color: #ffffff;
    }
    .sp-section-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 14px;
    }
    .sp-section-head h2 {
        margin: 0;
        font-size: 17px;
        font-weight: 700;
        color: var(--text-dark);
    }
    .sp-section-head p {
        margin: 2px 0 0;
        font-size: 13px;
        color: var(--text-muted);
    }
    .sp-table-wrap {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    .sp-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 680px;
        font-size: 13.5px;
    }
    .sp-table th {
        text-align: left;
        padding: 11px 12px;
        font-size: 11.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--text-muted);
        border-bottom: 1px solid var(--border);
        white-space: nowrap;
    }
    .sp-table td {
        padding: 12px;
        border-bottom: 1px solid var(--border);
        color: var(--text-dark);
        vertical-align: middle;
    }
    .sp-empty {
        text-align: center;
        padding: 36px 18px;
        color: var(--text-muted);
    }
    .sp-empty strong {
        display: block;
        color: var(--text-dark);
        font-size: 15px;
        margin-bottom: 4px;
    }
    .sp-timeline {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }
    .sp-event {
        border: 1px solid var(--border);
        border-radius: 10px;
        padding: 13px 16px;
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        flex-wrap: wrap;
        gap: 10px;
    }
    .sp-event-main {
        flex: 1;
        min-width: 240px;
    }
    .sp-event-title {
        font-size: 14px;
        font-weight: 700;
        color: var(--text-dark);
        margin: 6px 0 3px;
    }
    .sp-event-detail {
        font-size: 13px;
        color: var(--text-muted);
    }
    .sp-event-meta {
        text-align: right;
        font-size: 12px;
        color: var(--text-muted);
        white-space: nowrap;
    }
    .sp-overview-split {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
        gap: 18px;
    }
    @media (max-width: 640px) {
        .sp-wrap { padding: 14px 12px 30px; }
        .sp-card { padding: 16px; }
        .sp-title-row h1 { font-size: 21px; }
        .sp-event-meta { text-align: left; }
    }
</style>

<div class="sp-wrap">

    {{-- TOP NAVIGATION & ROLE-SCOPED ACTIONS --}}
    <div class="sp-topbar">
        <a href="{{ $indexRoute }}" class="sp-back">
            <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i>
            Back to Suppliers
        </a>

        <div class="sp-actions">
            @if($role === 'admin')
                @if($isArchived)
                    <form action="{{ route('suppliers.restore', $supplier->id) }}" method="POST" style="display: inline;">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="sp-btn sp-btn-success" onclick="return confirm('Restore this supplier to the active list?')">
                            <i data-lucide="rotate-ccw" style="width: 15px; height: 15px;"></i> Restore Supplier
                        </button>
                    </form>
                @else
                    <a href="{{ route('suppliers.edit', $supplier->id) }}" class="sp-btn sp-btn-primary">
                        <i data-lucide="edit-3" style="width: 15px; height: 15px;"></i> Edit Supplier
                    </a>
                    <form action="{{ route('suppliers.destroy', $supplier->id) }}" method="POST" style="display: inline;" onsubmit="return confirm('Archive or delete this supplier? Suppliers with linked products or history will be safely archived.');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="sp-btn sp-btn-danger">
                            <i data-lucide="archive" style="width: 15px; height: 15px;"></i> Archive / Delete
                        </button>
                    </form>
                @endif
            @elseif($role === 'procurement' && !$isArchived)
                <a href="{{ route('procurement.deliveries.create') }}" class="sp-btn sp-btn-secondary">
                    <i data-lucide="truck" style="width: 15px; height: 15px;"></i> Schedule Delivery
                </a>
                <a href="{{ route('procurement.suppliers.edit', $supplier) }}" class="sp-btn sp-btn-primary">
                    <i data-lucide="edit-3" style="width: 15px; height: 15px;"></i> Edit Supplier
                </a>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div style="background: rgba(22, 163, 74, 0.14); color: #15803d; border: 1px solid rgba(22, 163, 74, 0.3); padding: 12px 16px; border-radius: 10px; margin-bottom: 16px; font-size: 13.5px; font-weight: 600;">
            ✓ {{ session('success') }}
        </div>
    @endif

    @if($isArchived)
        <div style="background: rgba(217, 119, 6, 0.14); color: #b45309; border: 1px solid rgba(217, 119, 6, 0.35); padding: 12px 16px; border-radius: 10px; margin-bottom: 16px; font-size: 13.5px; font-weight: 600;">
            Archived Supplier: This supplier was archived on {{ $supplier->deleted_at->format('M d, Y h:i A') }}. All historical products, deliveries, and inventory records remain preserved.
        </div>
    @endif

    {{-- 1. SUPPLIER PROFILE CARD --}}
    <div class="sp-card">
        <div class="sp-hero-head">
            <div>
                <div class="sp-title-row">
                    <h1>{{ $supplier->supplier_name }}</h1>
                    @if($isArchived)
                        <span class="sp-badge sp-badge-amber">Archived</span>
                    @else
                        <span class="sp-badge sp-badge-green">Active</span>
                    @endif
                </div>
                <div style="margin-top: 6px; font-size: 13px; color: var(--text-muted);">
                    Supplier ID #{{ $supplier->id }}
                    @if($supplier->created_at)
                        · Created {{ $supplier->created_at->format('M d, Y') }}
                    @endif
                    @if($supplier->updated_at)
                        · Last Updated {{ $supplier->updated_at->format('M d, Y h:i A') }}
                    @endif
                </div>
            </div>
        </div>

        <div class="sp-meta-grid">
            <div class="sp-meta-item">
                <span class="sp-meta-label">Contact Person</span>
                <span class="sp-meta-value">{{ $supplier->contact_person ?: 'Not specified' }}</span>
            </div>
            <div class="sp-meta-item">
                <span class="sp-meta-label">Email Address</span>
                <span class="sp-meta-value">
                    @if($supplier->email)
                        <a href="mailto:{{ $supplier->email }}" style="color: #2563eb; text-decoration: none;">{{ $supplier->email }}</a>
                    @else
                        Not specified
                    @endif
                </span>
            </div>
            <div class="sp-meta-item">
                <span class="sp-meta-label">Phone Number</span>
                <span class="sp-meta-value">{{ $supplier->phone_number ?: 'Not specified' }}</span>
            </div>
            <div class="sp-meta-item">
                <span class="sp-meta-label">Business Address</span>
                <span class="sp-meta-value">{{ $supplier->address ?: 'Not specified' }}</span>
            </div>
        </div>
    </div>

    {{-- 2. SUPPLIER OVERVIEW METRICS --}}
    <div class="sp-kpi-grid">
        <div class="sp-kpi" style="border-left: 3px solid #2563eb;">
            <span class="sp-kpi-lbl">Active Products</span>
            <span class="sp-kpi-num">{{ $metrics['active_products'] }}</span>
            <span class="sp-kpi-sub">{{ $metrics['low_stock_products'] }} low or out of stock</span>
        </div>
        <div class="sp-kpi" style="border-left: 3px solid #0f172a;">
            <span class="sp-kpi-lbl">Total Deliveries</span>
            <span class="sp-kpi-num">{{ $metrics['total_deliveries'] }}</span>
            <span class="sp-kpi-sub">All recorded deliveries</span>
        </div>
        <div class="sp-kpi" style="border-left: 3px solid #16a34a;">
            <span class="sp-kpi-lbl">Completed Deliveries</span>
            <span class="sp-kpi-num" style="color: #16a34a;">{{ $metrics['completed_deliveries'] }}</span>
            <span class="sp-kpi-sub">Fully received &amp; verified</span>
        </div>
        <div class="sp-kpi" style="border-left: 3px solid #3b82f6;">
            <span class="sp-kpi-lbl">Pending Deliveries</span>
            <span class="sp-kpi-num">{{ $metrics['pending_deliveries'] }}</span>
            <span class="sp-kpi-sub">{{ $metrics['in_transit_deliveries'] }} currently in transit</span>
        </div>
        <div class="sp-kpi" style="border-left: 3px solid #f59e0b;">
            <span class="sp-kpi-lbl">Partially Received</span>
            <span class="sp-kpi-num" style="color: {{ $metrics['partially_received'] > 0 ? '#d97706' : 'var(--text-dark)' }};">{{ $metrics['partially_received'] }}</span>
            <span class="sp-kpi-sub">Shortfall deliveries</span>
        </div>
        <div class="sp-kpi" style="border-left: 3px solid #dc2626;">
            <span class="sp-kpi-lbl">Delayed / Overdue</span>
            <span class="sp-kpi-num" style="color: {{ $metrics['delayed_or_overdue'] > 0 ? '#dc2626' : 'var(--text-dark)' }};">{{ $metrics['delayed_or_overdue'] }}</span>
            <span class="sp-kpi-sub">Past due or delayed</span>
        </div>
        <div class="sp-kpi" style="border-left: 3px solid {{ $metrics['open_discrepancies'] > 0 ? '#dc2626' : '#16a34a' }};">
            <span class="sp-kpi-lbl">Open Discrepancies</span>
            <span class="sp-kpi-num" style="color: {{ $metrics['open_discrepancies'] > 0 ? '#dc2626' : '#16a34a' }};">{{ $metrics['open_discrepancies'] }}</span>
            <span class="sp-kpi-sub">{{ $metrics['open_discrepancies'] > 0 ? 'Awaiting Admin review' : 'No open issues' }}</span>
        </div>
    </div>

    {{-- NAVIGATION TABS --}}
    <nav class="sp-tabs" aria-label="Supplier Profile Sections">
        <a href="{{ $tabUrl('overview') }}" class="sp-tab {{ $activeTab === 'overview' ? 'is-active' : '' }}">
            <i data-lucide="layout-dashboard" style="width: 15px; height: 15px;"></i> Overview
        </a>
        <a href="{{ $tabUrl('products') }}" class="sp-tab {{ $activeTab === 'products' ? 'is-active' : '' }}">
            <i data-lucide="package" style="width: 15px; height: 15px;"></i> Products Supplied
            <span class="sp-tab-count">{{ $metrics['active_products'] }}</span>
        </a>
        <a href="{{ $tabUrl('deliveries') }}" class="sp-tab {{ $activeTab === 'deliveries' ? 'is-active' : '' }}">
            <i data-lucide="truck" style="width: 15px; height: 15px;"></i> Deliveries
            <span class="sp-tab-count">{{ $metrics['total_deliveries'] }}</span>
        </a>
        <a href="{{ $tabUrl('replenishment') }}" class="sp-tab {{ $activeTab === 'replenishment' ? 'is-active' : '' }}">
            <i data-lucide="clipboard-list" style="width: 15px; height: 15px;"></i> Replenishment Activity
            <span class="sp-tab-count">{{ $metrics['replenishment_count'] }}</span>
        </a>
        <a href="{{ $tabUrl('activity') }}" class="sp-tab {{ $activeTab === 'activity' ? 'is-active' : '' }}">
            <i data-lucide="history" style="width: 15px; height: 15px;"></i> Activity History
            <span class="sp-tab-count">{{ $activityLog->count() }}</span>
        </a>
    </nav>

    {{-- TAB 1: OVERVIEW --}}
    @if($activeTab === 'overview')
        <div class="sp-overview-split">
            <div class="sp-card" style="margin-bottom: 0;">
                <div class="sp-section-head">
                    <div>
                        <h2>Recent Deliveries</h2>
                        <p>Latest delivery records for {{ $supplier->supplier_name }}</p>
                    </div>
                    <a href="{{ $tabUrl('deliveries') }}" class="sp-back" style="font-size: 13px;">View All →</a>
                </div>

                @if($deliveries->isEmpty())
                    <div class="sp-empty" style="padding: 24px 12px;">
                        <strong>No delivery records yet</strong>
                        Scheduled and verified deliveries for this supplier will appear here.
                    </div>
                @else
                    <div class="sp-timeline">
                        @foreach($deliveries->take(5) as $delivery)
                            @php
                                $statusTone = match($delivery->status) {
                                    \App\Models\SupplierDelivery::STATUS_RECEIVED           => 'green',
                                    \App\Models\SupplierDelivery::STATUS_PARTIALLY_RECEIVED => 'amber',
                                    \App\Models\SupplierDelivery::STATUS_DELAYED            => 'red',
                                    \App\Models\SupplierDelivery::STATUS_IN_TRANSIT         => 'indigo',
                                    default                                                 => 'blue',
                                };
                            @endphp
                            <div class="sp-event">
                                <div class="sp-event-main">
                                    <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                        <span class="sp-badge sp-badge-{{ $statusTone }}">{{ $delivery->statusLabel() }}</span>
                                        @if($delivery->isOverdue())
                                            <span class="sp-badge sp-badge-red">Overdue</span>
                                        @endif
                                        @if($delivery->hasOpenDiscrepancy())
                                            <span class="sp-badge sp-badge-red">Open Discrepancy</span>
                                        @endif
                                    </div>
                                    <div class="sp-event-title">
                                        Delivery #{{ $delivery->id }}
                                        @if($delivery->supplier_reference)
                                            ({{ $delivery->supplier_reference }})
                                        @endif
                                        — {{ $delivery->product?->product_name ?? 'Unknown Product' }}
                                    </div>
                                    <div class="sp-event-detail">
                                        Planned: {{ $delivery->expected_quantity }} · Received: {{ $delivery->actual_received_quantity ?? '—' }}
                                        @if($delivery->expected_delivery_date)
                                            · Expected: {{ $delivery->expected_delivery_date->format('M d, Y') }}
                                        @endif
                                    </div>
                                </div>
                                <div class="sp-event-meta">
                                    <a href="{{ $deliveryOpenUrl($delivery) }}" class="sp-back" style="font-size: 12.5px;">{{ $deliveryOpenLabel($delivery) }}</a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="sp-card" style="margin-bottom: 0;">
                <div class="sp-section-head">
                    <div>
                        <h2>Recent Supplier Activity</h2>
                        <p>Chronological log of deliveries, receipts, and resolutions</p>
                    </div>
                    <a href="{{ $tabUrl('activity') }}" class="sp-back" style="font-size: 13px;">Full History →</a>
                </div>

                @if($activityLog->isEmpty())
                    <div class="sp-empty" style="padding: 24px 12px;">
                        <strong>No supplier activity recorded</strong>
                        Inventory and delivery events linked to this supplier will appear chronologically here.
                    </div>
                @else
                    <div class="sp-timeline">
                        @foreach($activityLog->take(5) as $event)
                            <div class="sp-event">
                                <div class="sp-event-main">
                                    <span class="sp-badge sp-badge-{{ $event['tone'] }}">{{ $event['badge'] }}</span>
                                    <div class="sp-event-title">{{ $event['title'] }}</div>
                                    <div class="sp-event-detail">{{ $event['detail'] }}</div>
                                </div>
                                <div class="sp-event-meta">
                                    <div>{{ $event['timestamp']?->format('M d, Y') }}</div>
                                    <div>{{ $event['timestamp']?->format('h:i A') }}</div>
                                    <div>By {{ $event['actor'] }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- TAB 2: PRODUCTS SUPPLIED --}}
    @if($activeTab === 'products')
        <div class="sp-card">
            <div class="sp-section-head">
                <div>
                    <h2>Products Supplied</h2>
                    <p>Active catalog supplements linked to {{ $supplier->supplier_name }} ({{ $metrics['active_products'] }} total)</p>
                </div>
            </div>

            @if($products->isEmpty())
                <div class="sp-empty">
                    <strong>No active products associated with this supplier</strong>
                    Products assigned to {{ $supplier->supplier_name }} will appear here with current stock and expiration details.
                </div>
            @else
                <div class="sp-table-wrap">
                    <table class="sp-table">
                        <thead>
                            <tr>
                                <th>Product Name</th>
                                <th>Brand</th>
                                <th>Category</th>
                                <th>Current Stock</th>
                                <th>Unit Purchase Cost</th>
                                <th>Stock Status</th>
                                <th>Expiration Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($products as $product)
                                @php
                                    $isOut = $product->stock_quantity <= 0;
                                    $isLow = !$isOut && $product->low_stock_threshold !== null && $product->stock_quantity <= $product->low_stock_threshold;
                                    $expDate = $product->expiration_date;
                                    $isExpired = $expDate && $expDate->copy()->startOfDay()->lt($today);
                                    $isExpiringSoon = $expDate && !$isExpired && $expDate->copy()->startOfDay()->lte($soonCutoff);
                                @endphp
                                <tr>
                                    <td style="font-weight: 700;">
                                        <a href="{{ $productShowUrl($product) }}" style="color: var(--text-dark); text-decoration: none;">
                                            {{ $product->product_name }}
                                        </a>
                                    </td>
                                    <td style="color: var(--text-muted);">{{ $product->brand ?: '—' }}</td>
                                    <td style="color: var(--text-muted);">{{ $product->category?->name ?? 'Uncategorized' }}</td>
                                    <td>
                                        <strong>{{ number_format($product->stock_quantity) }}</strong>
                                        <span style="color: var(--text-muted); font-size: 12px;">units</span>
                                        @if($product->low_stock_threshold !== null)
                                            <div style="font-size: 11.5px; color: var(--text-muted);">Reorder at {{ $product->low_stock_threshold }}</div>
                                        @endif
                                    </td>
                                    <td style="font-weight: 600;">₱{{ number_format((float) $product->purchase_price, 2) }}</td>
                                    <td>
                                        @if($isOut)
                                            <span class="sp-badge sp-badge-red">Out of Stock</span>
                                        @elseif($isLow)
                                            <span class="sp-badge sp-badge-amber">Low Stock</span>
                                        @else
                                            <span class="sp-badge sp-badge-green">In Stock</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($expDate)
                                            <div>{{ $expDate->format('M d, Y') }}</div>
                                            @if($isExpired)
                                                <span class="sp-badge sp-badge-red" style="margin-top: 3px;">Expired</span>
                                            @elseif($isExpiringSoon)
                                                <span class="sp-badge sp-badge-amber" style="margin-top: 3px;">Expiring Soon</span>
                                            @endif
                                        @else
                                            <span style="color: var(--text-muted);">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if($products->hasPages())
                    <div style="margin-top: 16px;">
                        {{ $products->links('vendor.pagination.custom') }}
                    </div>
                @endif
            @endif
        </div>
    @endif

    {{-- TAB 3: SUPPLIER DELIVERY HISTORY --}}
    @if($activeTab === 'deliveries')
        <div class="sp-card">
            <div class="sp-section-head">
                <div>
                    <h2>Supplier Delivery History</h2>
                    <p>All scheduled, in-transit, delayed, partially received, and completed deliveries for {{ $supplier->supplier_name }}</p>
                </div>
            </div>

            @if($deliveries->isEmpty())
                <div class="sp-empty">
                    <strong>No supplier deliveries recorded</strong>
                    Deliveries scheduled with {{ $supplier->supplier_name }} will appear here with planned vs. received quantities and discrepancy tracking.
                </div>
            @else
                <div class="sp-table-wrap">
                    <table class="sp-table">
                        <thead>
                            <tr>
                                <th>Delivery Ref</th>
                                <th>Replenishment Req</th>
                                <th>Product</th>
                                <th>Planned Qty</th>
                                <th>Received Qty</th>
                                <th>Expected Date</th>
                                <th>Delivery Status</th>
                                <th>Discrepancy</th>
                                <th style="text-align: right;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($deliveries as $delivery)
                                @php
                                    $statusTone = match($delivery->status) {
                                        \App\Models\SupplierDelivery::STATUS_RECEIVED           => 'green',
                                        \App\Models\SupplierDelivery::STATUS_PARTIALLY_RECEIVED => 'amber',
                                        \App\Models\SupplierDelivery::STATUS_DELAYED            => 'red',
                                        \App\Models\SupplierDelivery::STATUS_IN_TRANSIT         => 'indigo',
                                        default                                                 => 'blue',
                                    };
                                    $req = $delivery->relationLoaded('replenishmentRequest') ? $delivery->replenishmentRequest : null;
                                    $reqUrl = $requestShowUrl($req);
                                    $discStatus = $delivery->discrepancy_status ?? \App\Models\SupplierDelivery::DISCREPANCY_NONE;
                                @endphp
                                <tr>
                                    <td>
                                        <strong>#{{ $delivery->id }}</strong>
                                        @if($delivery->supplier_reference)
                                            <div style="font-size: 12px; color: var(--text-muted);">{{ $delivery->supplier_reference }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        @if($delivery->replenishment_request_id)
                                            @if($reqUrl)
                                                <a href="{{ $reqUrl }}" style="color: #2563eb; font-weight: 700; text-decoration: none;">
                                                    Request #{{ $delivery->replenishment_request_id }}
                                                </a>
                                            @else
                                                <span style="color: var(--text-muted); font-weight: 600;">Request #{{ $delivery->replenishment_request_id }}</span>
                                            @endif
                                        @else
                                            <span style="color: var(--text-muted);">—</span>
                                        @endif
                                    </td>
                                    <td style="font-weight: 600;">{{ $delivery->product?->product_name ?? 'Unknown Product' }}</td>
                                    <td>{{ number_format($delivery->expected_quantity) }}</td>
                                    <td>
                                        @if($delivery->actual_received_quantity !== null)
                                            <strong>{{ number_format($delivery->actual_received_quantity) }}</strong>
                                        @else
                                            <span style="color: var(--text-muted);">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($delivery->expected_delivery_date)
                                            <div>{{ $delivery->expected_delivery_date->format('M d, Y') }}</div>
                                            @if($delivery->isOverdue())
                                                <span class="sp-badge sp-badge-red" style="margin-top: 3px;">{{ $delivery->daysOverdue() }}d Overdue</span>
                                            @endif
                                        @else
                                            <span style="color: var(--text-muted);">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="sp-badge sp-badge-{{ $statusTone }}">{{ $delivery->statusLabel() }}</span>
                                    </td>
                                    <td>
                                        @if($discStatus === \App\Models\SupplierDelivery::DISCREPANCY_OPEN)
                                            <span class="sp-badge sp-badge-red">Escalated (Open)</span>
                                        @elseif($discStatus === \App\Models\SupplierDelivery::DISCREPANCY_RESOLVED)
                                            <span class="sp-badge sp-badge-green">Resolved</span>
                                        @elseif($delivery->hasDiscrepancy())
                                            <span class="sp-badge sp-badge-amber">Discrepancy Noted</span>
                                        @else
                                            <span style="color: var(--text-muted); font-size: 12.5px;">None</span>
                                        @endif
                                    </td>
                                    <td style="text-align: right; white-space: nowrap;">
                                        <a href="{{ $deliveryOpenUrl($delivery) }}" class="sp-btn sp-btn-secondary" style="padding: 6px 11px; font-size: 12.5px;">
                                            {{ $deliveryOpenLabel($delivery) }}
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if($deliveries->hasPages())
                    <div style="margin-top: 16px;">
                        {{ $deliveries->links('vendor.pagination.custom') }}
                    </div>
                @endif
            @endif
        </div>
    @endif

    {{-- TAB 4: REPLENISHMENT ACTIVITY --}}
    @if($activeTab === 'replenishment')
        <div class="sp-card">
            <div class="sp-section-head">
                <div>
                    <h2>Replenishment Activity</h2>
                    <p>
                        Replenishment requests linked to {{ $supplier->supplier_name }} via supplied products or scheduled deliveries
                        @if($role === 'procurement')
                            (Admin-approved requests only)
                        @elseif($role === 'staff')
                            (Your submitted requests only)
                        @endif
                    </p>
                </div>
            </div>

            @if($replenishmentRequests->isEmpty())
                <div class="sp-empty">
                    <strong>No replenishment activity found</strong>
                    Replenishment requests associated with {{ $supplier->supplier_name }}'s products or deliveries will appear here.
                </div>
            @else
                <div class="sp-table-wrap">
                    <table class="sp-table">
                        <thead>
                            <tr>
                                <th>Request Ref</th>
                                <th>Product</th>
                                <th>Requested Qty</th>
                                <th>Request Status</th>
                                <th>Fulfillment</th>
                                <th>Requested Date</th>
                                <th>Reviewed Date</th>
                                <th style="text-align: right;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($replenishmentRequests as $req)
                                @php
                                    $reqStatusTone = match($req->status) {
                                        \App\Models\ReplenishmentRequest::STATUS_APPROVED => 'green',
                                        \App\Models\ReplenishmentRequest::STATUS_REJECTED => 'red',
                                        default                                           => 'amber',
                                    };
                                    $fulfillmentLabel = $req->fulfillmentStatusLabel();
                                    $reqUrl = $requestShowUrl($req);
                                @endphp
                                <tr>
                                    <td><strong>#{{ $req->id }}</strong></td>
                                    <td style="font-weight: 600;">{{ $req->product?->product_name ?? 'Unknown Product' }}</td>
                                    <td>
                                        <strong>{{ number_format($req->quantity) }}</strong> units
                                        @if($req->isApproved())
                                            <div style="font-size: 11.5px; color: var(--text-muted);">
                                                Received: {{ number_format($req->receivedDeliveryQuantity()) }} / {{ number_format($req->quantity) }}
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="sp-badge sp-badge-{{ $reqStatusTone }}">{{ $req->statusLabel() }}</span>
                                    </td>
                                    <td>
                                        <span class="sp-badge sp-badge-slate">{{ $fulfillmentLabel }}</span>
                                    </td>
                                    <td>{{ $req->created_at?->format('M d, Y') ?? '—' }}</td>
                                    <td>{{ $req->reviewed_at?->format('M d, Y') ?? '—' }}</td>
                                    <td style="text-align: right; white-space: nowrap;">
                                        @if($reqUrl)
                                            <a href="{{ $reqUrl }}" class="sp-btn sp-btn-secondary" style="padding: 6px 11px; font-size: 12.5px;">
                                                View Request
                                            </a>
                                        @else
                                            <span style="color: var(--text-muted); font-size: 12.5px;">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if($replenishmentRequests->hasPages())
                    <div style="margin-top: 16px;">
                        {{ $replenishmentRequests->links('vendor.pagination.custom') }}
                    </div>
                @endif
            @endif
        </div>
    @endif

    {{-- TAB 5: SUPPLIER ACTIVITY HISTORY --}}
    @if($activeTab === 'activity')
        <div class="sp-card">
            <div class="sp-section-head">
                <div>
                    <h2>Supplier Activity History</h2>
                    <p>Chronological inventory and delivery audit trail derived directly from existing database records</p>
                </div>
            </div>

            @if($activityLog->isEmpty())
                <div class="sp-empty">
                    <strong>No activity recorded for this supplier</strong>
                    Delivery creations, status updates, receipt confirmations, discrepancy resolutions, and supplier-linked stock movements will appear here in chronological order.
                </div>
            @else
                <div class="sp-timeline">
                    @foreach($activityLog as $event)
                        <div class="sp-event">
                            <div class="sp-event-main">
                                <span class="sp-badge sp-badge-{{ $event['tone'] }}">{{ $event['badge'] }}</span>
                                <div class="sp-event-title">{{ $event['title'] }}</div>
                                <div class="sp-event-detail">{{ $event['detail'] }}</div>
                            </div>
                            <div class="sp-event-meta">
                                <div><strong>{{ $event['timestamp']?->format('M d, Y') }}</strong></div>
                                <div>{{ $event['timestamp']?->format('h:i A') }}</div>
                                <div>By {{ $event['actor'] }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif

</div>
