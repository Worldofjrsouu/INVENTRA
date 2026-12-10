@extends('layouts.app')

@section('content')
<div class="container" style="max-width: 760px; margin: 30px auto; padding: 0 24px 40px;">

    <div style="margin-bottom: 20px;">
        <a href="{{ route('products.index') }}" style="color: #2563eb; text-decoration: none; font-weight: 600; font-size: 14px; display: inline-flex; align-items: center; gap: 6px;">
            <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i> Back to Inventory
        </a>
    </div>

    <div class="card" style="background: var(--card-bg); border-radius: 14px; padding: 30px; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04); border: 1px solid var(--border);">

        <h1 style="font-size: 30px; font-weight: 800; color: var(--text-dark); margin: 0 0 6px 0;">Edit Supplement Product</h1>
        <p style="color: var(--text-muted); font-size: 14px; margin: 0 0 24px 0;">Update product details, pricing, and stock thresholds.</p>

        @if($errors->any())
            <div style="background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; padding: 14px 18px; border-radius: 10px; margin-bottom: 22px; font-size: 14px;">
                <strong>Please check the following errors:</strong>
                <ul style="margin: 6px 0 0 20px;">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('products.update', $product->id) }}" method="POST">
            @csrf
            @method('PUT')

            <div style="margin-bottom: 18px;">
                <label style="display: block; font-size: 15px; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Product Name *</label>
                <input type="text" name="product_name" value="{{ old('product_name', $product->product_name) }}" required style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 16px; box-sizing: border-box; background: var(--input-bg); color: var(--text-dark);">
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 18px;">
                <div>
                    <label style="display: block; font-size: 15px; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Brand</label>
                    <input type="text" name="brand" value="{{ old('brand', $product->brand) }}" style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 16px; box-sizing: border-box; background: var(--input-bg); color: var(--text-dark);">
                </div>

                <div>
                    <label style="display: block; font-size: 15px; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Category *</label>
                    <select name="category_id" required style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 16px; box-sizing: border-box; background: var(--input-bg); color: var(--text-dark);">
                        <option value="">-- Select Category --</option>
                        @foreach($categories ?? [] as $cat)
                            <option value="{{ $cat->id }}" {{ old('category_id', $product->category_id) == $cat->id ? 'selected' : '' }}>
                                {{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div style="margin-bottom: 18px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px; flex-wrap: wrap; gap: 8px;">
                    <label style="font-size: 15px; font-weight: 700; color: var(--text-dark); margin: 0;">Supplier</label>
                    <a href="{{ route('suppliers.create') }}" style="font-size: 13px; color: #2563eb; text-decoration: none; font-weight: 600; display: inline-flex; align-items: center; gap: 4px;">
                        <i data-lucide="plus" style="width: 14px; height: 14px;"></i> Register New Supplier
                    </a>
                </div>
                <select name="supplier_id" id="supplier_id_select" style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 16px; box-sizing: border-box; background: var(--input-bg); color: var(--text-dark);">
                    <option value="">-- Select Registered Supplier (Optional) --</option>
                    @foreach($suppliers ?? [] as $sup)
                        <option value="{{ $sup->id }}" {{ old('supplier_id', $product->supplier_id) == $sup->id ? 'selected' : '' }}>
                            {{ $sup->supplier_name }}
                        </option>
                    @endforeach
                </select>
                <small style="color: var(--text-muted); font-size: 12px; margin-top: 4px; display: block;">Select a verified supplier from your supplier directory.</small>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 18px;">
                <div>
                    <label style="display: block; font-size: 15px; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Purchase Price (₱) *</label>
                    <input type="number" name="purchase_price" step="0.01" min="0" value="{{ old('purchase_price', $product->purchase_price) }}" required style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 16px; box-sizing: border-box; background: var(--input-bg); color: var(--text-dark);">
                </div>

                <div>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 18px;">
                <div>
                    <label style="display: block; font-size: 15px; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Current Stock Quantity (Read-Only)</label>
                    <input type="number" value="{{ $product->stock_quantity }}" readonly aria-readonly="true" style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 16px; box-sizing: border-box; background: var(--background); color: var(--text-muted); cursor: not-allowed;">
                    <small style="color: var(--text-muted); font-size: 12px; margin-top: 4px; display: block;">
                        To change stock with an audit reason, use <a href="{{ route('inventory.index') }}" style="color: #2563eb; font-weight: 600; text-decoration: none;">Inventory Stock Operations / Adjustments</a>.
                    </small>
                </div>

                <div>
                    <label style="display: block; font-size: 15px; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Low Stock Alert Threshold *</label>
                    <input type="number" name="low_stock_threshold" min="0" value="{{ old('low_stock_threshold', $product->low_stock_threshold) }}" required style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 16px; box-sizing: border-box; background: var(--input-bg); color: var(--text-dark);">
                </div>
            </div>

            <div style="margin-bottom: 24px;">
                <label style="display: block; font-size: 15px; font-weight: 700; color: var(--text-dark); margin-bottom: 6px;">Expiration Date</label>
                <input type="date" name="expiration_date" value="{{ old('expiration_date', $product->expiration_date) }}" style="width: 100%; padding: 11px 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 16px; box-sizing: border-box; background: var(--input-bg); color: var(--text-dark);">
            </div>

            <button type="submit" style="display: inline-flex; align-items: center; gap: 8px; background: #2563eb; color: white; border: none; padding: 12px 24px; border-radius: 8px; cursor: pointer; font-weight: 700; font-size: 16px;">
                <i data-lucide="check" style="width: 16px; height: 16px;"></i> Update Product
            </button>
        </form>

    </div>

</div>
@endsection
