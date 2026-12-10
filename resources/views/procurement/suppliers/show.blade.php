@extends('layouts.app')

@section('title', 'Supplier Details')

@section('content')
<div class="container" style="max-width: 960px; margin: 28px auto; padding: 0 20px;">

    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 18px;">
        <a href="{{ route('procurement.suppliers.index') }}" style="color: #2563eb; text-decoration: none; font-weight: 600; font-size: 14px; display: inline-flex; align-items: center; gap: 6px;">
            <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i> Back to Suppliers
        </a>
        <a href="{{ route('procurement.suppliers.edit', $supplier) }}" style="display: inline-flex; align-items: center; gap: 6px; background: #2563eb; color: #ffffff; padding: 9px 16px; border-radius: 8px; text-decoration: none; font-weight: 700; font-size: 13.5px;">
            <i data-lucide="edit-3" style="width: 15px; height: 15px;"></i> Edit Supplier
        </a>
    </div>

    <div class="card" style="background: var(--card-bg); padding: 26px; margin-bottom: 22px;">
        <h1 style="margin: 0 0 6px; color: var(--text-dark);">{{ $supplier->supplier_name }}</h1>
        <p style="margin: 0 0 20px; font-size: 13px; color: var(--text-muted);">Supplier ID: #{{ $supplier->id }}</p>

        <table style="width: 100%; border-collapse: collapse;">
            <tr style="border-bottom: 1px solid var(--border);">
                <td style="padding: 12px 0; color: var(--text-muted); font-weight: 600; width: 36%;">Contact Person</td>
                <td style="padding: 12px 0; color: var(--text-dark); font-weight: 600; text-align: right;">{{ $supplier->contact_person ?: 'N/A' }}</td>
            </tr>
            <tr style="border-bottom: 1px solid var(--border);">
                <td style="padding: 12px 0; color: var(--text-muted); font-weight: 600;">Phone Number</td>
                <td style="padding: 12px 0; color: var(--text-dark); font-weight: 600; text-align: right;">{{ $supplier->phone_number ?: 'N/A' }}</td>
            </tr>
            <tr style="border-bottom: 1px solid var(--border);">
                <td style="padding: 12px 0; color: var(--text-muted); font-weight: 600;">Email Address</td>
                <td style="padding: 12px 0; text-align: right;">
                    @if($supplier->email)
                        <a href="mailto:{{ $supplier->email }}" style="color: #2563eb; font-weight: 600; text-decoration: none;">{{ $supplier->email }}</a>
                    @else
                        <span style="color: var(--text-muted);">N/A</span>
                    @endif
                </td>
            </tr>
            <tr>
                <td style="padding: 12px 0; color: var(--text-muted); font-weight: 600;">Address</td>
                <td style="padding: 12px 0; color: var(--text-dark); font-weight: 600; text-align: right;">{{ $supplier->address ?: 'N/A' }}</td>
            </tr>
        </table>
    </div>

    <div class="card" style="background: var(--card-bg); padding: 24px;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 14px;">
            <div>
                <h2 style="margin: 0; color: var(--text-dark);">Supplied Products &amp; Replenishment Status</h2>
                <p style="margin: 3px 0 0; font-size: 13px; color: var(--text-muted);">{{ $products->count() }} linked product(s) · {{ $lowStockCount }} need replenishment</p>
            </div>
        </div>

        <div style="width: 100%; overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; min-width: 560px;">
                <thead>
                    <tr style="border-bottom: 1px solid var(--border); text-align: left;">
                        <th style="padding: 11px 12px;">Product</th>
                        <th style="padding: 11px 12px;">Category</th>
                        <th style="padding: 11px 12px;">Stock / Threshold</th>
                        <th style="padding: 11px 12px;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $product)
                        <tr style="border-bottom: 1px solid var(--border);">
                            <td style="padding: 12px; font-weight: 700;">
                                <a href="{{ route('procurement.products.show', $product) }}" style="color: var(--text-dark); text-decoration: none;">
                                    {{ $product->product_name }}
                                </a>
                            </td>
                            <td style="padding: 12px; color: var(--text-muted);">{{ $product->category?->name ?? 'Uncategorized' }}</td>
                            <td style="padding: 12px;">
                                <strong>{{ $product->stock_quantity }}</strong>
                                <span style="color: var(--text-muted);"> / {{ $product->low_stock_threshold ?? '—' }}</span>
                            </td>
                            <td style="padding: 12px;">
                                @if($product->stock_quantity <= 0)
                                    <span style="padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: 700; background: #fee2e2; color: #dc2626;">Out of Stock</span>
                                @elseif($product->stock_quantity <= $product->low_stock_threshold)
                                    <span style="padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: 700; background: #fef3c7; color: #b45309;">Low Stock</span>
                                @else
                                    <span style="padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: 700; background: #dcfce7; color: #15803d;">In Stock</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" style="padding: 24px; text-align: center; color: var(--text-muted);">No products currently linked to this supplier.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
