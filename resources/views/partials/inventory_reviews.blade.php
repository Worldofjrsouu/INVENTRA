@php
    $storeRoute = $role === 'admin' ? route('inventory.reviews.store') : route('staff.inventory.reviews.store');
    $backRoute  = $role === 'admin' ? route('inventory.index') : route('staff.inventory.index');
@endphp

<div class="container" style="max-width: 1200px; margin: 24px auto; padding: 0 20px 40px;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 20px;">
        <div>
            <h1 style="margin: 0 0 4px; color: var(--text-dark); font-size: 26px; font-weight: 800;">Weekly Physical Inventory Reviews</h1>
            <p style="margin: 0; font-size: 14px; color: var(--text-muted);">Verify physical shelf counts against recorded system quantities. Zero-variance counts are logged as Verified; variances automatically reconcile via Adjustment transactions.</p>
        </div>
        <a href="{{ $backRoute }}" style="display: inline-flex; align-items: center; gap: 6px; padding: 9px 15px; border-radius: 8px; border: 1px solid var(--border); background: var(--card-bg); color: var(--text-dark); text-decoration: none; font-weight: 600; font-size: 13.5px;">
            <i data-lucide="arrow-left" style="width: 15px; height: 15px;"></i> Back to Inventory
        </a>
    </div>

    @if(session('success'))
        <div style="background: rgba(22, 163, 74, 0.14); color: #15803d; border: 1px solid rgba(22, 163, 74, 0.3); padding: 12px 16px; border-radius: 10px; margin-bottom: 16px; font-size: 13.5px; font-weight: 600;">
            ✓ {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div style="background: rgba(220, 38, 38, 0.12); color: #dc2626; border: 1px solid rgba(220, 38, 38, 0.3); padding: 12px 16px; border-radius: 10px; margin-bottom: 16px; font-size: 13.5px;">
            <ul style="margin: 0; padding-left: 18px;">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card" style="background: var(--card-bg); border: 1px solid var(--border); border-radius: 14px; padding: 22px; margin-bottom: 22px;">
        <h2 style="margin: 0 0 14px; font-size: 17px; font-weight: 700; color: var(--text-dark);">Record Physical Count</h2>

        <form method="POST" action="{{ $storeRoute }}">
            @csrf
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; margin-bottom: 14px;">
                <div>
                    <label for="review_product_id" style="display: block; font-size: 13.5px; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Supplement Product *</label>
                    <select id="review_product_id" name="product_id" required style="width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">
                        <option value="">-- Select Active Product --</option>
                        @foreach($products as $product)
                            <option value="{{ $product->id }}" data-stock="{{ $product->stock_quantity }}" {{ (string) old('product_id') === (string) $product->id ? 'selected' : '' }}>
                                {{ $product->product_name }} — System Stock: {{ $product->stock_quantity }} units
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="review_physical_quantity" style="display: block; font-size: 13.5px; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Physically Counted Quantity *</label>
                    <input type="number" id="review_physical_quantity" name="physical_quantity" min="0" value="{{ old('physical_quantity') }}" required style="width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark); box-sizing: border-box;">
                </div>

                <div>
                    <label for="review_date" style="display: block; font-size: 13.5px; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Review Date</label>
                    <input type="date" id="review_date" name="review_date" value="{{ old('review_date', now()->toDateString()) }}" style="width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark); box-sizing: border-box;">
                </div>
            </div>

            <div style="margin-bottom: 16px;">
                <label for="review_notes" style="display: block; font-size: 13.5px; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Notes (Optional)</label>
                <input type="text" id="review_notes" name="notes" maxlength="500" value="{{ old('notes') }}" placeholder="e.g., Weekly shelf count completed; all sealed tubs accounted for" style="width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark); box-sizing: border-box;">
            </div>

            <button type="submit" style="display: inline-flex; align-items: center; gap: 7px; background: #2563eb; color: #ffffff; border: none; padding: 10px 20px; border-radius: 8px; font-weight: 700; font-size: 14px; cursor: pointer;">
                <i data-lucide="clipboard-check" style="width: 16px; height: 16px;"></i> Submit Physical Review
            </button>
        </form>
    </div>

    <div class="card" style="background: var(--card-bg); border: 1px solid var(--border); border-radius: 14px; padding: 22px;">
        <h2 style="margin: 0 0 14px; font-size: 17px; font-weight: 700; color: var(--text-dark);">Physical Review History</h2>

        <div style="width: 100%; overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; min-width: 720px; font-size: 13.5px;">
                <thead>
                    <tr style="border-bottom: 1px solid var(--border); text-align: left;">
                        <th style="padding: 10px 12px;">Review Date</th>
                        <th style="padding: 10px 12px;">Product</th>
                        <th style="padding: 10px 12px;">System Qty</th>
                        <th style="padding: 10px 12px;">Physical Qty</th>
                        <th style="padding: 10px 12px;">Variance</th>
                        <th style="padding: 10px 12px;">Status</th>
                        <th style="padding: 10px 12px;">Adjustment Ref</th>
                        <th style="padding: 10px 12px;">Reviewed By</th>
                        <th style="padding: 10px 12px;">Notes</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($reviews as $rev)
                        <tr style="border-bottom: 1px solid var(--border);">
                            <td style="padding: 11px 12px; white-space: nowrap;">{{ $rev->review_date?->format('M d, Y') ?? '—' }}</td>
                            <td style="padding: 11px 12px; font-weight: 700;">{{ $rev->product?->product_name ?? 'Deleted Product' }}</td>
                            <td style="padding: 11px 12px;">{{ number_format($rev->system_quantity) }}</td>
                            <td style="padding: 11px 12px;"><strong>{{ number_format($rev->physical_quantity) }}</strong></td>
                            <td style="padding: 11px 12px; font-weight: 700; color: {{ $rev->variance === 0 ? '#16a34a' : '#d97706' }};">
                                {{ $rev->variance > 0 ? '+' : '' }}{{ number_format($rev->variance) }}
                            </td>
                            <td style="padding: 11px 12px;">
                                @if($rev->status === \App\Models\InventoryReview::STATUS_VERIFIED)
                                    <span style="display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; background: rgba(22, 163, 74, 0.14); color: #16a34a;">Verified</span>
                                @else
                                    <span style="display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; background: rgba(217, 119, 6, 0.16); color: #d97706;">Adjusted</span>
                                @endif
                            </td>
                            <td style="padding: 11px 12px;">{{ $rev->inventory_transaction_id ? 'Tx #' . $rev->inventory_transaction_id : '—' }}</td>
                            <td style="padding: 11px 12px;">{{ $rev->reviewer?->name ?? 'System' }}</td>
                            <td style="padding: 11px 12px; color: var(--text-muted);">{{ $rev->notes ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" style="padding: 28px; text-align: center; color: var(--text-muted);">No weekly physical inventory reviews recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if(method_exists($reviews, 'hasPages') && $reviews->hasPages())
            <div style="margin-top: 16px;">
                {{ $reviews->links('vendor.pagination.custom') }}
            </div>
        @endif
    </div>
</div>
