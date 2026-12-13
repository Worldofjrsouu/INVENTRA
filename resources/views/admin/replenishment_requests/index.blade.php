@extends('layouts.app')

@section('title', 'Replenishment Requests')

@section('content')
<div class="container" style="width: 100%; max-width: 100%; margin: 0; padding: 28px; box-sizing: border-box;">

    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; margin-bottom: 22px;">
        <div>
            <h1 style="margin: 0 0 4px; color: var(--text-dark);">Replenishment Requests</h1>
            <p style="margin: 0; font-size: 14px; color: var(--text-muted);">Review Procurement-prepared replenishment proposals, give final approval or rejection, and monitor delivery fulfillment.</p>
        </div>
        <a href="{{ route('admin.replenishment-requests.index', ['status' => 'pending_admin']) }}" style="display: inline-flex; align-items: center; gap: 7px; background: #2563eb; color: #ffffff; padding: 10px 16px; border-radius: 9px; text-decoration: none; font-weight: 700; font-size: 13.5px;">
            <i data-lucide="clock" style="width: 16px; height: 16px;"></i> Pending Admin Approval ({{ $stats['pending_admin'] ?? $stats['pending'] }})
        </a>
    </div>

    @if(session('success'))
        <div style="background: #ecfdf5; border: 1px solid #a7f3d0; color: #047857; border-radius: 10px; padding: 13px 18px; margin-bottom: 18px; font-size: 14px; font-weight: 600;">
            {{ session('success') }}
        </div>
    @endif

    @if(!$tableReady)
        <div class="card" style="background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 18px; border-radius: 12px;">
            The <code>replenishment_requests</code> migration has not yet been executed on this database.
        </div>
    @else
        <!-- STATS -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 14px; margin-bottom: 20px;">
            <div class="card" style="background: var(--card-bg); padding: 18px; border: 1px solid var(--border); border-radius: 12px;">
                <div style="font-size: 12px; font-weight: 700; text-transform: uppercase; color: var(--text-muted);">Pending Admin Approval</div>
                <div style="font-size: 28px; font-weight: 800; color: #b45309; margin-top: 4px;">{{ $stats['pending_admin'] ?? $stats['pending'] }}</div>
            </div>
            <div class="card" style="background: var(--card-bg); padding: 18px; border: 1px solid var(--border); border-radius: 12px;">
                <div style="font-size: 12px; font-weight: 700; text-transform: uppercase; color: var(--text-muted);">With Procurement</div>
                <div style="font-size: 28px; font-weight: 800; color: #2563eb; margin-top: 4px;">{{ $stats['pending_procurement'] ?? 0 }}</div>
            </div>
            <div class="card" style="background: var(--card-bg); padding: 18px; border: 1px solid var(--border); border-radius: 12px;">
                <div style="font-size: 12px; font-weight: 700; text-transform: uppercase; color: var(--text-muted);">Approved</div>
                <div style="font-size: 28px; font-weight: 800; color: #16a34a; margin-top: 4px;">{{ $stats['approved'] }}</div>
            </div>
            <div class="card" style="background: var(--card-bg); padding: 18px; border: 1px solid var(--border); border-radius: 12px;">
                <div style="font-size: 12px; font-weight: 700; text-transform: uppercase; color: var(--text-muted);">Rejected</div>
                <div style="font-size: 28px; font-weight: 800; color: #dc2626; margin-top: 4px;">{{ $stats['rejected'] }}</div>
            </div>
        </div>

        <!-- FILTERS -->
        <form method="GET" action="{{ route('admin.replenishment-requests.index') }}" class="card" style="background: var(--card-bg); padding: 16px; border: 1px solid var(--border); border-radius: 12px; margin-bottom: 18px; display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end;">
            <div>
                <label for="status" style="display: block; font-size: 12px; font-weight: 700; color: var(--text-muted); margin-bottom: 5px;">Status</label>
                <select id="status" name="status" style="padding: 9px 12px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">
                    <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>All</option>
                    <option value="pending_admin" {{ in_array($statusFilter, ['pending', 'pending_admin'], true) ? 'selected' : '' }}>Pending Admin Approval</option>
                    <option value="pending_procurement" {{ $statusFilter === 'pending_procurement' ? 'selected' : '' }}>Pending Procurement Review</option>
                    <option value="approved" {{ $statusFilter === 'approved' ? 'selected' : '' }}>Approved</option>
                    <option value="rejected" {{ $statusFilter === 'rejected' ? 'selected' : '' }}>Rejected</option>
                </select>
            </div>
            <div>
                <label for="priority" style="display: block; font-size: 12px; font-weight: 700; color: var(--text-muted); margin-bottom: 5px;">Priority</label>
                <select id="priority" name="priority" style="padding: 9px 12px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">
                    <option value="all" {{ $priorityFilter === 'all' ? 'selected' : '' }}>All</option>
                    <option value="urgent" {{ $priorityFilter === 'urgent' ? 'selected' : '' }}>Urgent</option>
                    <option value="high" {{ $priorityFilter === 'high' ? 'selected' : '' }}>High</option>
                    <option value="normal" {{ $priorityFilter === 'normal' ? 'selected' : '' }}>Normal</option>
                    <option value="low" {{ $priorityFilter === 'low' ? 'selected' : '' }}>Low</option>
                </select>
            </div>
            <div>
                <label for="fulfillment" style="display: block; font-size: 12px; font-weight: 700; color: var(--text-muted); margin-bottom: 5px;">Fulfillment</label>
                <select id="fulfillment" name="fulfillment" style="padding: 9px 12px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">
                    <option value="all" {{ ($fulfillmentFilter ?? 'all') === 'all' ? 'selected' : '' }}>All</option>
                    <option value="partially_fulfilled" {{ ($fulfillmentFilter ?? 'all') === 'partially_fulfilled' ? 'selected' : '' }}>Partially Fulfilled</option>
                </select>
            </div>
            <div>
                <label for="product_id" style="display: block; font-size: 12px; font-weight: 700; color: var(--text-muted); margin-bottom: 5px;">Product</label>
                <select id="product_id" name="product_id" style="padding: 9px 12px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">
                    <option value="">All Products</option>
                    @foreach($products as $prod)
                        <option value="{{ $prod->id }}" {{ (string) $productFilter === (string) $prod->id ? 'selected' : '' }}>{{ $prod->product_name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="requested_by" style="display: block; font-size: 12px; font-weight: 700; color: var(--text-muted); margin-bottom: 5px;">Requester</label>
                <select id="requested_by" name="requested_by" style="padding: 9px 12px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">
                    <option value="">All Staff</option>
                    @foreach($requesters as $staffUser)
                        <option value="{{ $staffUser->id }}" {{ (string) $requesterFilter === (string) $staffUser->id ? 'selected' : '' }}>{{ $staffUser->name }}</option>
                    @endforeach
                </select>
            </div>
            <div style="flex: 1; min-width: 180px;">
                <label for="search" style="display: block; font-size: 12px; font-weight: 700; color: var(--text-muted); margin-bottom: 5px;">Search</label>
                <input type="text" id="search" name="search" value="{{ $search }}" placeholder="Product, staff, or reason..."
                    style="width: 100%; padding: 9px 12px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark); box-sizing: border-box;">
            </div>
            <button type="submit" style="background: #2563eb; color: #ffffff; border: none; padding: 9px 16px; border-radius: 8px; font-weight: 700; cursor: pointer;">Filter</button>
            <a href="{{ route('admin.replenishment-requests.index') }}" style="padding: 9px 14px; border: 1px solid var(--border); border-radius: 8px; color: var(--text-muted); text-decoration: none; font-size: 13px; font-weight: 600;">Reset</a>
        </form>

        <!-- TABLE -->
        <div class="card" style="background: var(--card-bg); border: 1px solid var(--border); border-radius: 12px; overflow: hidden;">
            <div style="width: 100%; overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; min-width: 820px;">
                    <thead>
                        <tr style="border-bottom: 1px solid var(--border); text-align: left;">
                            <th style="padding: 13px 16px;">ID</th>
                            <th style="padding: 13px 16px;">Product</th>
                            <th style="padding: 13px 16px;">Requested By</th>
                            <th style="padding: 13px 16px;">Qty / Planned</th>
                            <th style="padding: 13px 16px;">Priority</th>
                            <th style="padding: 13px 16px;">Status</th>
                            <th style="padding: 13px 16px;">Reviewer</th>
                            <th style="padding: 13px 16px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($requests as $req)
                            <tr style="border-bottom: 1px solid var(--border);">
                                <td style="padding: 13px 16px; font-weight: 700;">#{{ $req->id }}</td>
                                <td style="padding: 13px 16px;">
                                    <div style="font-weight: 700; color: var(--text-dark);">{{ $req->product?->product_name ?? 'Archived Product' }}</div>
                                    <div style="font-size: 12px; color: var(--text-muted);">Stock: {{ $req->product?->stock_quantity ?? '—' }}</div>
                                </td>
                                <td style="padding: 13px 16px;">
                                    <div>{{ $req->requester?->name ?? 'Staff' }}</div>
                                    <div style="font-size: 12px; color: var(--text-muted);">{{ $req->created_at?->format('M d, Y') }}</div>
                                </td>
                                <td style="padding: 13px 16px;">
                                    <strong>{{ $req->approvedQuantity() }}</strong>
                                    @if($req->proposed_quantity !== null && $req->proposed_quantity !== $req->quantity)
                                        <div style="font-size: 11.5px; color: var(--text-muted);">Staff req: {{ $req->quantity }}</div>
                                    @endif
                                    @if($req->isApproved())
                                        <div style="font-size: 12px; color: var(--text-muted);">Scheduled: {{ $req->plannedDeliveryQuantity() }}/{{ $req->approvedQuantity() }}</div>
                                    @endif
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
                                    @php
                                        $sColors = match($req->status) {
                                            'approved' => 'background:#dcfce7;color:#15803d;',
                                            'rejected' => 'background:#fee2e2;color:#dc2626;',
                                            default    => 'background:#fef3c7;color:#b45309;',
                                        };
                                    @endphp
                                    <span style="display:inline-block; padding:4px 10px; border-radius:999px; font-size:12px; font-weight:700; {{ $sColors }}">{{ $req->statusLabel() }}</span>
                                </td>
                                <td style="padding: 13px 16px; font-size: 13px; color: var(--text-muted);">
                                    {{ $req->reviewer?->name ?? '—' }}
                                </td>
                                <td style="padding: 13px 16px;">
                                    <a href="{{ route('admin.replenishment-requests.show', $req) }}" style="display: inline-flex; align-items: center; gap: 5px; padding: 6px 12px; border-radius: 7px; background: {{ $req->isPendingAdmin() ? '#2563eb' : '#eff6ff' }}; color: {{ $req->isPendingAdmin() ? '#ffffff' : '#2563eb' }}; text-decoration: none; font-size: 13px; font-weight: 700;">
                                        {{ $req->isPendingAdmin() ? 'Review Proposal' : 'View' }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" style="padding: 32px; text-align: center; color: var(--text-muted);">
                                    No replenishment requests match the current filters.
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
