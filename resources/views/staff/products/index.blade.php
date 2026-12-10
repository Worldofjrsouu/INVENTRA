@extends('layouts.app')

@section('content')
<div class="container" style="width: 100%; max-width: 100%; margin: 0; padding: 30px; box-sizing: border-box;">

    <!-- PAGE HEADING -->
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; margin-bottom: 25px;">
        <div>
            <h1 style="font-size: 28px; font-weight: 800; color: var(--text-dark); margin: 0 0 6px 0;">Product Catalog</h1>
            <p style="color: var(--text-muted); font-size: 14px; margin: 0;">Browse and search the supplements available in the system.</p>
        </div>

        <a href="{{ route('staff.dashboard') }}" style="display: inline-flex; align-items: center; gap: 8px; background: #0f172a; color: white; padding: 10px 18px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 13px;">
            <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i> Dashboard
        </a>
    </div>

    <!-- MAIN PANEL -->
    <div class="card" style="background: var(--white); border-radius: 14px; padding: 24px; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04); border: 1px solid var(--border);">

        <!-- SEARCH FORM -->
        <form action="{{ route('staff.products.index') }}" method="GET" style="display: flex; gap: 12px; margin-bottom: 22px; flex-wrap: wrap;">
            <div style="flex: 1; min-width: 260px; position: relative;">
                <input
                    type="text"
                    name="search"
                    placeholder="Search supplement by product name, brand, or category..."
                    value="{{ $search }}"
                    style="width: 100%; padding: 12px 16px; border: 1px solid var(--border); border-radius: 8px; font-size: 16px; box-sizing: border-box; background: var(--input-bg); color: var(--text-dark);"
                >
            </div>

            <button type="submit" style="display: inline-flex; align-items: center; gap: 8px; background: #2563eb; color: white; border: none; padding: 12px 22px; border-radius: 8px; cursor: pointer; font-weight: 700; font-size: 16px;">
                <i data-lucide="search" style="width: 16px; height: 16px;"></i> Search
            </button>

            @if(!empty($search))
                <a href="{{ route('staff.products.index') }}" style="display: inline-flex; align-items: center; gap: 6px; background: transparent; color: var(--text-muted); border: 1px solid var(--border); padding: 12px 18px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 14px;">
                    <i data-lucide="x" style="width: 16px; height: 16px;"></i> Clear
                </a>
            @endif
        </form>

        <!-- PRODUCTS TABLE -->
        <div style="width: 100%; overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; min-width: 650px;">
                <thead>
                    <tr>
                        <th style="padding: 14px 16px; text-align: left; font-size: 15px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 1px solid var(--border);">Product Name</th>
                        <th style="padding: 14px 16px; text-align: left; font-size: 15px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 1px solid var(--border);">Category</th>
                        <th style="padding: 14px 16px; text-align: left; font-size: 15px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 1px solid var(--border);">Selling Price</th>
                        <th style="padding: 14px 16px; text-align: left; font-size: 15px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 1px solid var(--border);">Stock</th>
                        <th style="padding: 14px 16px; text-align: center; font-size: 15px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 1px solid var(--border);">Actions</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($products as $product)
                        <tr>
                            <td style="padding: 14px 16px; border-bottom: 1px solid var(--border);">
                                <strong style="color: var(--text-dark);">{{ $product->product_name }}</strong>
                                @if(!empty($product->brand))
                                    <span style="font-size: 12px; color: var(--text-muted); display: block;">Brand: {{ $product->brand }}</span>
                                @endif
                            </td>

                            <td style="padding: 14px 16px; border-bottom: 1px solid var(--border); color: var(--text-muted);">
                                {{ $product->category?->name ?? 'General' }}
                            </td>

                            <td style="padding: 14px 16px; border-bottom: 1px solid var(--border); font-weight: 700; color: #16a34a;">
                                ₱{{ number_format($product->selling_price, 2) }}
                            </td>

                            <td style="padding: 14px 16px; border-bottom: 1px solid var(--border);">
                                <span style="display: inline-block; padding: 4px 10px; border-radius: 6px; font-weight: 700; font-size: 13px; background: {{ $product->stock_quantity <= 0 ? '#fee2e2' : ($product->stock_quantity <= $product->low_stock_threshold ? '#fef3c7' : '#dcfce7') }}; color: {{ $product->stock_quantity <= 0 ? '#dc2626' : ($product->stock_quantity <= $product->low_stock_threshold ? '#b45309' : '#15803d') }};">
                                    {{ $product->stock_quantity }} units
                                </span>
                            </td>

                            <td style="padding: 14px 16px; border-bottom: 1px solid var(--border); text-align: center;">
                                <a href="{{ route('staff.products.show', $product) }}" style="display: inline-flex; align-items: center; gap: 6px; background: #eff6ff; color: #2563eb; padding: 7px 14px; border-radius: 6px; text-decoration: none; font-size: 13px; font-weight: 600; border: 1px solid #dbeafe;">
                                    <i data-lucide="eye" style="width: 15px; height: 15px;"></i> View Details
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 36px; color: var(--text-muted);">
                                <i data-lucide="package-search" style="width: 36px; height: 36px; margin: 0 auto 10px; display: block; opacity: 0.5;"></i>
                                No products found matching your search.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div style="margin-top: 20px;">
            {{ $products->links('vendor.pagination.custom') }}
        </div>

    </div>

</div>
@endsection
