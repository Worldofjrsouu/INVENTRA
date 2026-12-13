@extends('layouts.app')

@section('title', 'Review Replenishment Request #' . $replenishmentRequest->id)

@section('content')
<div class="container" style="max-width: 900px; margin: 28px auto; padding: 0 20px 36px;">

    <div style="margin-bottom: 18px;">
        <a href="{{ route('admin.replenishment-requests.index') }}" style="color: #2563eb; text-decoration: none; font-weight: 600; font-size: 14px; display: inline-flex; align-items: center; gap: 6px;">
            <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i> Back to Replenishment Requests
        </a>
    </div>

    @if(session('success'))
        <div style="background: #ecfdf5; border: 1px solid #a7f3d0; color: #047857; border-radius: 10px; padding: 13px 18px; margin-bottom: 18px; font-size: 14px; font-weight: 600;">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div style="background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; padding: 14px 18px; border-radius: 10px; margin-bottom: 18px; font-size: 14px;">
            <strong>Unable to process decision:</strong>
            <ul style="margin: 6px 0 0 20px;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card" style="background: var(--card-bg); border: 1px solid var(--border); border-radius: 14px; padding: 26px; margin-bottom: 20px;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px; margin-bottom: 18px;">
            <div>
                <h1 style="margin: 0 0 4px; color: var(--text-dark);">Replenishment Request #{{ $replenishmentRequest->id }}</h1>
                <p style="margin: 0; font-size: 13px; color: var(--text-muted);">
                    Requested by <strong>{{ $replenishmentRequest->requester?->name ?? 'Inventory Staff' }}</strong>
                    on {{ $replenishmentRequest->created_at?->format('M d, Y h:i A') }}
                </p>
            </div>
            @php
                $sColors = match($replenishmentRequest->status) {
                    'approved' => 'background:#dcfce7;color:#15803d;',
                    'rejected' => 'background:#fee2e2;color:#dc2626;',
                    default    => 'background:#fef3c7;color:#b45309;',
                };
            @endphp
            <span style="padding: 6px 14px; border-radius: 999px; font-size: 13px; font-weight: 700; {{ $sColors }}">
                {{ $replenishmentRequest->statusLabel() }}
            </span>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 16px; margin-bottom: 18px;">
            <div>
                <div style="font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Supplement Product</div>
                <div style="font-size: 15px; font-weight: 700; color: var(--text-dark); margin-top: 3px;">{{ $replenishmentRequest->product?->product_name ?? 'Archived Product' }}</div>
                <div style="font-size: 12px; color: var(--text-muted);">Current Stock: {{ $replenishmentRequest->product?->stock_quantity ?? '—' }} / Threshold: {{ $replenishmentRequest->product?->low_stock_threshold ?? '—' }}</div>
            </div>
            <div>
                <div style="font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Requested Quantity</div>
                <div style="font-size: 15px; font-weight: 700; color: var(--text-dark); margin-top: 3px;">{{ $replenishmentRequest->quantity }} units</div>
            </div>
            <div>
                <div style="font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Priority</div>
                <div style="font-size: 15px; font-weight: 700; color: var(--text-dark); margin-top: 3px;">{{ $replenishmentRequest->priorityLabel() }}</div>
            </div>
            <div>
                <div style="font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Assigned Supplier</div>
                <div style="font-size: 15px; font-weight: 700; color: var(--text-dark); margin-top: 3px;">{{ $replenishmentRequest->product?->supplier?->supplier_name ?? 'Unassigned' }}</div>
            </div>
        </div>

        <div style="margin-bottom: 18px;">
            <div style="font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-bottom: 4px;">Staff Reason</div>
            <div style="padding: 12px 14px; border-radius: 8px; background: var(--background); border: 1px solid var(--border); color: var(--text-dark); font-size: 14px;">
                {{ $replenishmentRequest->reason }}
            </div>
        </div>

        @if($replenishmentRequest->prepared_at || $replenishmentRequest->proposed_supplier_id)
            <div style="padding: 16px; border-radius: 10px; border: 1px solid var(--border); background: var(--background); margin-bottom: 18px;">
                <div style="font-size: 13px; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Procurement Proposal</div>
                <div style="font-size: 13px; color: var(--text-muted); margin-bottom: 8px;">
                    Prepared by <strong>{{ $replenishmentRequest->preparer?->name ?? 'Procurement Officer' }}</strong>
                    @if($replenishmentRequest->prepared_at) on {{ $replenishmentRequest->prepared_at->format('M d, Y h:i A') }} @endif
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 12px; font-size: 14px; color: var(--text-dark); margin-bottom: 8px;">
                    <div><strong>Proposed Supplier:</strong> {{ $replenishmentRequest->proposedSupplier?->supplier_name ?? '—' }}</div>
                    <div><strong>Proposed Quantity:</strong> {{ $replenishmentRequest->approvedQuantity() }} units</div>
                    <div><strong>Expected Date:</strong> {{ $replenishmentRequest->proposed_delivery_date?->format('M d, Y') ?? '—' }}</div>
                </div>
                <div style="font-size: 13.5px; color: var(--text-dark);">
                    <strong>Procurement Remarks:</strong> {{ $replenishmentRequest->procurement_notes ?: 'No additional procurement remarks.' }}
                </div>
            </div>
        @endif

        @if($replenishmentRequest->isPendingProcurement())
            <div style="padding: 16px; border-radius: 10px; border: 1px solid #fde68a; background: rgba(245, 158, 11, 0.12); color: #b45309; font-size: 14px; font-weight: 600;">
                Awaiting Procurement Review: This Staff request is currently in Procurement's queue. Once Procurement prepares and forwards the supplier/quantity proposal, you can approve or reject it here.
            </div>
        @elseif($replenishmentRequest->isPendingAdmin())
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 16px; margin-top: 22px; padding-top: 20px; border-top: 1px solid var(--border);">
                <!-- APPROVE FORM -->
                <form action="{{ route('admin.replenishment-requests.approve', $replenishmentRequest) }}" method="POST" style="padding: 16px; border: 1px solid #bbf7d0; border-radius: 10px; background: var(--background);">
                    @csrf
                    <h3 style="margin: 0 0 8px; font-size: 15px; font-weight: 700; color: #15803d;">Approve Request</h3>
                    <p style="margin: 0 0 12px; font-size: 12.5px; color: var(--text-muted);">Approving authorizes Procurement Officer to schedule supplier deliveries. Stock quantities will not change until physical receipt.</p>
                    <label for="approve_notes" style="display: block; font-size: 12.5px; font-weight: 700; color: var(--text-dark); margin-bottom: 5px;">Decision Notes (Optional)</label>
                    <textarea id="approve_notes" name="decision_notes" rows="3" maxlength="1000" placeholder="Optional approval guidance for Procurement..."
                        style="width: 100%; padding: 9px 12px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark); font-family: inherit; box-sizing: border-box; margin-bottom: 12px;"></textarea>
                    <button type="submit" style="background: #16a34a; color: #ffffff; border: none; padding: 10px 18px; border-radius: 8px; font-weight: 700; cursor: pointer; width: 100%;">Approve Request</button>
                </form>

                <!-- REJECT FORM -->
                <form action="{{ route('admin.replenishment-requests.reject', $replenishmentRequest) }}" method="POST" style="padding: 16px; border: 1px solid #fecaca; border-radius: 10px; background: var(--background);">
                    @csrf
                    <h3 style="margin: 0 0 8px; font-size: 15px; font-weight: 700; color: #dc2626;">Reject Request</h3>
                    <p style="margin: 0 0 12px; font-size: 12.5px; color: var(--text-muted);">Provide a clear reason for rejection. This decision is recorded permanently and visible to the requesting Staff member.</p>
                    <label for="reject_notes" style="display: block; font-size: 12.5px; font-weight: 700; color: var(--text-dark); margin-bottom: 5px;">Rejection Reason *</label>
                    <textarea id="reject_notes" name="decision_notes" rows="3" required maxlength="1000" placeholder="Explain why this replenishment request is rejected..."
                        style="width: 100%; padding: 9px 12px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark); font-family: inherit; box-sizing: border-box; margin-bottom: 12px;"></textarea>
                    <button type="submit" style="background: #dc2626; color: #ffffff; border: none; padding: 10px 18px; border-radius: 8px; font-weight: 700; cursor: pointer; width: 100%;">Reject Request</button>
                </form>
            </div>
        @else
            <div style="padding: 16px; border-radius: 10px; border: 1px solid var(--border); background: var(--background);">
                <div style="font-size: 13px; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Recorded Admin Decision</div>
                <div style="font-size: 13px; color: var(--text-muted); margin-bottom: 8px;">
                    Decided by <strong>{{ $replenishmentRequest->reviewer?->name ?? 'Administrator' }}</strong>
                    on {{ $replenishmentRequest->reviewed_at?->format('M d, Y h:i A') ?? '—' }}
                </div>
                <div style="font-size: 14px; color: var(--text-dark);">
                    <strong>Decision Notes:</strong> {{ $replenishmentRequest->decision_notes ?: 'No additional notes recorded.' }}
                </div>
            </div>
        @endif
    </div>

    <div class="card" style="background: var(--card-bg); border: 1px solid var(--border); border-radius: 14px; padding: 24px;">
        <h2 style="margin: 0 0 12px; color: var(--text-dark);">
            Linked Supplier Deliveries ({{ $replenishmentRequest->deliveries->count() }})
            @if($replenishmentRequest->isApproved())
                <span style="font-size: 13px; font-weight: 600; color: var(--text-muted); margin-left: 8px;">
                    Received: {{ $replenishmentRequest->receivedDeliveryQuantity() }} / {{ $replenishmentRequest->approvedQuantity() }} · Remaining to Schedule: {{ $replenishmentRequest->remainingPlannedQuantity() }} ({{ $replenishmentRequest->fulfillmentStatusLabel() }})
                </span>
            @endif
        </h2>
        @forelse($replenishmentRequest->deliveries as $delivery)
            <div style="padding: 12px 0; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                <div>
                    <div style="font-weight: 700; color: var(--text-dark);">Delivery #{{ $delivery->id }} — {{ $delivery->supplier?->supplier_name ?? 'Supplier' }}</div>
                    <div style="font-size: 13px; color: var(--text-muted);">
                        Expected: {{ $delivery->expected_quantity }} units · ETA: {{ $delivery->expected_delivery_date?->format('M d, Y') }}
                        @if($delivery->isReceived())
                            · Received: {{ $delivery->actual_received_quantity }} units by {{ $delivery->receiver?->name ?? 'Staff' }}
                        @endif
                    </div>
                </div>
                <span style="padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; background: #eff6ff; color: #2563eb;">{{ $delivery->statusLabel() }}</span>
            </div>
        @empty
            <p style="margin: 0; font-size: 14px; color: var(--text-muted);">No supplier deliveries have been linked to this request yet.</p>
        @endforelse
    </div>
</div>
@endsection
