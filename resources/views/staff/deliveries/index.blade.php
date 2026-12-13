@extends('layouts.app')

@section('title', 'Incoming Deliveries')

@section('content')
<div class="container" style="width: 100%; max-width: 100%; margin: 0; padding: 28px; box-sizing: border-box;">

    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; margin-bottom: 22px;">
        <div>
            <h1 style="margin: 0 0 4px; color: var(--text-dark);">Supplier Delivery Verification</h1>
            <p style="margin: 0; font-size: 14px; color: var(--text-muted);">Physically verify incoming supplier deliveries, record actual quantities received, and confirm stock-in.</p>
        </div>
        <a href="{{ route('staff.inventory.index') }}" style="display: inline-flex; align-items: center; gap: 7px; background: var(--card-bg); color: var(--text-dark); border: 1px solid var(--border); padding: 10px 16px; border-radius: 9px; text-decoration: none; font-weight: 600; font-size: 13.5px;">
            <i data-lucide="boxes" style="width: 16px; height: 16px;"></i> Inventory Operations
        </a>
    </div>

    @if(session('success'))
        <div style="background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; padding: 13px 16px; border-radius: 10px; margin-bottom: 18px; font-size: 14px; font-weight: 600;">
            ✓ {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div style="background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; padding: 13px 16px; border-radius: 10px; margin-bottom: 18px; font-size: 14px;">
            <strong>Verification Error:</strong>
            <ul style="margin: 6px 0 0 20px;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(!$tableReady)
        <div style="background: #fef3c7; color: #92400e; border: 1px solid #fde68a; padding: 14px 18px; border-radius: 10px; margin-bottom: 18px; font-size: 14px;">
            <strong>Pending Migration:</strong> The <code>supplier_deliveries</code> table has not been migrated yet.
        </div>
    @endif

    <!-- TABS -->
    <div style="display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 18px;">
        <a href="{{ route('staff.deliveries.index', ['status' => 'incoming']) }}"
            style="padding: 9px 16px; border-radius: 8px; text-decoration: none; font-weight: 700; font-size: 13.5px; {{ $statusFilter === 'incoming' ? 'background:#2563eb;color:#ffffff;' : 'background:var(--card-bg);color:var(--text-dark);border:1px solid var(--border);' }}">
            Awaiting Verification ({{ $incomingCount }})
        </a>
        <a href="{{ route('staff.deliveries.index', ['status' => 'partially_received']) }}"
            style="padding: 9px 16px; border-radius: 8px; text-decoration: none; font-weight: 700; font-size: 13.5px; {{ $statusFilter === 'partially_received' ? 'background:#c2410c;color:#ffffff;' : 'background:var(--card-bg);color:var(--text-dark);border:1px solid var(--border);' }}">
            Partially Received ({{ $partiallyReceivedCount ?? 0 }})
        </a>
        <a href="{{ route('staff.deliveries.index', ['status' => 'received']) }}"
            style="padding: 9px 16px; border-radius: 8px; text-decoration: none; font-weight: 700; font-size: 13.5px; {{ $statusFilter === 'received' ? 'background:#2563eb;color:#ffffff;' : 'background:var(--card-bg);color:var(--text-dark);border:1px solid var(--border);' }}">
            Verified &amp; Received ({{ $receivedCount }})
        </a>
        <a href="{{ route('staff.deliveries.index', ['status' => 'overdue']) }}"
            style="padding: 9px 16px; border-radius: 8px; text-decoration: none; font-weight: 700; font-size: 13.5px; {{ $statusFilter === 'overdue' ? 'background:#dc2626;color:#ffffff;' : 'background:var(--card-bg);color:var(--text-dark);border:1px solid var(--border);' }}">
            Overdue ({{ $overdueCount ?? 0 }})
        </a>
    </div>

    <div class="card" style="background: var(--card-bg); padding: 22px;">
        <div style="width: 100%; overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; min-width: 820px;">
                <thead>
                    <tr style="border-bottom: 1px solid var(--border); text-align: left;">
                        <th style="padding: 12px;">ID / Ref</th>
                        <th style="padding: 12px;">Product &amp; Supplier</th>
                        <th style="padding: 12px;">Expected Qty</th>
                        <th style="padding: 12px;">Actual Received</th>
                        <th style="padding: 12px;">Expected Date</th>
                        <th style="padding: 12px;">Status</th>
                        <th style="padding: 12px; text-align: right;">Verification</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($deliveries as $delivery)
                        <tr style="border-bottom: 1px solid var(--border);">
                            <td style="padding: 13px 12px; font-weight: 700;">
                                #{{ $delivery->id }}
                                @if($delivery->supplier_reference)
                                    <div style="font-size: 12px; color: var(--text-muted);">{{ $delivery->supplier_reference }}</div>
                                @endif
                            </td>
                            <td style="padding: 13px 12px;">
                                <div style="font-weight: 700; color: var(--text-dark);">{{ $delivery->product?->product_name ?? 'Product' }}</div>
                                <div style="font-size: 12px; color: var(--text-muted);">{{ $delivery->supplier?->supplier_name ?? 'Supplier' }}</div>
                            </td>
                            <td style="padding: 13px 12px; font-weight: 700;">{{ number_format($delivery->expected_quantity) }}</td>
                            <td style="padding: 13px 12px;">
                                @if($delivery->isReceived())
                                    <strong>{{ number_format($delivery->actual_received_quantity) }}</strong>
                                    @if($delivery->inventory_transaction_id)
                                        <div style="font-size: 12px; color: var(--text-muted);">Tx #{{ $delivery->inventory_transaction_id }}</div>
                                    @endif
                                @else
                                    <span style="color: var(--text-muted);">Pending count</span>
                                @endif
                            </td>
                            <td style="padding: 13px 12px; white-space: nowrap;">
                                {{ $delivery->expected_delivery_date?->format('M d, Y') ?? '—' }}
                                @if($delivery->isOverdue())
                                    <div style="font-size: 11.5px; font-weight: 700; color: #dc2626;">Overdue by {{ $delivery->daysOverdue() }} day(s)</div>
                                @endif
                            </td>
                            <td style="padding: 13px 12px;">
                                @php
                                    $badgeStyle = match($delivery->status) {
                                        'received'           => 'background:#dcfce7;color:#15803d;',
                                        'partially_received' => 'background:#ffedd5;color:#c2410c;',
                                        'delayed'            => 'background:#fee2e2;color:#dc2626;',
                                        'in_transit'         => 'background:#dbeafe;color:#1d4ed8;',
                                        default              => 'background:#fef3c7;color:#b45309;',
                                    };
                                @endphp
                                <span style="display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 700; {{ $badgeStyle }}">
                                    {{ $delivery->statusLabel() }}
                                </span>
                            </td>
                            <td style="padding: 13px 12px; text-align: right;">
                                @if(!$delivery->isReceived())
                                    <button type="button"
                                        onclick='openVerifyDeliveryModal(@json($delivery->id), @json($delivery->product?->product_name ?? "Product"), @json($delivery->expected_quantity))'
                                        style="background: #16a34a; color: #ffffff; border: none; padding: 8px 14px; border-radius: 8px; font-weight: 700; font-size: 13px; cursor: pointer;">
                                        Verify &amp; Stock In
                                    </button>
                                @else
                                    <span style="font-size: 12px; color: var(--text-muted);">
                                        Verified {{ $delivery->received_at?->format('M d, Y') }}
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="padding: 32px; text-align: center; color: var(--text-muted);">No supplier deliveries in this queue.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($tableReady && method_exists($deliveries, 'hasPages') && $deliveries->hasPages())
            <div style="margin-top: 18px;">
                {{ $deliveries->links('vendor.pagination.custom') }}
            </div>
        @endif
    </div>

</div>

<!-- VERIFY DELIVERY MODAL -->
<div id="verifyDeliveryModal" style="display:none; position:fixed; inset:0; z-index:2000; background:rgba(15,23,42,0.6); backdrop-filter:blur(4px); align-items:center; justify-content:center; padding:16px;">
    <div style="background:var(--card-bg); border:1px solid var(--border); border-radius:14px; width:100%; max-width:500px; padding:24px;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; padding-bottom:12px; border-bottom:1px solid var(--border);">
            <h3 id="verifyModalTitle" style="margin:0; color:var(--text-dark);">Verify Delivery Receipt</h3>
            <button type="button" onclick="closeVerifyDeliveryModal()" style="background:none; border:none; font-size:22px; cursor:pointer; color:var(--text-muted);">&times;</button>
        </div>

        <form id="verifyDeliveryForm" method="POST">
            @csrf
            <div style="margin-bottom:14px;">
                <label for="actual_received_quantity" style="display:block; font-weight:700; color:var(--text-dark); margin-bottom:6px;">Actual Verified Quantity *</label>
                <input type="number" id="actual_received_quantity" name="actual_received_quantity" min="1" required
                    style="width:100%; padding:10px 12px; border:1px solid var(--border); border-radius:8px; background:var(--input-bg); color:var(--text-dark);">
                <small id="verifyExpectedHint" style="display:block; margin-top:4px; color:var(--text-muted);"></small>
            </div>

            <div style="margin-bottom:14px;">
                <label for="verify_expiration_date" style="display:block; font-weight:700; color:var(--text-dark); margin-bottom:6px;">Batch Expiration Date (Optional)</label>
                <input type="date" id="verify_expiration_date" name="expiration_date"
                    style="width:100%; padding:10px 12px; border:1px solid var(--border); border-radius:8px; background:var(--input-bg); color:var(--text-dark);">
            </div>

            <div style="margin-bottom:14px;">
                <label for="discrepancy_notes" style="display:block; font-weight:700; color:var(--text-dark); margin-bottom:6px;">Discrepancy Notes (Required if actual ≠ expected)</label>
                <textarea id="discrepancy_notes" name="discrepancy_notes" rows="2" maxlength="1000" placeholder="Explain shortage, overage, or damaged items if any..."
                    style="width:100%; padding:10px 12px; border:1px solid var(--border); border-radius:8px; background:var(--input-bg); color:var(--text-dark); font-family:inherit;"></textarea>
            </div>

            <div style="margin-bottom:18px;">
                <label for="verify_remarks" style="display:block; font-weight:700; color:var(--text-dark); margin-bottom:6px;">Receiving Remarks (Optional)</label>
                <input type="text" id="verify_remarks" name="remarks" maxlength="255" placeholder="e.g. Verified seals and batch lot"
                    style="width:100%; padding:10px 12px; border:1px solid var(--border); border-radius:8px; background:var(--input-bg); color:var(--text-dark);">
            </div>

            <div style="display:flex; justify-content:flex-end; gap:10px;">
                <button type="button" onclick="closeVerifyDeliveryModal()" style="padding:10px 16px; border-radius:8px; border:1px solid var(--border); background:transparent; color:var(--text-dark); font-weight:600; cursor:pointer;">Cancel</button>
                <button type="submit" style="background:#16a34a; color:#ffffff; border:none; padding:10px 18px; border-radius:8px; font-weight:700; cursor:pointer;">Confirm Stock-In</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openVerifyDeliveryModal(id, productName, expectedQty) {
        document.getElementById('verifyDeliveryForm').action = "{{ url('/staff/deliveries') }}/" + id + "/confirm";
        document.getElementById('verifyModalTitle').textContent = 'Verify Delivery #' + id + ' — ' + productName;
        const qtyInput = document.getElementById('actual_received_quantity');
        qtyInput.value = expectedQty;
        qtyInput.max = expectedQty;
        document.getElementById('verifyExpectedHint').textContent = 'Planned quantity: ' + expectedQty + ' unit(s). Accepted quantity must be between 1 and ' + expectedQty + '.';
        document.getElementById('verifyDeliveryModal').style.display = 'flex';
    }
    function closeVerifyDeliveryModal() {
        document.getElementById('verifyDeliveryModal').style.display = 'none';
    }
</script>
@endsection
