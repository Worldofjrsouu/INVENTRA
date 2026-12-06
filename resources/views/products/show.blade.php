@extends('layouts.app')

@section('content')
<div class="container" style="max-width: 800px; margin: 30px auto; padding: 20px;">

    <div style="margin-bottom: 20px;">
        <a href="{{ route('products.index') }}" style="color: #2563eb; text-decoration: none; font-weight: 600; font-size: 16px; display: inline-flex; align-items: center; gap: 6px;">
            <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i> Back to Inventory
        </a>
    </div>

    <div class="card" style="background: var(--card-bg); border-radius: 14px; padding: 28px; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04); border: 1px solid var(--border);">

        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 15px; margin-bottom: 24px; padding-bottom: 18px; border-bottom: 1px solid var(--border);">
            <div>
                <h1 style="font-size: 30px; font-weight: 700; color: var(--text-dark); margin: 0 0 6px 0;">{{ $product->product_name }}</h1>
                <span style="display: inline-block; background: #eff6ff; color: #2563eb; padding: 4px 10px; border-radius: 6px; font-size: 13px; font-weight: 600;">
                    {{ $product->category?->name ?? 'Uncategorized' }}
                </span>
            </div>

            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                <a href="{{ route('products.edit', $product->id) }}" style="display: inline-flex; align-items: center; gap: 6px; background: #2563eb; color: white; padding: 10px 18px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 13px;">
                    <i data-lucide="edit" style="width: 15px; height: 15px;"></i> Edit
                </a>

                <form action="{{ route('products.destroy', $product->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this product?');" style="display: inline;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" style="display: inline-flex; align-items: center; gap: 6px; background: #fee2e2; color: #dc2626; border: 1px solid #fecaca; padding: 10px 16px; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 13px;">
                        <i data-lucide="trash-2" style="width: 15px; height: 15px;"></i> Delete
                    </button>
                </form>
            </div>
        </div>

        <div style="width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch;">
            <table style="width: 100%; border-collapse: collapse; font-size: 16px;">
            <tr style="border-bottom: 1px solid var(--border);">
                <td style="padding: 14px 0; color: var(--text-muted); font-weight: 600; width: 40%;">Brand</td>
                <td style="padding: 14px 0; color: var(--text-dark); font-weight: 600; text-align: right;">{{ $product->brand ?? 'N/A' }}</td>
            </tr>
            <tr style="border-bottom: 1px solid var(--border);">
                <td style="padding: 14px 0; color: var(--text-muted); font-weight: 600;">Category</td>
                <td style="padding: 14px 0; color: var(--text-dark); font-weight: 600; text-align: right;">{{ $product->category?->name ?? 'Uncategorized' }}</td>
            </tr>
            <tr style="border-bottom: 1px solid var(--border);">
                <td style="padding: 14px 0; color: var(--text-muted); font-weight: 600;">Supplier</td>
                <td style="padding: 14px 0; color: var(--text-dark); font-weight: 600; text-align: right;">{{ $product->supplier->supplier_name ?? 'N/A' }}</td>
            </tr>
            <tr style="border-bottom: 1px solid var(--border);">
                <td style="padding: 14px 0; color: var(--text-muted); font-weight: 600;">Purchase Price</td>
                <td style="padding: 14px 0; color: var(--text-dark); font-weight: 600; text-align: right;">₱{{ number_format($product->purchase_price, 2) }}</td>
            </tr>
            <tr style="border-bottom: 1px solid var(--border);">
            </tr>
            <tr style="border-bottom: 1px solid var(--border);">
                <td style="padding: 14px 0; color: var(--text-muted); font-weight: 600;">Stock Quantity</td>
                <td style="padding: 14px 0; color: var(--text-dark); font-weight: 700; text-align: right;">
                    <span style="display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 13px; font-weight: 700; {{ $product->stock_quantity <= $product->low_stock_threshold ? 'background: #fef2f2; color: #b91c1c;' : 'background: #ecfdf5; color: #047857;' }}">
                        {{ $product->stock_quantity }} units
                    </span>
                </td>
            </tr>
            <tr style="border-bottom: 1px solid var(--border);">
                <td style="padding: 14px 0; color: var(--text-muted); font-weight: 600;">Low Stock Alert Threshold</td>
                <td style="padding: 14px 0; color: var(--text-dark); font-weight: 600; text-align: right;">{{ $product->low_stock_threshold }} units</td>
            </tr>
            <tr>
                <td style="padding: 14px 0; color: var(--text-muted); font-weight: 600;">Expiration Date</td>
                <td style="padding: 14px 0; color: var(--text-dark); font-weight: 600; text-align: right;">{{ $product->expiration_date ?? 'Not set' }}</td>
            </tr>
        </table>
        </div>

    </div>

</div>
@endsection
