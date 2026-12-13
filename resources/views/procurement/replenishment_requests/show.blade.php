@extends('layouts.app')

@section('title', 'Replenishment Request #' . $replenishmentRequest->id)

@section('content')
<div class="container" style="max-width: 880px; margin: 28px auto; padding: 0 20px 36px;">

    <div style="margin-bottom: 18px;">
        <a href="{{ route('procurement.replenishment-requests.index') }}" style="color: #2563eb; text-decoration: none; font-weight: 600; font-size: 14px; display: inline-flex; align-items: center; gap: 6px;">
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
            <strong>Unable to submit proposal:</strong>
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
                    Submitted by <strong>{{ $replenishmentRequest->requester?->name ?? 'Inventory Staff' }}</strong>
                    on {{ $replenishmentRequest->created_at?->format('M d, Y h:i A') ?? '—' }}
                </p>
            </div>
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <span style="padding: 6px 14px; border-radius: 999px; font-size: 13px; font-weight: 700; background: #eff6ff; color: #2563eb;">
                    {{ $replenishmentRequest->statusLabel() }}
                </span>
                @if($replenishmentRequest->isApproved() && $replenishmentRequest->remainingPlannedQuantity() > 0)
                    <a href="{{ route('procurement.deliveries.create', ['replenishment_request_id' => $replenishmentRequest->id]) }}" style="background: #2563eb; color: #ffffff; padding: 9px 16px; border-radius: 8px; text-decoration: none; font-weight: 700; font-size: 13.5px;">
                        Create Linked Delivery
                    </a>
                @endif
            </div>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; margin-bottom: 18px;">
            <div>
                <div style="font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Product</div>
                <div style="font-size: 15px; font-weight: 700; color: var(--text-dark); margin-top: 3px;">{{ $replenishmentRequest->product?->product_name ?? 'Archived Product' }}</div>
                <div style="font-size: 12px; color: var(--text-muted);">Current Stock: {{ $replenishmentRequest->product?->stock_quantity ?? '—' }} / Threshold: {{ $replenishmentRequest->product?->low_stock_threshold ?? '—' }}</div>
            </div>
            <div>
                <div style="font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Staff Requested Qty</div>
                <div style="font-size: 15px; font-weight: 700; color: var(--text-dark); margin-top: 3px;">{{ $replenishmentRequest->quantity }} units</div>
            </div>
            <div>
                <div style="font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Priority</div>
                <div style="font-size: 15px; font-weight: 700; color: var(--text-dark); margin-top: 3px;">{{ $replenishmentRequest->priorityLabel() }}</div>
            </div>
            <div>
                <div style="font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Default Supplier</div>
                <div style="font-size: 15px; font-weight: 700; color: var(--text-dark); margin-top: 3px;">{{ $replenishmentRequest->product?->supplier?->supplier_name ?? 'Unassigned' }}</div>
            </div>
        </div>

        <div style="margin-bottom: 16px;">
            <div style="font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-bottom: 4px;">Staff Request Reason</div>
            <div style="padding: 12px 14px; border-radius: 8px; background: var(--background); border: 1px solid var(--border); color: var(--text-dark); font-size: 14px;">
                {{ $replenishmentRequest->reason }}
            </div>
        </div>

        @if($replenishmentRequest->isPendingProcurement())
            <form action="{{ route('procurement.replenishment-requests.prepare', $replenishmentRequest) }}" method="POST" style="margin-top: 22px; padding-top: 20px; border-top: 1px solid var(--border);">
                @csrf
                <h2 style="margin: 0 0 6px; font-size: 17px; color: var(--text-dark);">Prepare Replenishment Proposal for Admin Approval</h2>
                <p style="margin: 0 0 16px; font-size: 13px; color: var(--text-muted);">
                    Confirm the supplier, proposed replenishment quantity, and expected delivery date. Forwarding sends this proposal to Admin for final approval—no active delivery is created until Admin approves.
                </p>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 14px; margin-bottom: 14px;">
                    <div>
                        <label for="proposed_supplier_id" style="display: block; font-size: 13px; font-weight: 700; color: var(--text-dark); margin-bottom: 5px;">Supplier *</label>
                        <select id="proposed_supplier_id" name="proposed_supplier_id" required style="width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">
                            <option value="">-- Select Registered Supplier --</option>
                            @foreach($suppliers as $supplier)
                                <option value="{{ $supplier->id }}" {{ (string) old('proposed_supplier_id', $replenishmentRequest->product?->supplier_id) === (string) $supplier->id ? 'selected' : '' }}>
                                    {{ $supplier->supplier_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="proposed_quantity" style="display: block; font-size: 13px; font-weight: 700; color: var(--text-dark); margin-bottom: 5px;">Proposed Quantity *</label>
                        <input type="number" id="proposed_quantity" name="proposed_quantity" min="1" value="{{ old('proposed_quantity', $replenishmentRequest->quantity) }}" required
                            style="width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark); box-sizing: border-box;">
                    </div>
                    <div>
                        <label for="proposed_delivery_date" style="display: block; font-size: 13px; font-weight: 700; color: var(--text-dark); margin-bottom: 5px;">Expected Delivery Date *</label>
                        <input type="date" id="proposed_delivery_date" name="proposed_delivery_date" value="{{ old('proposed_delivery_date', now()->addDays(3)->toDateString()) }}" required
                            style="width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark); box-sizing: border-box;">
                    </div>
                </div>

                <div style="margin-bottom: 16px;">
                    <label for="procurement_notes" style="display: block; font-size: 13px; font-weight: 700; color: var(--text-dark); margin-bottom: 5px;">Procurement Remarks (Optional)</label>
                    <textarea id="procurement_notes" name="procurement_notes" rows="3" maxlength="1000" placeholder="Supplier stock availability, lead time, or delivery coordination notes..."
                        style="width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark); font-family: inherit; box-sizing: border-box;">{{ old('procurement_notes') }}</textarea>
                </div>

                <button type="submit" style="background: #2563eb; color: #ffffff; border: none; padding: 10px 20px; border-radius: 8px; font-weight: 700; cursor: pointer;">
                    Forward Proposal to Admin for Approval
                </button>
            </form>
        @else
            <div style="padding: 16px; border-radius: 10px; border: 1px solid var(--border); background: var(--background); margin-bottom: 14px;">
                <div style="font-size: 13px; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Procurement Proposal</div>
                <div style="font-size: 13px; color: var(--text-muted); margin-bottom: 6px;">
                    Prepared by <strong>{{ $replenishmentRequest->preparer?->name ?? 'Procurement Officer' }}</strong>
                    @if($replenishmentRequest->prepared_at) on {{ $replenishmentRequest->prepared_at->format('M d, Y h:i A') }} @endif
                </div>
                <div style="font-size: 14px; color: var(--text-dark);">
                    <strong>Supplier:</strong> {{ $replenishmentRequest->proposedSupplier?->supplier_name ?? $replenishmentRequest->product?->supplier?->supplier_name ?? '—' }} ·
                    <strong>Proposed Qty:</strong> {{ $replenishmentRequest->approvedQuantity() }} units ·
                    <strong>Expected Date:</strong> {{ $replenishmentRequest->proposed_delivery_date?->format('M d, Y') ?? '—' }}
                </div>
                @if($replenishmentRequest->procurement_notes)
                    <div style="font-size: 13.5px; color: var(--text-dark); margin-top: 6px;">
                        <strong>Remarks:</strong> {{ $replenishmentRequest->procurement_notes }}
                    </div>
                @endif
            </div>

            @if($replenishmentRequest->isApproved() || $replenishmentRequest->isRejected())
                <div style="padding: 16px; border-radius: 10px; border: 1px solid var(--border); background: var(--background);">
                    <div style="font-size: 13px; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Admin Final Decision</div>
                    <div style="font-size: 13px; color: var(--text-muted); margin-bottom: 6px;">
                        Decided by <strong>{{ $replenishmentRequest->reviewer?->name ?? 'Administrator' }}</strong>
                        on {{ $replenishmentRequest->reviewed_at?->format('M d, Y h:i A') ?? '—' }}
                    </div>
                    <div style="font-size: 14px; color: var(--text-dark);">
                        <strong>Decision Notes:</strong> {{ $replenishmentRequest->decision_notes ?: 'No additional notes recorded.' }}
                    </div>
                </div>
            @endif
        @endif
    </div>

    @if($replenishmentRequest->isApproved())
        <div class="card" style="background: var(--card-bg); border: 1px solid var(--border); border-radius: 14px; padding: 24px;">
            <h2 style="margin: 0 0 12px; color: var(--text-dark);">
                Linked Supplier Deliveries ({{ $replenishmentRequest->deliveries->count() }})
                <span style="font-size: 13px; font-weight: 600; color: var(--text-muted); margin-left: 8px;">
                    {{ $replenishmentRequest->receivedDeliveryQuantity() }} received / {{ $replenishmentRequest->approvedQuantity() }} ({{ $replenishmentRequest->remainingPlannedQuantity() }} schedulable)
                </span>
            </h2>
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
    @endif
</div>
@endsection
