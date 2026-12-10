@extends('layouts.app')

@section('title', 'Update Supplier Delivery')

@section('content')
<div class="container" style="max-width: 780px; margin: 28px auto; padding: 0 20px 36px;">

    <div style="margin-bottom: 18px;">
        <a href="{{ route('procurement.deliveries.index') }}" style="color: #2563eb; text-decoration: none; font-weight: 600; font-size: 14px; display: inline-flex; align-items: center; gap: 6px;">
            <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i> Back to Supplier Deliveries
        </a>
    </div>

    <div class="card" style="background: var(--card-bg); padding: 28px;">
        <h1 style="margin: 0 0 6px; color: var(--text-dark);">Delivery #{{ $delivery->id }} — {{ $delivery->statusLabel() }}</h1>
        <p style="margin: 0 0 12px; font-size: 13px; color: var(--text-muted);">
            @if($delivery->replenishment_request_id)
                Linked to <strong>Approved Replenishment Request #{{ $delivery->replenishment_request_id }}</strong>
                (<a href="{{ route('procurement.replenishment-requests.show', $delivery->replenishment_request_id) }}" style="color: #2563eb; text-decoration: none; font-weight: 600;">View Request</a>)
            @else
                <span style="display: inline-block; padding: 2px 8px; border-radius: 6px; background: var(--background); border: 1px solid var(--border); font-size: 12px;">Historical / Unlinked Delivery</span>
            @endif
        </p>
        <p style="margin: 0 0 20px; font-size: 14px; color: var(--text-muted);">
            @if($delivery->isReceived())
                Physically verified and received by {{ $delivery->receiver?->name ?? 'Inventory Staff' }} on {{ $delivery->received_at?->format('M d, Y h:i A') }}
                ({{ $delivery->actual_received_quantity }} received vs {{ $delivery->expected_quantity }} expected). You may update follow-up or discrepancy notes below.
            @else
                Update delivery tracking progress. Marking a delivery as Received requires physical stock-in verification by Inventory Staff.
            @endif
        </p>

        @if($errors->any())
            <div style="background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; padding: 14px 18px; border-radius: 10px; margin-bottom: 20px; font-size: 14px;">
                <strong>Please check the following errors:</strong>
                <ul style="margin: 6px 0 0 20px;">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('procurement.deliveries.update', $delivery) }}" method="POST">
            @csrf
            @method('PUT')

            @if(!$delivery->isReceived())
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 16px; margin-bottom: 16px;">
                    <div>
                        <label for="supplier_id" style="display: block; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Supplier *</label>
                        <select id="supplier_id" name="supplier_id" required style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">
                            @foreach($suppliers as $supplier)
                                <option value="{{ $supplier->id }}" {{ old('supplier_id', $delivery->supplier_id) == $supplier->id ? 'selected' : '' }}>{{ $supplier->supplier_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="product_id" style="display: block; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Supplement Product *</label>
                        <select id="product_id" name="product_id" required style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">
                            @foreach($products as $product)
                                <option value="{{ $product->id }}" {{ old('product_id', $delivery->product_id) == $product->id ? 'selected' : '' }}>{{ $product->product_name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; margin-bottom: 16px;">
                    <div>
                        <label for="expected_quantity" style="display: block; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Expected Quantity *</label>
                        <input type="number" id="expected_quantity" name="expected_quantity" min="1" value="{{ old('expected_quantity', $delivery->expected_quantity) }}" required
                            style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">
                    </div>

                    <div>
                        <label for="expected_delivery_date" style="display: block; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Expected Date *</label>
                        <input type="date" id="expected_delivery_date" name="expected_delivery_date" value="{{ old('expected_delivery_date', $delivery->expected_delivery_date?->toDateString()) }}" required
                            style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">
                    </div>

                    <div>
                        <label for="status" style="display: block; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Tracking Status *</label>
                        <select id="status" name="status" required style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">
                            <option value="pending" {{ old('status', $delivery->status) === 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="in_transit" {{ old('status', $delivery->status) === 'in_transit' ? 'selected' : '' }}>In Transit</option>
                            <option value="delayed" {{ old('status', $delivery->status) === 'delayed' ? 'selected' : '' }}>Delayed</option>
                        </select>
                    </div>
                </div>

                <div style="margin-bottom: 16px;">
                    <label for="supplier_reference" style="display: block; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Supplier Reference (Optional)</label>
                    <input type="text" id="supplier_reference" name="supplier_reference" maxlength="100" value="{{ old('supplier_reference', $delivery->supplier_reference) }}"
                        style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">
                </div>
            @endif

            <div style="margin-bottom: 16px;">
                <label for="notes" style="display: block; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Coordination Notes</label>
                <textarea id="notes" name="notes" rows="3" maxlength="1000"
                    style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark); font-family: inherit;">{{ old('notes', $delivery->notes) }}</textarea>
            </div>

            <div style="margin-bottom: 22px;">
                <label for="discrepancy_notes" style="display: block; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Discrepancy Communication Notes</label>
                <textarea id="discrepancy_notes" name="discrepancy_notes" rows="3" maxlength="1000" placeholder="Record supplier follow-up or discrepancy communication..."
                    style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark); font-family: inherit;">{{ old('discrepancy_notes', $delivery->discrepancy_notes) }}</textarea>
            </div>

            <div style="display: flex; gap: 10px;">
                <button type="submit" style="background: #2563eb; color: #ffffff; border: none; padding: 11px 22px; border-radius: 8px; font-weight: 700; cursor: pointer;">Save Update</button>
                <a href="{{ route('procurement.deliveries.index') }}" style="padding: 11px 18px; border: 1px solid var(--border); border-radius: 8px; color: var(--text-muted); text-decoration: none; font-weight: 600;">Cancel</a>
            </div>
        </form>
    </div>

</div>
@endsection
