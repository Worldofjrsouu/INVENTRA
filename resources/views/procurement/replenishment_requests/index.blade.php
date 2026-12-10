@extends('layouts.app')

@section('title', 'Approved Replenishment Requests')

@section('content')
<div class="container" style="width: 100%; max-width: 100%; margin: 0; padding: 28px; box-sizing: border-box;">

    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; margin-bottom: 22px;">
        <div>
            <h1 style="margin: 0 0 4px; color: var(--text-dark);">Approved Replenishment Requests</h1>
            <p style="margin: 0; font-size: 14px; color: var(--text-muted);">Coordinate supplier deliveries for Admin-approved replenishment requests. Every new delivery must be linked to an approved request.</p>
        </div>
        <a href="{{ route('procurement.deliveries.index') }}" style="display: inline-flex; align-items: center; gap: 7px; background: var(--card-bg); color: var(--text-dark); border: 1px solid var(--border); padding: 10px 16px; border-radius: 9px; text-decoration: none; font-weight: 600; font-size: 13.5px;">
            <i data-lucide="package-check" style="width: 16px; height: 16px;"></i> View All Deliveries
        </a>
    </div>

    @if(!$tableReady)
        <div class="card" style="background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 18px; border-radius: 12px;">
            Replenishment Requests table is not yet migrated in this database environment.
        </div>
    @else
        <!-- FILTERS -->
        <form method="GET" action="{{ route('procurement.replenishment-requests.index') }}" class="card" style="background: var(--card-bg); padding: 16px; border: 1px solid var(--border); border-radius: 12px; margin-bottom: 18px; display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end;">
            <div>
                <label for="priority" style="display: block; font-size: 12px; font-weight: 700; color: var(--text-muted); margin-bottom: 5px;">Priority</label>
                <select id="priority" name="priority" style="padding: 9px 12px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">
                    <option value="all" {{ $priorityFilter === 'all' ? 'selected' : '' }}>All Priorities</option>
                    <option value="urgent" {{ $priorityFilter === 'urgent' ? 'selected' : '' }}>Urgent</option>
                    <option value="high" {{ $priorityFilter === 'high' ? 'selected' : '' }}>High</option>
                    <option value="normal" {{ $priorityFilter === 'normal' ? 'selected' : '' }}>Normal</option>
                    <option value="low" {{ $priorityFilter === 'low' ? 'selected' : '' }}>Low</option>
                </select>
            </div>
            <div style="flex: 1; min-width: 200px;">
                <label for="search" style="display: block; font-size: 12px; font-weight: 700; color: var(--text-muted); margin-bottom: 5px;">Search</label>
                <input type="text" id="search" name="search" value="{{ $search }}" placeholder="Product name or notes..."
                    style="width: 100%; padding: 9px 12px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark); box-sizing: border-box;">
            </div>
            <button type="submit" style="background: #2563eb; color: #ffffff; border: none; padding: 9px 16px; border-radius: 8px; font-weight: 700; cursor: pointer;">Filter</button>
            @if($priorityFilter !== 'all' || $search !== '')
                <a href="{{ route('procurement.replenishment-requests.index') }}" style="padding: 9px 14px; border: 1px solid var(--border); border-radius: 8px; color: var(--text-muted); text-decoration: none; font-size: 13px; font-weight: 600;">Reset</a>
            @endif
        </form>

        <div class="card" style="background: var(--card-bg); border: 1px solid var(--border); border-radius: 12px; overflow: hidden;">
            <div style="width: 100%; overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; min-width: 820px;">
                    <thead>
                        <tr style="border-bottom: 1px solid var(--border); text-align: left;">
                            <th style="padding: 13px 16px;">Request #</th>
                            <th style="padding: 13px 16px;">Product &amp; Supplier</th>
                            <th style="padding: 13px 16px;">Approved Qty</th>
                            <th style="padding: 13px 16px;">Scheduled / Remaining</th>
                            <th style="padding: 13px 16px;">Priority</th>
                            <th style="padding: 13px 16px;">Approved By</th>
                            <th style="padding: 13px 16px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($requests as $req)
                            @php
                                $planned = $req->plannedDeliveryQuantity();
                                $received = $req->receivedDeliveryQuantity();
                                $remaining = $req->remainingPlannedQuantity();
                                $fulfillmentLabel = $req->fulfillmentStatusLabel();
                                $fulfillColor = match($fulfillmentLabel) {
                                    'Fulfilled'           => 'background:#dcfce7;color:#15803d;',
                                    'Partially Fulfilled' => 'background:#ffedd5;color:#c2410c;',
                                    'In Progress'         => 'background:#dbeafe;color:#1d4ed8;',
                                    default               => 'background:#f1f5f9;color:#475569;',
                                };
                            @endphp
                            <tr style="border-bottom: 1px solid var(--border);">
                                <td style="padding: 13px 16px; font-weight: 700;">#{{ $req->id }}</td>
                                <td style="padding: 13px 16px;">
                                    <div style="font-weight: 700; color: var(--text-dark);">{{ $req->product?->product_name ?? 'Archived Product' }}</div>
                                    <div style="font-size: 12px; color: var(--text-muted);">{{ $req->product?->supplier?->supplier_name ?? 'Unassigned Supplier' }}</div>
                                </td>
                                <td style="padding: 13px 16px; font-weight: 700;">{{ $req->quantity }} units</td>
                                <td style="padding: 13px 16px;">
                                    <div><strong>{{ $received }}</strong> received · <strong>{{ $planned }}</strong> committed · <strong style="color: {{ $remaining > 0 ? '#2563eb' : '#16a34a' }};">{{ $remaining }}</strong> remaining</div>
                                    <span style="display:inline-block; margin-top:4px; padding:2px 8px; border-radius:999px; font-size:11px; font-weight:700; {{ $fulfillColor }}">{{ $fulfillmentLabel }}</span>
                                </td>
                                <td style="padding: 13px 16px;">
                                    @php
                                        $pColors = match($req->priority) {
                                            'urgent' => 'background:#fee2e2;color:#dc2626;',
                                            'high'   => 'background:#ffedd5;color:#c2410c;',
                                            'normal' => 'background:#eff6ff;color:#2563eb;',
                                            default  => 'background:#f1f5f9;color:#475569;',
                                        };
                                    @endphp
                                    <span style="display:inline-block; padding:4px 10px; border-radius:999px; font-size:12px; font-weight:700; {{ $pColors }}">{{ $req->priorityLabel() }}</span>
                                </td>
                                <td style="padding: 13px 16px; font-size: 13px; color: var(--text-muted);">
                                    <div>{{ $req->reviewer?->name ?? 'Admin' }}</div>
                                    <div style="font-size: 12px;">{{ $req->reviewed_at?->format('M d, Y') }}</div>
                                </td>
                                <td style="padding: 13px 16px;">
                                    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                        <a href="{{ route('procurement.replenishment-requests.show', $req) }}" style="padding: 6px 11px; border-radius: 7px; border: 1px solid var(--border); color: var(--text-dark); text-decoration: none; font-size: 12.5px; font-weight: 600;">Details</a>
                                        @if($remaining > 0)
                                            <a href="{{ route('procurement.deliveries.create', ['replenishment_request_id' => $req->id]) }}" style="padding: 6px 11px; border-radius: 7px; background: #2563eb; color: #ffffff; text-decoration: none; font-size: 12.5px; font-weight: 700;">Create Linked Delivery</a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" style="padding: 32px; text-align: center; color: var(--text-muted);">
                                    No Admin-approved replenishment requests are currently waiting for coordination.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($requests instanceof \Illuminate\Pagination\LengthAwarePaginator && $requests->hasPages())
                <div style="padding: 14px 18px; border-top: 1px solid var(--border);">
                    {{ $requests->links() }}
                </div>
            @endif
        </div>
    @endif
</div>
@endsection
