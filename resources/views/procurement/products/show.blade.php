@extends('layouts.app')

@section('title', 'Product Details')

@section('content')
<div class="container" style="max-width: 820px; margin: 28px auto; padding: 0 20px;">

    <div style="margin-bottom: 18px;">
        <a href="{{ route('procurement.products.index') }}" style="color: #2563eb; text-decoration: none; font-weight: 600; font-size: 14px; display: inline-flex; align-items: center; gap: 6px;">
            <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i> Back to Product Catalog
        </a>
    </div>

    <div class="card" style="background: var(--card-bg); padding: 28px;">
        <div style="margin-bottom: 22px; padding-bottom: 16px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px;">
            <div>
                <h1 style="margin: 0 0 6px; color: var(--text-dark);">{{ $product->product_name }}</h1>
                <span style="display: inline-block; background: rgba(37,99,235,0.12); color: #2563eb; padding: 4px 10px; border-radius: 6px; font-size: 12.5px; font-weight: 700;">
                    {{ $product->category?->name ?? 'Uncategorized' }}
                </span>
            </div>
            @if($product->stock_quantity <= 0)
                <span style="padding: 6px 12px; border-radius: 20px; font-size: 13px; font-weight: 700; background: #fee2e2; color: #dc2626;">Out of Stock</span>
            @elseif($product->stock_quantity <= $product->low_stock_threshold)
                <span style="padding: 6px 12px; border-radius: 20px; font-size: 13px; font-weight: 700; background: #fef3c7; color: #b45309;">Low Stock</span>
            @else
                <span style="padding: 6px 12px; border-radius: 20px; font-size: 13px; font-weight: 700; background: #dcfce7; color: #15803d;">In Stock</span>
            @endif
        </div>

        <table style="width: 100%; border-collapse: collapse;">
            <tr style="border-bottom: 1px solid var(--border);">
                <td style="padding: 13px 0; color: var(--text-muted); font-weight: 600; width: 42%;">Brand</td>
                <td style="padding: 13px 0; color: var(--text-dark); font-weight: 600; text-align: right;">{{ $product->brand ?: 'N/A' }}</td>
            </tr>
            <tr style="border-bottom: 1px solid var(--border);">
                <td style="padding: 13px 0; color: var(--text-muted); font-weight: 600;">Current Stock Quantity</td>
                <td style="padding: 13px 0; color: var(--text-dark); font-weight: 700; text-align: right;">{{ number_format($product->stock_quantity) }} units</td>
            </tr>
            <tr style="border-bottom: 1px solid var(--border);">
                <td style="padding: 13px 0; color: var(--text-muted); font-weight: 600;">Low Stock Threshold</td>
                <td style="padding: 13px 0; color: var(--text-dark); font-weight: 600; text-align: right;">{{ $product->low_stock_threshold ?? '—' }} units</td>
            </tr>
            <tr style="border-bottom: 1px solid var(--border);">
                <td style="padding: 13px 0; color: var(--text-muted); font-weight: 600;">Purchase Price (Acquisition Cost)</td>
                <td style="padding: 13px 0; color: var(--text-dark); font-weight: 600; text-align: right;">₱{{ number_format($product->purchase_price ?? 0, 2) }}</td>
            </tr>
            <tr style="border-bottom: 1px solid var(--border);">
                <td style="padding: 13px 0; color: var(--text-muted); font-weight: 600;">Expiration Date</td>
                <td style="padding: 13px 0; color: var(--text-dark); font-weight: 600; text-align: right;">{{ $product->expiration_date ? \Carbon\Carbon::parse($product->expiration_date)->format('M d, Y') : 'Not set' }}</td>
            </tr>
            <tr>
                <td style="padding: 13px 0; color: var(--text-muted); font-weight: 600;">Assigned Supplier</td>
                <td style="padding: 13px 0; text-align: right;">
                    @if($product->supplier)
                        <a href="{{ route('procurement.suppliers.show', $product->supplier) }}" style="color: #2563eb; font-weight: 700; text-decoration: none;">
                            {{ $product->supplier->supplier_name }}
                        </a>
                        <div style="font-size: 12px; color: var(--text-muted); margin-top: 2px;">
                            {{ $product->supplier->contact_person ?: 'No contact person' }}
                            @if($product->supplier->phone_number) · {{ $product->supplier->phone_number }} @endif
                            @if($product->supplier->email) · {{ $product->supplier->email }} @endif
                        </div>
                    @else
                        <span style="color: var(--text-muted);">Unassigned</span>
                    @endif
                </td>
            </tr>
        </table>
    </div>

</div>
@endsection
