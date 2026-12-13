@extends('layouts.app')

@section('title', 'Replenishment Request #' . $replenishmentRequest->id)

@section('content')
<div class="container" style="max-width: 860px; margin: 28px auto; padding: 0 20px 36px;">

    <div style="margin-bottom: 18px;">
        <a href="{{ route('staff.replenishment-requests.index') }}" style="color: #2563eb; text-decoration: none; font-weight: 600; font-size: 14px; display: inline-flex; align-items: center; gap: 6px;">
            <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i> Back to My Replenishment Requests
        </a>
    </div>

    @if(session('success'))
        <div style="background: #ecfdf5; border: 1px solid #a7f3d0; color: #047857; border-radius: 10px; padding: 13px 18px; margin-bottom: 18px; font-size: 14px; font-weight: 600;">
            {{ session('success') }}
        </div>
    @endif

    <div class="card" style="background: var(--card-bg); border: 1px solid var(--border); border-radius: 14px; padding: 26px; margin-bottom: 20px;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px; margin-bottom: 18px;">
            <div>
                <h1 style="margin: 0 0 4px; color: var(--text-dark);">Replenishment Request #{{ $replenishmentRequest->id }}</h1>
                <p style="margin: 0; font-size: 13px; color: var(--text-muted);">Submitted {{ $replenishmentRequest->created_at?->format('M d, Y h:i A') }}</p>
            </div>
            @php
                $sColors = match($replenishmentRequest->status) {
                    'approved'            => 'background:#dcfce7;color:#15803d;',
                    'rejected'            => 'background:#fee2e2;color:#dc2626;',
                    'pending_procurement' => 'background:#eff6ff;color:#2563eb;',
                    default               => 'background:#fef3c7;color:#b45309;',
                };
            @endphp
            <span style="padding: 6px 14px; border-radius: 999px; font-size: 13px; font-weight: 700; {{ $sColors }}">
                {{ $replenishmentRequest->statusLabel() }}
            </span>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 18px;">
            <div>
                <div style="font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Product</div>
                <div style="font-size: 15px; font-weight: 700; color: var(--text-dark); margin-top: 3px;">{{ $replenishmentRequest->product?->product_name ?? 'Archived Product' }}</div>
                <div style="font-size: 12px; color: var(--text-muted);">Current Stock: {{ $replenishmentRequest->product?->stock_quantity ?? '—' }} units</div>
            </div>
            <div>
                <div style="font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Requested Quantity</div>
                <div style="font-size: 15px; font-weight: 700; color: var(--text-dark); margin-top: 3px;">{{ $replenishmentRequest->quantity }} units</div>
            </div>
            <div>
                <div style="font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Priority</div>
                <div style="font-size: 15px; font-weight: 700; color: var(--text-dark); margin-top: 3px;">{{ $replenishmentRequest->priorityLabel() }}</div>
            </div>
        </div>

        <div style="margin-bottom: 18px;">
            <div style="font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-bottom: 4px;">Submitted Reason</div>
            <div style="padding: 12px 14px; border-radius: 8px; background: var(--background); border: 1px solid var(--border); color: var(--text-dark); font-size: 14px;">
                {{ $replenishmentRequest->reason }}
            </div>
        </div>

        @if($replenishmentRequest->prepared_at || $replenishmentRequest->proposed_supplier_id)
            <div style="padding: 16px; border-radius: 10px; border: 1px solid var(--border); background: var(--background); margin-bottom: 16px;">
                <div style="font-size: 13px; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Procurement Proposal</div>
                <div style="font-size: 13px; color: var(--text-muted); margin-bottom: 8px;">
                    Prepared by <strong>{{ $replenishmentRequest->preparer?->name ?? 'Procurement Officer' }}</strong>
                    @if($replenishmentRequest->prepared_at)
                        on {{ $replenishmentRequest->prepared_at->format('M d, Y h:i A') }}
                    @endif
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 10px; font-size: 13.5px; color: var(--text-dark); margin-bottom: 8px;">
                    <div><strong>Proposed Supplier:</strong> {{ $replenishmentRequest->proposedSupplier?->supplier_name ?? '—' }}</div>
                    <div><strong>Proposed Qty:</strong> {{ $replenishmentRequest->approvedQuantity() }} units</div>
                    <div><strong>Expected Delivery:</strong> {{ $replenishmentRequest->proposed_delivery_date?->format('M d, Y') ?? '—' }}</div>
                </div>
                @if($replenishmentRequest->procurement_notes)
                    <div style="font-size: 13.5px; color: var(--text-dark);">
                        <strong>Procurement Remarks:</strong> {{ $replenishmentRequest->procurement_notes }}
                    </div>
                @endif
            </div>
        @elseif($replenishmentRequest->isPendingProcurement())
            <div style="padding: 14px 16px; border-radius: 10px; border: 1px solid #bfdbfe; background: #eff6ff; color: #1e40af; font-size: 13.5px; font-weight: 600;">
                This request is currently in the Procurement Officer review queue for supplier selection and proposal preparation before Admin approval.
            </div>
        @endif

        @if($replenishmentRequest->isApproved() || $replenishmentRequest->isRejected())
            <div style="padding: 16px; border-radius: 10px; border: 1px solid var(--border); background: var(--background);">
                <div style="font-size: 13px; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Admin Final Decision</div>
                <div style="font-size: 13px; color: var(--text-muted); margin-bottom: 8px;">
                    Reviewed by <strong>{{ $replenishmentRequest->reviewer?->name ?? 'Administrator' }}</strong>
                    on {{ $replenishmentRequest->reviewed_at?->format('M d, Y h:i A') ?? '—' }}
                </div>
                <div style="font-size: 14px; color: var(--text-dark);">
                    <strong>Decision Notes:</strong> {{ $replenishmentRequest->decision_notes ?: 'No additional notes provided.' }}
                </div>
            </div>
        @endif
    </div>

    @if($replenishmentRequest->isApproved())
        <div class="card" style="background: var(--card-bg); border: 1px solid var(--border); border-radius: 14px; padding: 24px;">
            <h2 style="margin: 0 0 12px; color: var(--text-dark);">Linked Supplier Deliveries ({{ $replenishmentRequest->deliveries->count() }})</h2>
            @forelse($replenishmentRequest->deliveries as $delivery)
                <div style="padding: 12px 0; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                    <div>
                        <div style="font-weight: 700; color: var(--text-dark);">Delivery #{{ $delivery->id }} — {{ $delivery->supplier?->supplier_name ?? 'Supplier' }}</div>
                        <div style="font-size: 13px; color: var(--text-muted);">Expected: {{ $delivery->expected_quantity }} units · ETA: {{ $delivery->expected_delivery_date?->format('M d, Y') }}</div>
                    </div>
                    <span style="padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; background: #eff6ff; color: #2563eb;">{{ $delivery->statusLabel() }}</span>
                </div>
            @empty
                <p style="margin: 0; font-size: 14px; color: var(--text-muted);">Approved and awaiting supplier delivery scheduling by the Procurement Officer.</p>
            @endforelse
        </div>
    @endif
</div>
@endsection
