@extends('layouts.app')

@section('content')
<div class="container" style="max-width: 800px; margin: 30px auto; padding: 20px;">

    <div style="margin-bottom: 20px;">
        <a href="{{ route('staff.products.index') }}" style="color: #2563eb; text-decoration: none; font-weight: 600; font-size: 16px; display: inline-flex; align-items: center; gap: 6px;">
            <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i> Back to Products
        </a>
    </div>

    <div class="card" style="background: var(--card-bg); border-radius: 14px; padding: 28px; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04); border: 1px solid var(--border);">

        <div style="margin-bottom: 24px; padding-bottom: 18px; border-bottom: 1px solid var(--border);">
            <h1 style="font-size: 30px; font-weight: 700; color: var(--text-dark); margin: 0 0 6px 0;">{{ $product->product_name }}</h1>
            <span style="display: inline-block; background: #eff6ff; color: #2563eb; padding: 4px 10px; border-radius: 6px; font-size: 13px; font-weight: 600;">
                {{ $product->category?->name ?? 'Uncategorized' }}
            </span>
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
                <td style="padding: 14px 0; color: var(--text-muted); font-weight: 600;">Selling Price</td>
                <td style="padding: 14px 0; color: #16a34a; font-weight: 700; font-size: 16px; text-align: right;">₱{{ number_format($product->selling_price, 2) }}</td>
            </tr>
            <tr style="border-bottom: 1px solid var(--border);">
                <td style="padding: 14px 0; color: var(--text-muted); font-weight: 600;">Stock Quantity</td>
                <td style="padding: 14px 0; text-align: right;">
                    <span style="display: inline-block; padding: 4px 12px; border-radius: 6px; font-weight: 700; font-size: 13px; background: {{ $product->stock_quantity <= $product->low_stock_threshold ? '#fee2e2' : '#dcfce7' }}; color: {{ $product->stock_quantity <= $product->low_stock_threshold ? '#dc2626' : '#15803d' }};">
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
