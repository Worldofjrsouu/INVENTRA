@extends('layouts.app')

@section('title', 'Submit Replenishment Request')

@section('content')
<div class="container" style="max-width: 760px; margin: 28px auto; padding: 0 20px 36px;">

    <div style="margin-bottom: 18px;">
        <a href="{{ route('staff.replenishment-requests.index') }}" style="color: #2563eb; text-decoration: none; font-weight: 600; font-size: 14px; display: inline-flex; align-items: center; gap: 6px;">
            <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i> Back to My Replenishment Requests
        </a>
    </div>

    <div class="card" style="background: var(--card-bg); border: 1px solid var(--border); border-radius: 14px; padding: 28px;">
        <h1 style="margin: 0 0 6px; color: var(--text-dark);">Submit Replenishment Request</h1>
        <p style="margin: 0 0 22px; font-size: 14px; color: var(--text-muted);">Request internal supplement replenishment for Admin review. Submitting a request does not change current stock levels.</p>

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

        <form action="{{ route('staff.replenishment-requests.store') }}" method="POST">
            @csrf

            <div style="margin-bottom: 16px;">
                <label for="product_id" style="display: block; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Supplement Product *</label>
                <select id="product_id" name="product_id" required style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">
                    <option value="">-- Select Active Product --</option>
                    @foreach($products as $product)
                        <option value="{{ $product->id }}" {{ (string) old('product_id', $selectedProductId) === (string) $product->id ? 'selected' : '' }}>
                            {{ $product->product_name }} {{ $product->brand ? "({$product->brand})" : '' }} — Current Stock: {{ $product->stock_quantity }} / Threshold: {{ $product->low_stock_threshold }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 16px;">
                <div>
                    <label for="quantity" style="display: block; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Requested Quantity *</label>
                    <input type="number" id="quantity" name="quantity" min="1" value="{{ old('quantity') }}" required placeholder="Units needed"
                        style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark); box-sizing: border-box;">
                </div>

                <div>
                    <label for="priority" style="display: block; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Priority *</label>
                    <select id="priority" name="priority" required style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">
                        <option value="low" {{ old('priority') === 'low' ? 'selected' : '' }}>Low</option>
                        <option value="normal" {{ old('priority', 'normal') === 'normal' ? 'selected' : '' }}>Normal</option>
                        <option value="high" {{ old('priority') === 'high' ? 'selected' : '' }}>High</option>
                        <option value="urgent" {{ old('priority') === 'urgent' ? 'selected' : '' }}>Urgent</option>
                    </select>
                </div>
            </div>

            <div style="margin-bottom: 22px;">
                <label for="reason" style="display: block; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Reason for Replenishment *</label>
                <textarea id="reason" name="reason" rows="4" required maxlength="1000" placeholder="Explain physical stock check findings, low-stock count, or upcoming shelf-life expiration..."
                    style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark); font-family: inherit; box-sizing: border-box;">{{ old('reason') }}</textarea>
            </div>

            <div style="display: flex; gap: 10px;">
                <button type="submit" style="background: #2563eb; color: #ffffff; border: none; padding: 11px 22px; border-radius: 8px; font-weight: 700; cursor: pointer;">Submit Request</button>
                <a href="{{ route('staff.replenishment-requests.index') }}" style="padding: 11px 18px; border: 1px solid var(--border); border-radius: 8px; color: var(--text-muted); text-decoration: none; font-weight: 600;">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
