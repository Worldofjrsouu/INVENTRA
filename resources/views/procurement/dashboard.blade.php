@extends('layouts.app')

@section('title', 'Procurement Dashboard')

@section('content')
@php
    $pTotal = max(0, (int) ($totalProducts ?? 0));
    $pLow = max(0, (int) ($lowStockProducts ?? 0));
    $pOut = max(0, (int) ($outOfStockCount ?? 0));
    $pHealthy = max(0, $pTotal - $pLow - $pOut);
    $pDenom = max(1, $pTotal);
    $pctHealthy = round(($pHealthy / $pDenom) * 100);
    $pctLow = round(($pLow / $pDenom) * 100);
    $pctOut = round(($pOut / $pDenom) * 100);
    $ringC = 2 * pi() * 48;
    $lenHealthy = ($pHealthy / $pDenom) * $ringC;
    $lenLow = ($pLow / $pDenom) * $ringC;
    $lenOut = ($pOut / $pDenom) * $ringC;
@endphp

<div class="container" style="width: 100%; max-width: 100%; margin: 0; padding: 28px; box-sizing: border-box;">

    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; margin-bottom: 22px;">
        <div>
            <h1 style="margin: 0 0 4px; color: var(--text-dark);">Procurement Dashboard</h1>
            <p style="margin: 0; font-size: 14px; color: var(--text-muted);">Monitor low-stock replenishment needs, shelf-life alerts, and supplier coordination.</p>
        </div>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <a href="{{ route('procurement.deliveries.create') }}" style="display: inline-flex; align-items: center; gap: 7px; background: #2563eb; color: #ffffff; padding: 10px 16px; border-radius: 9px; text-decoration: none; font-weight: 700; font-size: 13.5px;">
                <i data-lucide="package-check" style="width: 16px; height: 16px;"></i> Record Delivery
            </a>
            <a href="{{ route('procurement.suppliers.index') }}" style="display: inline-flex; align-items: center; gap: 7px; background: var(--card-bg); color: var(--text-dark); border: 1px solid var(--border); padding: 10px 16px; border-radius: 9px; text-decoration: none; font-weight: 600; font-size: 13.5px;">
                <i data-lucide="truck" style="width: 16px; height: 16px;"></i> Registered Suppliers
            </a>
            <a href="{{ route('procurement.reports.index') }}" style="display: inline-flex; align-items: center; gap: 7px; background: var(--card-bg); color: var(--text-dark); border: 1px solid var(--border); padding: 10px 16px; border-radius: 9px; text-decoration: none; font-weight: 600; font-size: 13.5px;">
                <i data-lucide="bar-chart-3" style="width: 16px; height: 16px;"></i> Inventory Reports
            </a>
        </div>
    </div>

    <section class="bento-hero">
        <div class="bento-hero-left">
            <h2 class="bento-greeting" style="font-size: 16px !important; margin-bottom: 10px !important;">Stock &amp; Replenishment Summary</h2>
            <div class="bento-prop-strip">
                <div class="bento-prop-seg" style="flex: {{ max(18, $pctHealthy) }};">
                    <span class="bento-prop-lbl">In Stock</span>
                    <div class="bento-prop-pill is-dark">{{ $pctHealthy }}%</div>
                </div>
                <div class="bento-prop-seg" style="flex: {{ max(14, $pctLow) }};">
                    <span class="bento-prop-lbl">Low Stock</span>
                    <div class="bento-prop-pill is-blue">{{ $pctLow }}%</div>
                </div>
                <div class="bento-prop-seg" style="flex: {{ max(14, $pctOut) }};">
                    <span class="bento-prop-lbl">Out of Stock</span>
                    <div class="bento-prop-pill is-striped">{{ $pctOut }}%</div>
                </div>
                <div class="bento-prop-seg">
                    <span class="bento-prop-lbl">Expiring 60d</span>
                    <div class="bento-prop-pill is-outline">{{ $expiringSoonCount ?? 0 }}</div>
                </div>
            </div>
        </div>

        <div class="bento-big-metrics">
            <div class="bento-big-stat">
                <span class="bento-big-num"><i data-lucide="package"></i> {{ number_format($totalProducts ?? 0) }}</span>
                <span class="bento-big-lbl">Products</span>
            </div>
            <div class="bento-big-stat">
                <span class="bento-big-num"><i data-lucide="truck"></i> {{ number_format($totalSuppliers ?? 0) }}</span>
                <span class="bento-big-lbl">Suppliers</span>
            </div>
            <div class="bento-big-stat">
                <span class="bento-big-num"><i data-lucide="alert-triangle"></i> {{ number_format(($lowStockProducts ?? 0) + ($outOfStockCount ?? 0)) }}</span>
                <span class="bento-big-lbl">Replenishment</span>
            </div>
        </div>
    </section>

    @include('partials.action_queue', ['queue' => $actionQueue ?? null])

    <div class="inv-dash-grid">
        <div class="inv-dash-main">

            <!-- KPI TILES -->
            <div class="inv-kpi-grid">
                <div class="inv-kpi-card is-blue">
                    <div class="inv-kpi-top">
                        <span class="inv-kpi-label">Total Products</span>
                        <span class="inv-kpi-icon"><i data-lucide="package" style="width: 17px; height: 17px;"></i></span>
                    </div>
                    <div class="inv-kpi-value">{{ number_format($totalProducts ?? 0) }}</div>
                    <div class="inv-kpi-sub">{{ number_format($totalStockUnits ?? 0) }} total units on hand</div>
                </div>

                <div class="inv-kpi-card is-amber">
                    <div class="inv-kpi-top">
                        <span class="inv-kpi-label">Low Stock</span>
                        <span class="inv-kpi-icon"><i data-lucide="alert-triangle" style="width: 17px; height: 17px;"></i></span>
                    </div>
                    <div class="inv-kpi-value" style="color: #b45309;">{{ number_format($lowStockProducts ?? 0) }}</div>
                    <div class="inv-kpi-sub">At or below threshold</div>
                </div>

                <div class="inv-kpi-card is-slate">
                    <div class="inv-kpi-top">
                        <span class="inv-kpi-label">Out of Stock</span>
                        <span class="inv-kpi-icon" style="background: rgba(220,38,38,0.12); color: #dc2626;"><i data-lucide="x-circle" style="width: 17px; height: 17px;"></i></span>
                    </div>
                    <div class="inv-kpi-value" style="color: #dc2626;">{{ number_format($outOfStockCount ?? 0) }}</div>
                    <div class="inv-kpi-sub">Immediate replenishment</div>
                </div>

                <div class="inv-kpi-card is-navy">
                    <div class="inv-kpi-top">
                        <span class="inv-kpi-label">Active Suppliers</span>
                        <span class="inv-kpi-icon"><i data-lucide="truck" style="width: 17px; height: 17px;"></i></span>
                    </div>
                    <div class="inv-kpi-value">{{ number_format($totalSuppliers ?? 0) }}</div>
                    <div class="inv-kpi-sub">{{ number_format($expiringSoonCount ?? 0) }} expiring within 60d</div>
                </div>
            </div>

            <!-- CRITICAL REPLENISHMENT LIST -->
            <div class="card" style="background: var(--card-bg); padding: 22px;">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 16px;">
                    <div>
                        <h2 style="margin: 0; color: var(--text-dark);">Critical Replenishment List</h2>
                        <p style="margin: 3px 0 0; font-size: 13px; color: var(--text-muted);">Products at or below threshold with assigned supplier contact details</p>
                    </div>
                    <span style="display: inline-block; padding: 4px 12px; border-radius: 999px; font-size: 12.5px; font-weight: 700; background: #fee2e2; color: #dc2626;">
                        {{ $criticalStockList->count() }} Items
                    </span>
                </div>

                <div style="width: 100%; overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; min-width: 680px;">
                        <thead>
                            <tr style="border-bottom: 1px solid var(--border); text-align: left;">
                                <th style="padding: 12px 14px;">Product</th>
                                <th style="padding: 12px 14px;">Category</th>
                                <th style="padding: 12px 14px;">Stock / Threshold</th>
                                <th style="padding: 12px 14px;">Assigned Supplier &amp; Contact</th>
                                <th style="padding: 12px 14px;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($criticalStockList as $product)
                                <tr style="border-bottom: 1px solid var(--border);">
                                    <td style="padding: 13px 14px; font-weight: 700;">
                                        <a href="{{ route('procurement.products.show', $product) }}" style="color: var(--text-dark); text-decoration: none;">
                                            {{ $product->product_name }}
                                        </a>
                                    </td>
                                    <td style="padding: 13px 14px; color: var(--text-muted);">{{ $product->category?->name ?? 'Uncategorized' }}</td>
                                    <td style="padding: 13px 14px;">
                                        <strong style="color: {{ $product->stock_quantity <= 0 ? '#dc2626' : '#b45309' }};">{{ $product->stock_quantity }}</strong>
                                        <span style="color: var(--text-muted);"> / {{ $product->low_stock_threshold ?? '—' }}</span>
                                    </td>
                                    <td style="padding: 13px 14px;">
                                        @if($product->supplier)
                                            <a href="{{ route('procurement.suppliers.show', $product->supplier) }}" style="font-weight: 600; color: #2563eb; text-decoration: none;">
                                                {{ $product->supplier->supplier_name }}
                                            </a>
                                            <div style="font-size: 12px; color: var(--text-muted);">
                                                {{ $product->supplier->contact_person ?: 'No contact' }}
                                                @if($product->supplier->phone_number)
                                                    · {{ $product->supplier->phone_number }}
                                                @endif
                                            </div>
                                        @else
                                            <span style="color: var(--text-muted);">Unassigned</span>
                                        @endif
                                    </td>
                                    <td style="padding: 13px 14px;">
                                        @if($product->stock_quantity <= 0)
                                            <span style="display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 700; background: #fee2e2; color: #dc2626;">Out of Stock</span>
                                        @else
                                            <span style="display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 700; background: #fef3c7; color: #b45309;">Low Stock</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" style="padding: 28px; text-align: center; color: var(--text-muted);">
                                        All supplement stock levels are currently healthy.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- EXPIRING SOON SUMMARY -->
            <div class="card" style="background: var(--card-bg); padding: 22px;">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 14px;">
                    <div>
                        <h2 style="margin: 0; color: var(--text-dark);">Shelf-Life &amp; Expiring-Soon Summary</h2>
                        <p style="margin: 3px 0 0; font-size: 13px; color: var(--text-muted);">On-hand stock expiring within {{ $expirationAlertDays ?? 60 }} days (excludes already-expired items)</p>
                    </div>
                    <a href="{{ route('procurement.reports.index') }}" class="inv-rail-link">Full Report →</a>
                </div>

                <div style="width: 100%; overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; min-width: 580px;">
                        <thead>
                            <tr style="border-bottom: 1px solid var(--border); text-align: left;">
                                <th style="padding: 11px 14px;">Product</th>
                                <th style="padding: 11px 14px;">Supplier</th>
                                <th style="padding: 11px 14px;">Stock</th>
                                <th style="padding: 11px 14px;">Expiration Date</th>
                                <th style="padding: 11px 14px;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($expiringSoonList as $item)
                                @php $daysLeft = \Carbon\Carbon::today()->diffInDays($item->expiration_date, false); @endphp
                                <tr style="border-bottom: 1px solid var(--border);">
                                    <td style="padding: 12px 14px; font-weight: 700;">{{ $item->product_name }}</td>
                                    <td style="padding: 12px 14px; color: var(--text-muted);">{{ $item->supplier?->supplier_name ?? 'Unassigned' }}</td>
                                    <td style="padding: 12px 14px;">{{ number_format($item->stock_quantity) }}</td>
                                    <td style="padding: 12px 14px; white-space: nowrap;">{{ \Carbon\Carbon::parse($item->expiration_date)->format('M d, Y') }}</td>
                                    <td style="padding: 12px 14px;">
                                        @if($daysLeft < 0)
                                            <span style="display: inline-block; padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: 700; background: #fee2e2; color: #dc2626;">Expired</span>
                                        @else
                                            <span style="display: inline-block; padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: 700; background: #fef3c7; color: #b45309;">{{ $daysLeft }}d left</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" style="padding: 24px; text-align: center; color: var(--text-muted);">
                                        No supplements are expiring within the next {{ $expirationAlertDays ?? 60 }} days.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

        <!-- RIGHT SUMMARY RAIL -->
        <aside class="inv-dash-rail">
            <div class="inv-rail-card">
                <div class="inv-rail-header">
                    <div>
                        <h3>Stock Health</h3>
                        <p>Catalog replenishment status</p>
                    </div>
                    <a href="{{ route('procurement.products.index') }}" class="inv-rail-link">Catalog</a>
                </div>

                <div class="inv-donut-layout">
                    <div class="inv-donut-ring">
                        <svg viewBox="0 0 120 120" aria-label="Procurement stock health distribution">
                            <circle cx="60" cy="60" r="48" fill="none" stroke="var(--inv-border)" stroke-width="12" />
                            @if($pHealthy > 0)
                                <circle cx="60" cy="60" r="48" fill="none" stroke="#2563EB" stroke-width="12"
                                    stroke-dasharray="{{ number_format($lenHealthy, 2, '.', '') }} {{ number_format($ringC, 2, '.', '') }}"
                                    stroke-dashoffset="0" stroke-linecap="butt" />
                            @endif
                            @if($pLow > 0)
                                <circle cx="60" cy="60" r="48" fill="none" stroke="#F59E0B" stroke-width="12"
                                    stroke-dasharray="{{ number_format($lenLow, 2, '.', '') }} {{ number_format($ringC, 2, '.', '') }}"
                                    stroke-dashoffset="-{{ number_format($lenHealthy, 2, '.', '') }}" stroke-linecap="butt" />
                            @endif
                            @if($pOut > 0)
                                <circle cx="60" cy="60" r="48" fill="none" stroke="#DC2626" stroke-width="12"
                                    stroke-dasharray="{{ number_format($lenOut, 2, '.', '') }} {{ number_format($ringC, 2, '.', '') }}"
                                    stroke-dashoffset="-{{ number_format($lenHealthy + $lenLow, 2, '.', '') }}" stroke-linecap="butt" />
                            @endif
                        </svg>
                        <div class="inv-donut-center">
                            <span>Total</span>
                            <strong>{{ $pTotal }}</strong>
                        </div>
                    </div>

                    <div class="inv-donut-legend">
                        <div class="inv-legend-row">
                            <div class="inv-legend-top">
                                <span>In Stock</span>
                                <strong>{{ $pctHealthy }}% ({{ $pHealthy }})</strong>
                            </div>
                            <div class="inv-legend-bar"><span style="width: {{ $pctHealthy }}%; background: #2563EB;"></span></div>
                        </div>
                        <div class="inv-legend-row">
                            <div class="inv-legend-top">
                                <span>Low Stock</span>
                                <strong>{{ $pctLow }}% ({{ $pLow }})</strong>
                            </div>
                            <div class="inv-legend-bar"><span style="width: {{ $pctLow }}%; background: #F59E0B;"></span></div>
                        </div>
                        <div class="inv-legend-row">
                            <div class="inv-legend-top">
                                <span>Out of Stock</span>
                                <strong>{{ $pctOut }}% ({{ $pOut }})</strong>
                            </div>
                            <div class="inv-legend-bar"><span style="width: {{ $pctOut }}%; background: #DC2626;"></span></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="inv-rail-card">
                <div class="inv-rail-header">
                    <div>
                        <h3>Supplier Contacts</h3>
                        <p>Quick delivery coordination</p>
                    </div>
                    <a href="{{ route('procurement.suppliers.index') }}" class="inv-rail-link">Manage</a>
                </div>

                <div class="inv-recent-list">
                    @forelse($suppliers as $sup)
                        <a href="{{ route('procurement.suppliers.show', $sup) }}" class="inv-recent-item" style="text-decoration: none;">
                            <div class="inv-recent-left">
                                <div class="inv-recent-badge">{{ strtoupper(substr($sup->supplier_name, 0, 1)) }}</div>
                                <div class="inv-recent-meta">
                                    <span class="inv-recent-title">{{ $sup->supplier_name }}</span>
                                    <span class="inv-recent-sub">{{ $sup->contact_person ?: ($sup->phone_number ?: ($sup->email ?: 'No contact info')) }}</span>
                                </div>
                            </div>
                            <div class="inv-recent-right">
                                <span class="inv-recent-metric">{{ $sup->products_count }} items</span>
                            </div>
                        </a>
                    @empty
                        <p style="font-size: 13px; color: var(--text-muted); padding: 10px 0;">No active suppliers registered yet.</p>
                    @endforelse
                </div>
            </div>
        </aside>
    </div>

</div>
@endsection
