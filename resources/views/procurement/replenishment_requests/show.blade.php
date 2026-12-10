@extends('layouts.app')

@section('title', 'Approved Request #' . $replenishmentRequest->id)

@section('content')
<div class="container" style="max-width: 860px; margin: 28px auto; padding: 0 20px 36px;">

    <div style="margin-bottom: 18px;">
        <a href="{{ route('procurement.replenishment-requests.index') }}" style="color: #2563eb; text-decoration: none; font-weight: 600; font-size: 14px; display: inline-flex; align-items: center; gap: 6px;">
            <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i> Back to Approved Replenishment Requests
        </a>
    </div>

    <div class="card" style="background: var(--card-bg); border: 1px solid var(--border); border-radius: 14px; padding: 26px; margin-bottom: 20px;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px; margin-bottom: 18px;">
            <div>
                <h1 style="margin: 0 0 4px; color: var(--text-dark);">Approved Request #{{ $replenishmentRequest->id }}</h1>
                <p style="margin: 0; font-size: 13px; color: var(--text-muted);">
                    Approved by <strong>{{ $replenishmentRequest->reviewer?->name ?? 'Administrator' }}</strong>
                    on {{ $replenishmentRequest->reviewed_at?->format('M d, Y h:i A') ?? '—' }}
                </p>
            </div>
            @if($replenishmentRequest->remainingPlannedQuantity() > 0)
                <a href="{{ route('procurement.deliveries.create', ['replenishment_request_id' => $replenishmentRequest->id]) }}" style="background: #2563eb; color: #ffffff; padding: 10px 16px; border-radius: 8px; text-decoration: none; font-weight: 700; font-size: 13.5px;">
                    Create Linked Delivery
                </a>
            @endif
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; margin-bottom: 18px;">
            <div>
                <div style="font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Product</div>
                <div style="font-size: 15px; font-weight: 700; color: var(--text-dark); margin-top: 3px;">{{ $replenishmentRequest->product?->product_name ?? 'Archived Product' }}</div>
                <div style="font-size: 12px; color: var(--text-muted);">Current Stock: {{ $replenishmentRequest->product?->stock_quantity ?? '—' }} units</div>
            </div>
            <div>
                <div style="font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Approved Quantity</div>
                <div style="font-size: 15px; font-weight: 700; color: var(--text-dark); margin-top: 3px;">{{ $replenishmentRequest->quantity }} units</div>
            </div>
            <div>
                <div style="font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Fulfillment Progress</div>
                <div style="font-size: 15px; font-weight: 700; color: var(--text-dark); margin-top: 3px;">
                    {{ $replenishmentRequest->receivedDeliveryQuantity() }} received / {{ $replenishmentRequest->quantity }} ({{ $replenishmentRequest->remainingPlannedQuantity() }} schedulable)
                </div>
                <div style="font-size: 12px; color: var(--text-muted);">{{ $replenishmentRequest->fulfillmentStatusLabel() }}</div>
            </div>
            <div>
                <div style="font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Assigned Supplier</div>
                <div style="font-size: 15px; font-weight: 700; color: var(--text-dark); margin-top: 3px;">{{ $replenishmentRequest->product?->supplier?->supplier_name ?? 'Unassigned' }}</div>
            </div>
        </div>

        <div style="margin-bottom: 14px;">
            <div style="font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-bottom: 4px;">Staff Request Reason</div>
            <div style="padding: 12px 14px; border-radius: 8px; background: var(--background); border: 1px solid var(--border); color: var(--text-dark); font-size: 14px;">
                {{ $replenishmentRequest->reason }}
            </div>
        </div>

        @if($replenishmentRequest->decision_notes)
            <div>
                <div style="font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-bottom: 4px;">Admin Approval Notes</div>
                <div style="padding: 12px 14px; border-radius: 8px; background: var(--background); border: 1px solid var(--border); color: var(--text-dark); font-size: 14px;">
                    {{ $replenishmentRequest->decision_notes }}
                </div>
            </div>
        @endif
    </div>

    <div class="card" style="background: var(--card-bg); border: 1px solid var(--border); border-radius: 14px; padding: 24px;">
        <h2 style="margin: 0 0 12px; color: var(--text-dark);">Linked Supplier Deliveries ({{ $replenishmentRequest->deliveries->count() }})</h2>
        @forelse($replenishmentRequest->deliveries as $delivery)
            <div style="padding: 12px 0; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                <div>
                    <div style="font-weight: 700; color: var(--text-dark);">Delivery #{{ $delivery->id }} — {{ $delivery->supplier?->supplier_name ?? 'Supplier' }}</div>
                    <div style="font-size: 13px; color: var(--text-muted);">
                        Expected: {{ $delivery->expected_quantity }} units · ETA: {{ $delivery->expected_delivery_date?->format('M d, Y') }}
                        @if($delivery->supplier_reference) · Ref: {{ $delivery->supplier_reference }} @endif
                    </div>
                </div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <span style="padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; background: #eff6ff; color: #2563eb;">{{ $delivery->statusLabel() }}</span>
                    <a href="{{ route('procurement.deliveries.edit', $delivery) }}" style="font-size: 13px; color: #2563eb; font-weight: 600; text-decoration: none;">Update</a>
                </div>
            </div>
        @empty
            <p style="margin: 0; font-size: 14px; color: var(--text-muted);">No deliveries scheduled yet for this approved request.</p>
        @endforelse
    </div>
</div>
@endsection
