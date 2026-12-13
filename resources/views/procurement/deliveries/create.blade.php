@extends('layouts.app')

@section('title', 'Record Supplier Delivery')

@section('content')
<div class="container" style="max-width: 780px; margin: 28px auto; padding: 0 20px 36px;">

    <div style="margin-bottom: 18px;">
        <a href="{{ route('procurement.deliveries.index') }}" style="color: #2563eb; text-decoration: none; font-weight: 600; font-size: 14px; display: inline-flex; align-items: center; gap: 6px;">
            <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i> Back to Supplier Deliveries
        </a>
    </div>

    <div class="card" style="background: var(--card-bg); padding: 28px;">
        <h1 style="margin: 0 0 6px; color: var(--text-dark);">Record Expected Supplier Delivery</h1>
        <p style="margin: 0 0 22px; font-size: 14px; color: var(--text-muted);">Log an incoming replenishment delivery for tracking. Stock quantities remain unchanged until Inventory Staff physically verifies receipt.</p>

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

        <form action="{{ route('procurement.deliveries.store') }}" method="POST">
            @csrf

            <div style="margin-bottom: 16px;">
                <label for="replenishment_request_id" style="display: block; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Admin-Approved Replenishment Request *</label>
                <select id="replenishment_request_id" name="replenishment_request_id" required onchange="syncRequestSelection(this)" style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">
                    <option value="">-- Select Approved Replenishment Request --</option>
                    @foreach($approvedRequests ?? [] as $req)
                        @php $rem = $req->remainingPlannedQuantity(); @endphp
                        <option value="{{ $req->id }}"
                            data-product-id="{{ $req->product_id }}"
                            data-supplier-id="{{ $req->proposed_supplier_id ?? $req->product?->supplier_id ?? '' }}"
                            data-delivery-date="{{ $req->proposed_delivery_date?->toDateString() ?? '' }}"
                            data-remaining="{{ $rem }}"
                            {{ (string) old('replenishment_request_id', $selectedRequest?->id) === (string) $req->id ? 'selected' : '' }}>
                            Request #{{ $req->id }} — {{ $req->product?->product_name ?? 'Product' }} ({{ $rem }} of {{ $req->approvedQuantity() }} approved remaining · {{ $req->priorityLabel() }})
                        </option>
                    @endforeach
                </select>
                <small style="color: var(--text-muted); font-size: 12px; display: block; margin-top: 5px;">
                    Every new supplier delivery must reference an Admin-approved replenishment request with remaining balance.
                </small>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 16px; margin-bottom: 16px;">
                <div>
                    <label for="supplier_id" style="display: block; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Supplier *</label>
                    <select id="supplier_id" name="supplier_id" required style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">
                        <option value="">-- Select Supplier --</option>
                        @foreach($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" {{ (string) old('supplier_id', $selectedRequest?->proposed_supplier_id ?? $selectedRequest?->product?->supplier_id) === (string) $supplier->id ? 'selected' : '' }}>{{ $supplier->supplier_name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="product_id" style="display: block; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Supplement Product *</label>
                    <select id="product_id" name="product_id" required style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">
                        <option value="">-- Select Product --</option>
                        @foreach($products as $product)
                            <option value="{{ $product->id }}" {{ (string) old('product_id', $selectedRequest?->product_id) === (string) $product->id ? 'selected' : '' }}>
                                {{ $product->product_name }} (Current: {{ $product->stock_quantity }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 16px;">
                <div>
                    <label for="expected_quantity" style="display: block; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Expected Quantity *</label>
                    <input type="number" id="expected_quantity" name="expected_quantity" min="1" value="{{ old('expected_quantity', $selectedRequest?->remainingPlannedQuantity()) }}" required
                        style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">
                </div>

                <div>
                    <label for="expected_delivery_date" style="display: block; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Expected Delivery Date *</label>
                    <input type="date" id="expected_delivery_date" name="expected_delivery_date" value="{{ old('expected_delivery_date', $selectedRequest?->proposed_delivery_date?->toDateString() ?? now()->addDays(3)->toDateString()) }}" required
                        style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">
                </div>

                <div>
                    <label for="supplier_reference" style="display: block; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Supplier Reference (Optional)</label>
                    <input type="text" id="supplier_reference" name="supplier_reference" maxlength="100" value="{{ old('supplier_reference') }}" placeholder="e.g. DR-2026-042"
                        style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">
                </div>
            </div>

            <div style="margin-bottom: 22px;">
                <label for="notes" style="display: block; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Coordination Notes (Optional)</label>
                <textarea id="notes" name="notes" rows="3" maxlength="1000" placeholder="Delivery window, courier notes, or handling instructions..."
                    style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark); font-family: inherit;">{{ old('notes') }}</textarea>
            </div>

            <div style="display: flex; gap: 10px;">
                <button type="submit" style="background: #2563eb; color: #ffffff; border: none; padding: 11px 22px; border-radius: 8px; font-weight: 700; cursor: pointer;">Save Delivery Record</button>
                <a href="{{ route('procurement.deliveries.index') }}" style="padding: 11px 18px; border: 1px solid var(--border); border-radius: 8px; color: var(--text-muted); text-decoration: none; font-weight: 600;">Cancel</a>
            </div>
        </form>
    </div>

</div>

<script>
    function syncRequestSelection(selectEl) {
        const opt = selectEl.options[selectEl.selectedIndex];
        if (!opt || !opt.value) return;
        const productId = opt.getAttribute('data-product-id');
        const supplierId = opt.getAttribute('data-supplier-id');
        const deliveryDate = opt.getAttribute('data-delivery-date');
        const remaining = opt.getAttribute('data-remaining');
        const productSelect = document.getElementById('product_id');
        const supplierSelect = document.getElementById('supplier_id');
        const qtyInput = document.getElementById('expected_quantity');
        const dateInput = document.getElementById('expected_delivery_date');
        if (productSelect && productId) productSelect.value = productId;
        if (supplierSelect && supplierId) supplierSelect.value = supplierId;
        if (dateInput && deliveryDate) dateInput.value = deliveryDate;
        if (qtyInput && remaining) {
            qtyInput.max = remaining;
            if (!qtyInput.value || Number(qtyInput.value) > Number(remaining)) {
                qtyInput.value = remaining;
            }
        }
    }
</script>
@endsection
