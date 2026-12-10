@extends('layouts.app')

@section('title', 'Product Catalog')

@section('content')
<div class="container" style="width: 100%; max-width: 100%; margin: 0; padding: 28px; box-sizing: border-box;">

    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; margin-bottom: 22px;">
        <div>
            <h1 style="margin: 0 0 4px; color: var(--text-dark);">Product Catalog (Read-Only)</h1>
            <p style="margin: 0; font-size: 14px; color: var(--text-muted);">View supplement stock levels, low-stock thresholds, expiration dates, and assigned suppliers.</p>
        </div>
        <a href="{{ route('procurement.dashboard') }}" style="display: inline-flex; align-items: center; gap: 7px; background: var(--card-bg); color: var(--text-dark); border: 1px solid var(--border); padding: 10px 16px; border-radius: 9px; text-decoration: none; font-weight: 600; font-size: 13.5px;">
            <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i> Dashboard
        </a>
    </div>

    <div class="card" style="background: var(--card-bg); padding: 22px;">
        <form method="GET" action="{{ route('procurement.products.index') }}" style="display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 20px; align-items: center;">
            <input type="text" name="search" value="{{ $search }}" placeholder="Search product, brand, category, or supplier..."
                style="flex: 1; min-width: 220px; padding: 10px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">

            <select name="category" style="padding: 10px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">
                <option value="all" {{ $selectedCategory === 'all' ? 'selected' : '' }}>All Categories</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat }}" {{ $selectedCategory === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                @endforeach
            </select>

            <select name="stock_status" style="padding: 10px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--input-bg); color: var(--text-dark);">
                <option value="all" {{ $stockFilter === 'all' ? 'selected' : '' }}>All Stock Statuses</option>
                <option value="low" {{ $stockFilter === 'low' ? 'selected' : '' }}>Low Stock</option>
                <option value="out" {{ $stockFilter === 'out' ? 'selected' : '' }}>Out of Stock</option>
                <option value="in_stock" {{ $stockFilter === 'in_stock' ? 'selected' : '' }}>In Stock</option>
            </select>

            <button type="submit" style="background: #2563eb; color: #ffffff; border: none; padding: 10px 18px; border-radius: 8px; font-weight: 700; cursor: pointer;">Filter</button>

            @if($search !== '' || $selectedCategory !== 'all' || $stockFilter !== 'all')
                <a href="{{ route('procurement.products.index') }}" style="padding: 10px 14px; border: 1px solid var(--border); border-radius: 8px; color: var(--text-muted); text-decoration: none; font-weight: 600;">Clear</a>
            @endif
        </form>

        <div style="width: 100%; overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; min-width: 820px;">
                <thead>
                    <tr style="border-bottom: 1px solid var(--border); text-align: left;">
                        <th style="padding: 12px 14px;">Product</th>
                        <th style="padding: 12px 14px;">Category</th>
                        <th style="padding: 12px 14px;">Supplier</th>
                        <th style="padding: 12px 14px;">Stock</th>
                        <th style="padding: 12px 14px;">Threshold</th>
                        <th style="padding: 12px 14px;">Expiration</th>
                        <th style="padding: 12px 14px;">Status</th>
                        <th style="padding: 12px 14px; text-align: right;">Details</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $product)
                        <tr style="border-bottom: 1px solid var(--border);">
                            <td style="padding: 13px 14px;">
                                <div style="font-weight: 700; color: var(--text-dark);">{{ $product->product_name }}</div>
                                <div style="font-size: 12px; color: var(--text-muted);">{{ $product->brand ?: 'No brand' }}</div>
                            </td>
                            <td style="padding: 13px 14px; color: var(--text-muted);">{{ $product->category?->name ?? 'Uncategorized' }}</td>
                            <td style="padding: 13px 14px;">
                                @if($product->supplier)
                                    <a href="{{ route('procurement.suppliers.show', $product->supplier) }}" style="color: #2563eb; font-weight: 600; text-decoration: none;">
                                        {{ $product->supplier->supplier_name }}
                                    </a>
                                @else
                                    <span style="color: var(--text-muted);">Unassigned</span>
                                @endif
                            </td>
                            <td style="padding: 13px 14px; font-weight: 700;">{{ number_format($product->stock_quantity) }}</td>
                            <td style="padding: 13px 14px; color: var(--text-muted);">{{ $product->low_stock_threshold ?? '—' }}</td>
                            <td style="padding: 13px 14px; white-space: nowrap; color: var(--text-muted);">
                                {{ $product->expiration_date ? \Carbon\Carbon::parse($product->expiration_date)->format('M d, Y') : '—' }}
                            </td>
                            <td style="padding: 13px 14px;">
                                @if($product->stock_quantity <= 0)
                                    <span style="display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 700; background: #fee2e2; color: #dc2626;">Out of Stock</span>
                                @elseif($product->stock_quantity <= $product->low_stock_threshold)
                                    <span style="display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 700; background: #fef3c7; color: #b45309;">Low Stock</span>
                                @else
                                    <span style="display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 700; background: #dcfce7; color: #15803d;">In Stock</span>
                                @endif
                            </td>
                            <td style="padding: 13px 14px; text-align: right;">
                                <a href="{{ route('procurement.products.show', $product) }}" style="display: inline-flex; align-items: center; gap: 5px; padding: 6px 12px; border-radius: 7px; background: rgba(37,99,235,0.1); color: #2563eb; text-decoration: none; font-size: 13px; font-weight: 600;">
                                    View
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="padding: 32px; text-align: center; color: var(--text-muted);">No products matched your filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($products->hasPages())
            <div style="margin-top: 18px;">
                {{ $products->links('vendor.pagination.custom') }}
            </div>
        @endif
    </div>

</div>
@endsection
