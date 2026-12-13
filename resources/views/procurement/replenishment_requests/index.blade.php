@extends('layouts.app')

@section('title', 'Replenishment Requests — Procurement')

@section('content')
<div class="container" style="width: 100%; max-width: 100%; margin: 0; padding: 28px; box-sizing: border-box;">

    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; margin-bottom: 22px;">
        <div>
            <h1 style="margin: 0 0 4px; color: var(--text-dark);">Replenishment Requests</h1>
            <p style="margin: 0; font-size: 14px; color: var(--text-muted);">Review Staff requests, prepare supplier proposals for Admin approval, and schedule deliveries for Admin-approved requests.</p>
        </div>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <a href="{{ route('procurement.replenishment-requests.index', ['status' => 'pending_procurement']) }}" style="display: inline-flex; align-items: center; gap: 7px; background: #2563eb; color: #ffffff; padding: 10px 16px; border-radius: 9px; text-decoration: none; font-weight: 700; font-size: 13.5px;">
                <i data-lucide="file-edit" style="width: 16px; height: 16px;"></i> Pending Proposal Review ({{ $stats['pending_procurement'] ?? 0 }})
            </a>
            <a href="{{ route('procurement.deliveries.index') }}" style="display: inline-flex; align-items: center; gap: 7px; background: var(--card-bg); color: var(--text-dark); border: 1px solid var(--border); padding: 10px 16px; border-radius: 9px; text-decoration: none; font-weight: 600; font-size: 13.5px;">
                <i data-lucide="package-check" style="width: 16px; height: 16px;"></i> View All Deliveries
            </a>
        </div>
    </div>

    @if(session('success'))
        <div style="background: #ecfdf5; border: 1px solid #a7f3d0; color: #047857; border-radius: 10px; padding: 13px 18px; margin-bottom: 18px; font-size: 14px; font-weight: 600;">
            {{ session('success') }}
        </div>
    @endif

    @if(!$tableReady)
        <div class="card" style="background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 18px; border-radius: 12px;">
            Replenishment Requests table is not yet migrated in this database environment.
        </div>
    @else
        <!-- STATS -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(175px, 1fr)); gap: 14px; margin-bottom: 20px;">
            <div class="card" style="background: var(--card-bg); padding: 16px; border: 1px solid var(--border); border-radius: 12px;">
                <div style="font-size: 11.5px; font-weight: 700; text-transform: uppercase; color: var(--text-muted);">Pending Proposal Review</div>
                <div style="font-size: 26px; font-weight: 800; color: #d97706; margin-top: 4px;">{{ $stats['pending_procurement'] ?? 0 }}</div>
            </div>
            <div class="card" style="background: var(--card-bg); padding: 16px; border: 1px solid var(--border); border-radius: 12px;">
                <div style="font-size: 11.5px; font-weight: 700; text-transform: uppercase; color: var(--text-muted);">Pending Admin Approval</div>
                <div style="font-size: 26px; font-weight: 800; color: #2563eb; margin-top: 4px;">{{ $stats['pending_admin'] ?? 0 }}</div>
            </div>
            <div class="card" style="background: var(--card-bg); padding: 16px; border: 1px solid var(--border); border-radius: 12px;">
                <div style="font-size: 11.5px; font-weight: 700; text-transform: uppercase; color: var(--text-muted);">Approved</div>
                <div style="font-size: 26px; font-weight: 800; color: #16a34a; margin-top: 4px;">{{ $stats['approved'] ?? 0 }}</div>
            </div>
            <div class="card" style="background: var(--card-bg); padding: 16px; border: 1px solid var(--border); border-radius: 12px;">
                <div style="font-size: 11.5px; font-weight: 700; text-transform: uppercase; color: var(--text-muted);">Rejected</div>
                <div style="font-size: 26px; font-weight: 800; color: #dc2626; margin-top: 4px;">{{ $stats['rejected'] ?? 0 }}</div>
            </div>
        </div>

        <!-- FILTERS -->
        <form method="GET" action="{{ route('procurement.replenishment-requests.index') }}" class="card" style="background: var(--card-bg); padding: 16px; border: 1px solid var(--border); border-radius: 12px; margin-bottom: 18px; display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end;">
            <div>
                <label for="status" style="display: block; font-size: 12px; font-weight: 700; color: var(--text-muted); margin-bottom: 5px;">Workflow Stage</label>
                <select id="status" name="status" style="padding: 9px 12px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">
                    <option value="all" {{ ($statusFilter ?? 'all') === 'all' ? 'selected' : '' }}>All Stages</option>
                    <option value="pending_procurement" {{ ($statusFilter ?? '') === 'pending_procurement' ? 'selected' : '' }}>Pending Procurement Review</option>
                    <option value="pending_admin" {{ ($statusFilter ?? '') === 'pending_admin' ? 'selected' : '' }}>Pending Admin Approval</option>
                    <option value="approved" {{ ($statusFilter ?? '') === 'approved' ? 'selected' : '' }}>Approved (Delivery Coordination)</option>
                    <option value="rejected" {{ ($statusFilter ?? '') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                </select>
            </div>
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
            @if(($statusFilter ?? 'all') !== 'all' || $priorityFilter !== 'all' || $search !== '')
                <a href="{{ route('procurement.replenishment-requests.index') }}" style="padding: 9px 14px; border: 1px solid var(--border); border-radius: 8px; color: var(--text-muted); text-decoration: none; font-size: 13px; font-weight: 600;">Reset</a>
            @endif
        </form>

        <div class="card" style="background: var(--card-bg); border: 1px solid var(--border); border-radius: 12px; overflow: hidden;">
            <div style="width: 100%; overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; min-width: 860px;">
                    <thead>
                        <tr style="border-bottom: 1px solid var(--border); text-align: left;">
                            <th style="padding: 13px 16px;">Request #</th>
                            <th style="padding: 13px 16px;">Product &amp; Supplier</th>
                            <th style="padding: 13px 16px;">Requested / Proposed Qty</th>
                            <th style="padding: 13px 16px;">Workflow Status</th>
                            <th style="padding: 13px 16px;">Priority</th>
                            <th style="padding: 13px 16px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($requests as $req)
                            @php
                                $remaining = $req->isApproved() ? $req->remainingPlannedQuantity() : 0;
                                $statusColor = match($req->status) {
                                    \App\Models\ReplenishmentRequest::STATUS_PENDING_PROCUREMENT => 'background:#fef3c7;color:#b45309;',
                                    \App\Models\ReplenishmentRequest::STATUS_PENDING_ADMIN,
                                    \App\Models\ReplenishmentRequest::STATUS_PENDING             => 'background:#dbeafe;color:#1d4ed8;',
                                    \App\Models\ReplenishmentRequest::STATUS_APPROVED            => 'background:#dcfce7;color:#15803d;',
                                    \App\Models\ReplenishmentRequest::STATUS_REJECTED            => 'background:#fee2e2;color:#dc2626;',
                                    default                                                      => 'background:#f1f5f9;color:#475569;',
                                };
                            @endphp
                            <tr style="border-bottom: 1px solid var(--border);">
                                <td style="padding: 13px 16px; font-weight: 700;">#{{ $req->id }}</td>
                                <td style="padding: 13px 16px;">
                                    <div style="font-weight: 700; color: var(--text-dark);">{{ $req->product?->product_name ?? 'Archived Product' }}</div>
                                    <div style="font-size: 12px; color: var(--text-muted);">
                                        {{ $req->proposedSupplier?->supplier_name ?? $req->product?->supplier?->supplier_name ?? 'Supplier TBD' }}
                                    </div>
                                </td>
                                <td style="padding: 13px 16px;">
                                    <div style="font-weight: 700;">{{ $req->approvedQuantity() }} units</div>
                                    @if($req->proposed_quantity !== null && $req->proposed_quantity !== $req->quantity)
                                        <div style="font-size: 11.5px; color: var(--text-muted);">Staff requested: {{ $req->quantity }}</div>
                                    @endif
                                    @if($req->isApproved())
                                        <div style="font-size: 11.5px; color: var(--text-muted);">
                                            {{ $req->receivedDeliveryQuantity() }} received · {{ $remaining }} remaining
                                        </div>
                                    @endif
                                </td>
                                <td style="padding: 13px 16px;">
                                    <span style="display:inline-block; padding:4px 10px; border-radius:999px; font-size:12px; font-weight:700; {{ $statusColor }}">{{ $req->statusLabel() }}</span>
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
                                <td style="padding: 13px 16px;">
                                    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                        @if($req->isPendingProcurement())
                                            <a href="{{ route('procurement.replenishment-requests.show', $req) }}" style="padding: 6px 12px; border-radius: 7px; background: #d97706; color: #ffffff; text-decoration: none; font-size: 12.5px; font-weight: 700;">Prepare Proposal</a>
                                        @else
                                            <a href="{{ route('procurement.replenishment-requests.show', $req) }}" style="padding: 6px 11px; border-radius: 7px; border: 1px solid var(--border); color: var(--text-dark); text-decoration: none; font-size: 12.5px; font-weight: 600;">Details</a>
                                        @endif
                                        @if($req->isApproved() && $remaining > 0)
                                            <a href="{{ route('procurement.deliveries.create', ['replenishment_request_id' => $req->id]) }}" style="padding: 6px 11px; border-radius: 7px; background: #2563eb; color: #ffffff; text-decoration: none; font-size: 12.5px; font-weight: 700;">Schedule Delivery</a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="padding: 32px; text-align: center; color: var(--text-muted);">
                                    No replenishment requests found for the selected filter.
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
