<!-- STAFF STOCK IN MODAL -->
<div id="staffStockInModal" style="display:none; position:fixed; z-index:2000; left:0; top:0; width:100%; height:100%; background:rgba(15,23,42,0.6); backdrop-filter:blur(4px); align-items:center; justify-content:center; padding:16px; box-sizing:border-box;">
    <div style="background:var(--white, #ffffff); border-radius:16px; padding:26px; width:100%; max-width:520px; max-height:92vh; overflow-y:auto; box-shadow:0 20px 40px rgba(0,0,0,0.2); border:1px solid var(--border, #e2e8f0); box-sizing:border-box;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:18px; border-bottom:1px solid var(--border, #e2e8f0); padding-bottom:12px;">
            <h3 style="font-size:20px; font-weight:700; color:var(--text-dark, #0f172a); margin:0;">📥 Stock In (Receive Supplements)</h3>
            <button type="button" onclick="closeStaffStockInModal()" style="background:none; border:none; font-size:22px; cursor:pointer; color:var(--text-muted, #64748b);">&times;</button>
        </div>

        <form action="{{ route('staff.inventory.stock-in') }}" method="POST">
            @csrf
            <div style="margin-bottom:15px;">
                <label style="display:block; font-size:14px; font-weight:700; margin-bottom:6px; color:var(--text-dark, #0f172a);">Product *</label>
                <select name="product_id" required style="width:100%; padding:10px 12px; border:1px solid var(--border, #cbd5e1); border-radius:8px; font-size:15px; background:var(--input-bg, #ffffff); color:var(--text-dark, #0f172a); box-sizing:border-box;">
                    <option value="">-- Select Product --</option>
                    @foreach($products ?? [] as $p)
                        <option value="{{ $p->id }}">{{ $p->product_name }} {{ $p->brand ? "({$p->brand})" : '' }} — Current: {{ $p->stock_quantity }} units</option>
                    @endforeach
                </select>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px; margin-bottom:15px;">
                <div>
                    <label style="display:block; font-size:14px; font-weight:700; margin-bottom:6px; color:var(--text-dark, #0f172a);">Quantity Received *</label>
                    <input type="number" name="quantity" min="1" required placeholder="Units to add" style="width:100%; padding:10px 12px; border:1px solid var(--border, #cbd5e1); border-radius:8px; font-size:15px; background:var(--input-bg, #ffffff); color:var(--text-dark, #0f172a); box-sizing:border-box;">
                </div>
                <div>
                    <label style="display:block; font-size:14px; font-weight:700; margin-bottom:6px; color:var(--text-dark, #0f172a);">Supplier (Optional)</label>
                    <select name="supplier_id" style="width:100%; padding:10px 12px; border:1px solid var(--border, #cbd5e1); border-radius:8px; font-size:15px; background:var(--input-bg, #ffffff); color:var(--text-dark, #0f172a); box-sizing:border-box;">
                        <option value="">-- Keep Product Supplier --</option>
                        @foreach($suppliers ?? [] as $s)
                            <option value="{{ $s->id }}">{{ $s->supplier_name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div style="margin-bottom:15px;">
                <label style="display:block; font-size:14px; font-weight:700; margin-bottom:6px; color:var(--text-dark, #0f172a);">Batch Expiration Date (Optional)</label>
                <input type="date" name="expiration_date" style="width:100%; padding:10px 12px; border:1px solid var(--border, #cbd5e1); border-radius:8px; font-size:15px; background:var(--input-bg, #ffffff); color:var(--text-dark, #0f172a); box-sizing:border-box;">
            </div>

            <div style="margin-bottom:20px;">
                <label style="display:block; font-size:14px; font-weight:700; margin-bottom:6px; color:var(--text-dark, #0f172a);">Remarks / Delivery Reference *</label>
                <input type="text" name="remarks" required maxlength="255" placeholder="e.g. Received delivery batch #104" style="width:100%; padding:10px 12px; border:1px solid var(--border, #cbd5e1); border-radius:8px; font-size:15px; background:var(--input-bg, #ffffff); color:var(--text-dark, #0f172a); box-sizing:border-box;">
            </div>

            <div style="display:flex; justify-content:flex-end; gap:10px;">
                <button type="button" onclick="closeStaffStockInModal()" style="padding:10px 16px; border-radius:8px; border:1px solid var(--border, #cbd5e1); background:transparent; color:var(--text-dark, #0f172a); font-weight:600; cursor:pointer;">Cancel</button>
                <button type="submit" style="background:#16a34a; color:white; border:none; padding:10px 20px; border-radius:8px; font-weight:700; cursor:pointer;">Confirm Stock In</button>
            </div>
        </form>
    </div>
</div>

<!-- STAFF STOCK OUT MODAL -->
<div id="staffStockOutModal" style="display:none; position:fixed; z-index:2000; left:0; top:0; width:100%; height:100%; background:rgba(15,23,42,0.6); backdrop-filter:blur(4px); align-items:center; justify-content:center; padding:16px; box-sizing:border-box;">
    <div style="background:var(--white, #ffffff); border-radius:16px; padding:26px; width:100%; max-width:520px; max-height:92vh; overflow-y:auto; box-shadow:0 20px 40px rgba(0,0,0,0.2); border:1px solid var(--border, #e2e8f0); box-sizing:border-box;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:18px; border-bottom:1px solid var(--border, #e2e8f0); padding-bottom:12px;">
            <h3 style="font-size:20px; font-weight:700; color:var(--text-dark, #0f172a); margin:0;">📤 Stock Out (Issue / Deduct)</h3>
            <button type="button" onclick="closeStaffStockOutModal()" style="background:none; border:none; font-size:22px; cursor:pointer; color:var(--text-muted, #64748b);">&times;</button>
        </div>

        <form action="{{ route('staff.inventory.stock-out') }}" method="POST">
            @csrf
            <div style="margin-bottom:15px;">
                <label style="display:block; font-size:14px; font-weight:700; margin-bottom:6px; color:var(--text-dark, #0f172a);">Product *</label>
                <select name="product_id" required style="width:100%; padding:10px 12px; border:1px solid var(--border, #cbd5e1); border-radius:8px; font-size:15px; background:var(--input-bg, #ffffff); color:var(--text-dark, #0f172a); box-sizing:border-box;">
                    <option value="">-- Select Product --</option>
                    @foreach($products ?? [] as $p)
                        <option value="{{ $p->id }}">{{ $p->product_name }} {{ $p->brand ? "({$p->brand})" : '' }} — In Stock: {{ $p->stock_quantity }} units</option>
                    @endforeach
                </select>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px; margin-bottom:15px;">
                <div>
                    <label style="display:block; font-size:14px; font-weight:700; margin-bottom:6px; color:var(--text-dark, #0f172a);">Quantity to Deduct *</label>
                    <input type="number" name="quantity" min="1" required placeholder="Units to deduct" style="width:100%; padding:10px 12px; border:1px solid var(--border, #cbd5e1); border-radius:8px; font-size:15px; background:var(--input-bg, #ffffff); color:var(--text-dark, #0f172a); box-sizing:border-box;">
                </div>
                <div>
                    <label style="display:block; font-size:14px; font-weight:700; margin-bottom:6px; color:var(--text-dark, #0f172a);">Reason *</label>
                    <select name="reason" required style="width:100%; padding:10px 12px; border:1px solid var(--border, #cbd5e1); border-radius:8px; font-size:15px; background:var(--input-bg, #ffffff); color:var(--text-dark, #0f172a); box-sizing:border-box;">
                        <option value="">-- Select Reason --</option>
                        <option value="Dispensed / Gym Use">Dispensed / Gym Use</option>
                        <option value="Damaged / Spoiled">Damaged / Spoiled</option>
                        <option value="Expired Stock">Expired Stock</option>
                        <option value="Missing / Lost">Missing / Lost</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
            </div>

            <div style="margin-bottom:20px;">
                <label style="display:block; font-size:14px; font-weight:700; margin-bottom:6px; color:var(--text-dark, #0f172a);">Remarks / Details *</label>
                <input type="text" name="remarks" required maxlength="200" placeholder="e.g. Dispensed for gym use / damaged tub disposal" style="width:100%; padding:10px 12px; border:1px solid var(--border, #cbd5e1); border-radius:8px; font-size:15px; background:var(--input-bg, #ffffff); color:var(--text-dark, #0f172a); box-sizing:border-box;">
            </div>

            <div style="display:flex; justify-content:flex-end; gap:10px;">
                <button type="button" onclick="closeStaffStockOutModal()" style="padding:10px 16px; border-radius:8px; border:1px solid var(--border, #cbd5e1); background:transparent; color:var(--text-dark, #0f172a); font-weight:600; cursor:pointer;">Cancel</button>
                <button type="submit" style="background:#dc2626; color:white; border:none; padding:10px 20px; border-radius:8px; font-weight:700; cursor:pointer;">Confirm Stock Out</button>
            </div>
        </form>
    </div>
</div>

<!-- STAFF STOCK ADJUSTMENT MODAL -->
<div id="staffAdjustModal" style="display:none; position:fixed; z-index:2000; left:0; top:0; width:100%; height:100%; background:rgba(15,23,42,0.6); backdrop-filter:blur(4px); align-items:center; justify-content:center; padding:16px; box-sizing:border-box;">
    <div style="background:var(--white, #ffffff); border-radius:16px; padding:26px; width:100%; max-width:520px; max-height:92vh; overflow-y:auto; box-shadow:0 20px 40px rgba(0,0,0,0.2); border:1px solid var(--border, #e2e8f0); box-sizing:border-box;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:18px; border-bottom:1px solid var(--border, #e2e8f0); padding-bottom:12px;">
            <h3 style="font-size:20px; font-weight:700; color:var(--text-dark, #0f172a); margin:0;">⇄ Stock Adjustment (Physical Count)</h3>
            <button type="button" onclick="closeStaffAdjustModal()" style="background:none; border:none; font-size:22px; cursor:pointer; color:var(--text-muted, #64748b);">&times;</button>
        </div>

        <form action="{{ route('staff.inventory.adjust') }}" method="POST">
            @csrf
            <div style="margin-bottom:15px;">
                <label style="display:block; font-size:14px; font-weight:700; margin-bottom:6px; color:var(--text-dark, #0f172a);">Product *</label>
                <select name="product_id" required onchange="updateStaffCurrentStockHint(this)" style="width:100%; padding:10px 12px; border:1px solid var(--border, #cbd5e1); border-radius:8px; font-size:15px; background:var(--input-bg, #ffffff); color:var(--text-dark, #0f172a); box-sizing:border-box;">
                    <option value="">-- Select Product --</option>
                    @foreach($products ?? [] as $p)
                        <option value="{{ $p->id }}" data-stock="{{ $p->stock_quantity }}">{{ $p->product_name }} {{ $p->brand ? "({$p->brand})" : '' }} — Current: {{ $p->stock_quantity }} units</option>
                    @endforeach
                </select>
                <small id="staffCurrentStockHint" style="display:block; margin-top:5px; font-size:12px; color:var(--text-muted, #64748b);">Select a product to view current system stock.</small>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px; margin-bottom:15px;">
                <div>
                    <label style="display:block; font-size:14px; font-weight:700; margin-bottom:6px; color:var(--text-dark, #0f172a);">New Physical Count *</label>
                    <input type="number" name="new_quantity" min="0" required placeholder="Actual counted units" style="width:100%; padding:10px 12px; border:1px solid var(--border, #cbd5e1); border-radius:8px; font-size:15px; background:var(--input-bg, #ffffff); color:var(--text-dark, #0f172a); box-sizing:border-box;">
                </div>
                <div>
                    <label style="display:block; font-size:14px; font-weight:700; margin-bottom:6px; color:var(--text-dark, #0f172a);">Adjustment Reason *</label>
                    <select name="reason" required style="width:100%; padding:10px 12px; border:1px solid var(--border, #cbd5e1); border-radius:8px; font-size:15px; background:var(--input-bg, #ffffff); color:var(--text-dark, #0f172a); box-sizing:border-box;">
                        <option value="">-- Select Reason --</option>
                        <option value="Physical Count Discrepancy">Physical Count Discrepancy</option>
                        <option value="Damaged / Expired Reconciliation">Damaged / Expired Reconciliation</option>
                        <option value="Missing Stock Reconciliation">Missing Stock Reconciliation</option>
                        <option value="System Entry Correction">System Entry Correction</option>
                    </select>
                </div>
            </div>

            <div style="margin-bottom:20px;">
                <label style="display:block; font-size:14px; font-weight:700; margin-bottom:6px; color:var(--text-dark, #0f172a);">Remarks / Audit Note *</label>
                <input type="text" name="remarks" required maxlength="160" placeholder="e.g. Shelf count verified 18 units vs 20 in system" style="width:100%; padding:10px 12px; border:1px solid var(--border, #cbd5e1); border-radius:8px; font-size:15px; background:var(--input-bg, #ffffff); color:var(--text-dark, #0f172a); box-sizing:border-box;">
            </div>

            <div style="display:flex; justify-content:flex-end; gap:10px;">
                <button type="button" onclick="closeStaffAdjustModal()" style="padding:10px 16px; border-radius:8px; border:1px solid var(--border, #cbd5e1); background:transparent; color:var(--text-dark, #0f172a); font-weight:600; cursor:pointer;">Cancel</button>
                <button type="submit" style="background:#2563eb; color:white; border:none; padding:10px 20px; border-radius:8px; font-weight:700; cursor:pointer;">Confirm Adjustment</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openStaffStockInModal() {
        const m = document.getElementById('staffStockInModal');
        if (m) m.style.display = 'flex';
    }
    function closeStaffStockInModal() {
        const m = document.getElementById('staffStockInModal');
        if (m) m.style.display = 'none';
    }
    function openStaffStockOutModal() {
        const m = document.getElementById('staffStockOutModal');
        if (m) m.style.display = 'flex';
    }
    function closeStaffStockOutModal() {
        const m = document.getElementById('staffStockOutModal');
        if (m) m.style.display = 'none';
    }
    function openStaffAdjustModal() {
        const m = document.getElementById('staffAdjustModal');
        if (m) m.style.display = 'flex';
    }
    function closeStaffAdjustModal() {
        const m = document.getElementById('staffAdjustModal');
        if (m) m.style.display = 'none';
    }
    function updateStaffCurrentStockHint(selectEl) {
        const hint = document.getElementById('staffCurrentStockHint');
        if (!hint) return;
        const opt = selectEl.options[selectEl.selectedIndex];
        const stock = opt ? opt.getAttribute('data-stock') : null;
        hint.textContent = stock !== null
            ? 'Current system stock: ' + stock + ' unit(s).'
            : 'Select a product to view current system stock.';
    }
    window.addEventListener('click', function(e) {
        if (e.target === document.getElementById('staffStockInModal')) closeStaffStockInModal();
        if (e.target === document.getElementById('staffStockOutModal')) closeStaffStockOutModal();
        if (e.target === document.getElementById('staffAdjustModal')) closeStaffAdjustModal();
    });
</script>
