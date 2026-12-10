@extends('layouts.app')

@section('title', 'Inventory Reports')

@section('content')
<div class="container" style="width: 100%; max-width: 100%; margin: 0; padding: 28px; box-sizing: border-box;">

    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; margin-bottom: 22px;">
        <div>
            <h1 style="margin: 0 0 4px; color: var(--text-dark);">Procurement &amp; Inventory Reports</h1>
            <p style="margin: 0; font-size: 14px; color: var(--text-muted);">Read-only replenishment, shelf-life monitoring, supplier distribution, and inventory valuation reports.</p>
        </div>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <a href="{{ route('procurement.reports.export', request()->only(['category', 'search'])) }}" style="display: inline-flex; align-items: center; gap: 7px; background: #16a34a; color: #ffffff; padding: 10px 16px; border-radius: 9px; text-decoration: none; font-weight: 700; font-size: 13.5px;">
                <i data-lucide="download" style="width: 16px; height: 16px;"></i> Export CSV
            </a>
            <button type="button" onclick="window.print()" style="display: inline-flex; align-items: center; gap: 7px; background: #2563eb; color: #ffffff; border: none; padding: 10px 16px; border-radius: 9px; font-weight: 700; font-size: 13.5px; cursor: pointer;">
                <i data-lucide="printer" style="width: 16px; height: 16px;"></i> Print
            </button>
        </div>
    </div>

    <!-- FILTERS -->
    <div class="card" style="background: var(--card-bg); padding: 18px 20px; margin-bottom: 22px;">
        <form method="GET" action="{{ route('procurement.reports.index') }}" style="display: flex; gap: 12px; flex-wrap: wrap; align-items: center;">
            <div>
                <label for="category" style="margin-right: 6px; color: var(--text-dark);">Category:</label>
                <select name="category" id="category" onchange="this.form.submit()" style="padding: 9px 12px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">
                    <option value="all" {{ $selectedCategory === 'all' ? 'selected' : '' }}>All Categories</option>
                    @foreach($allCategories as $cat)
                        <option value="{{ $cat }}" {{ $selectedCategory === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                    @endforeach
                </select>
            </div>

            <div style="flex: 1; min-width: 220px;">
                <input type="text" name="search" id="search" value="{{ $search }}" placeholder="Search product, brand, category, or supplier..."
                    style="width: 100%; padding: 9px 12px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">
            </div>

            <button type="submit" style="background: #2563eb; color: #ffffff; border: none; padding: 9px 18px; border-radius: 8px; font-weight: 700; cursor: pointer;">Apply</button>

            @if($selectedCategory !== 'all' || $search !== '')
                <a href="{{ route('procurement.reports.index') }}" style="padding: 9px 14px; border: 1px solid var(--border); border-radius: 8px; color: var(--text-muted); text-decoration: none; font-weight: 600;">Clear</a>
            @endif
        </form>
    </div>

    <!-- SUMMARY METRICS -->
    <div class="inv-kpi-grid" style="margin-bottom: 22px;">
        <div class="inv-kpi-card is-blue">
            <div class="inv-kpi-label">Total Supplements</div>
            <div class="inv-kpi-value">{{ number_format($totalProducts) }}</div>
            <div class="inv-kpi-sub">{{ number_format($totalStockUnits) }} units on hand</div>
        </div>
        <div class="inv-kpi-card is-navy">
            <div class="inv-kpi-label">Inventory Cost Value</div>
            <div class="inv-kpi-value" style="font-size: 24px;">₱{{ number_format($totalInventoryCost, 2) }}</div>
            <div class="inv-kpi-sub">Acquisition cost valuation</div>
        </div>
        <div class="inv-kpi-card is-amber">
            <div class="inv-kpi-label">Low / Out of Stock</div>
            <div class="inv-kpi-value" style="color: #b45309;">{{ number_format($lowStockCount + $outOfStockCount) }}</div>
            <div class="inv-kpi-sub">{{ $lowStockCount }} low · {{ $outOfStockCount }} out</div>
        </div>
        <div class="inv-kpi-card is-slate">
            <div class="inv-kpi-label">Expired On-Hand</div>
            <div class="inv-kpi-value" style="color: #dc2626;">{{ number_format($expiredCount) }}</div>
            <div class="inv-kpi-sub">{{ $totalSuppliers }} active supplier(s)</div>
        </div>
    </div>

    <!-- CATEGORY & SUPPLIER BREAKDOWN -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 20px; margin-bottom: 22px;">
        <div class="card" style="background: var(--card-bg); padding: 20px;">
            <h2 style="margin: 0 0 14px; color: var(--text-dark);">Category Breakdown</h2>
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="border-bottom: 1px solid var(--border); text-align: left;">
                            <th style="padding: 10px;">Category</th>
                            <th style="padding: 10px;">Items</th>
                            <th style="padding: 10px;">Units</th>
                            <th style="padding: 10px;">Cost Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($categoryBreakdown as $cat)
                            <tr style="border-bottom: 1px solid var(--border);">
                                <td style="padding: 10px; font-weight: 700;">{{ $cat->category }}</td>
                                <td style="padding: 10px;">{{ number_format($cat->count) }}</td>
                                <td style="padding: 10px;">{{ number_format($cat->total_units) }}</td>
                                <td style="padding: 10px;">₱{{ number_format($cat->total_value, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" style="padding: 18px; text-align: center; color: var(--text-muted);">No category data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card" style="background: var(--card-bg); padding: 20px;">
            <h2 style="margin: 0 0 14px; color: var(--text-dark);">Supplier Distribution</h2>
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="border-bottom: 1px solid var(--border); text-align: left;">
                            <th style="padding: 10px;">Supplier</th>
                            <th style="padding: 10px;">Items</th>
                            <th style="padding: 10px;">Total Units</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($supplierBreakdown as $sup)
                            <tr style="border-bottom: 1px solid var(--border);">
                                <td style="padding: 10px; font-weight: 700;">{{ $sup->supplier }}</td>
                                <td style="padding: 10px;">{{ number_format($sup->count) }}</td>
                                <td style="padding: 10px;">{{ number_format($sup->total_units) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" style="padding: 18px; text-align: center; color: var(--text-muted);">No supplier data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- REPLENISHMENT LIST -->
    <div class="card" style="background: var(--card-bg); padding: 22px; margin-bottom: 22px;">
        <h2 style="margin: 0 0 14px; color: var(--text-dark);">Critical Replenishment List ({{ $replenishmentList->count() }})</h2>
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; min-width: 640px;">
                <thead>
                    <tr style="border-bottom: 1px solid var(--border); text-align: left;">
                        <th style="padding: 11px 12px;">Supplement</th>
                        <th style="padding: 11px 12px;">Category</th>
                        <th style="padding: 11px 12px;">Supplier</th>
                        <th style="padding: 11px 12px;">Stock</th>
                        <th style="padding: 11px 12px;">Threshold</th>
                        <th style="padding: 11px 12px;">Purchase Price</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($replenishmentList as $item)
                        <tr style="border-bottom: 1px solid var(--border);">
                            <td style="padding: 11px 12px; font-weight: 700;">{{ $item->product_name }}</td>
                            <td style="padding: 11px 12px; color: var(--text-muted);">{{ $item->category?->name ?? '—' }}</td>
                            <td style="padding: 11px 12px;">{{ $item->supplier?->supplier_name ?? 'Unassigned' }}</td>
                            <td style="padding: 11px 12px; font-weight: 700; color: {{ $item->stock_quantity <= 0 ? '#dc2626' : '#b45309' }};">{{ $item->stock_quantity }}</td>
                            <td style="padding: 11px 12px; color: var(--text-muted);">{{ $item->low_stock_threshold ?? '—' }}</td>
                            <td style="padding: 11px 12px;">₱{{ number_format($item->purchase_price ?? 0, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" style="padding: 20px; text-align: center; color: var(--text-muted);">No supplements currently require replenishment.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- SHELF-LIFE & EXPIRATION MONITORING -->
    <div class="card" style="background: var(--card-bg); padding: 22px;">
        <h2 style="margin: 0 0 14px; color: var(--text-dark);">Shelf-Life &amp; Expiration Monitoring ({{ $shelfLifeAlerts->count() }})</h2>
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; min-width: 600px;">
                <thead>
                    <tr style="border-bottom: 1px solid var(--border); text-align: left;">
                        <th style="padding: 11px 12px;">Supplement</th>
                        <th style="padding: 11px 12px;">Supplier</th>
                        <th style="padding: 11px 12px;">Stock</th>
                        <th style="padding: 11px 12px;">Expiration Date</th>
                        <th style="padding: 11px 12px;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($shelfLifeAlerts as $item)
                        @php $daysLeft = \Carbon\Carbon::today()->diffInDays($item->expiration_date, false); @endphp
                        <tr style="border-bottom: 1px solid var(--border);">
                            <td style="padding: 11px 12px; font-weight: 700;">{{ $item->product_name }}</td>
                            <td style="padding: 11px 12px; color: var(--text-muted);">{{ $item->supplier?->supplier_name ?? 'Unassigned' }}</td>
                            <td style="padding: 11px 12px;">{{ number_format($item->stock_quantity) }}</td>
                            <td style="padding: 11px 12px; white-space: nowrap;">{{ \Carbon\Carbon::parse($item->expiration_date)->format('M d, Y') }}</td>
                            <td style="padding: 11px 12px;">
                                @if($daysLeft < 0)
                                    <span style="padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: 700; background: #fee2e2; color: #dc2626;">Expired</span>
                                @else
                                    <span style="padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: 700; background: #fef3c7; color: #b45309;">{{ $daysLeft }}d left</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" style="padding: 20px; text-align: center; color: var(--text-muted);">No supplements expiring within the next 60 days.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
