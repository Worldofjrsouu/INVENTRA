<?php

namespace App\Http\Controllers\Procurement;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    /**
     * Read-only product catalog with stock levels, thresholds, expiration, and supplier info.
     */
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $selectedCategory = trim((string) $request->input('category', 'all')) ?: 'all';
        $stockFilter = trim((string) $request->input('stock_status', 'all')) ?: 'all';

        $products = Product::query()
            ->with(['category', 'supplier'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('product_name', 'like', "%{$search}%")
                      ->orWhere('brand', 'like', "%{$search}%")
                      ->orWhereHas('category', fn ($c) => $c->where('name', 'like', "%{$search}%"))
                      ->orWhereHas('supplier', fn ($s) => $s->where('supplier_name', 'like', "%{$search}%"));
                });
            })
            ->when($selectedCategory !== 'all', function ($query) use ($selectedCategory) {
                $query->whereHas('category', fn ($c) => $c->where('name', $selectedCategory));
            })
            ->when($stockFilter === 'low', function ($query) {
                $query->where('stock_quantity', '>', 0)
                      ->whereColumn('stock_quantity', '<=', 'low_stock_threshold');
            })
            ->when($stockFilter === 'out', function ($query) {
                $query->where('stock_quantity', '<=', 0);
            })
            ->when($stockFilter === 'in_stock', function ($query) {
                $query->whereColumn('stock_quantity', '>', 'low_stock_threshold');
            })
            ->orderBy('stock_quantity', 'asc')
            ->orderBy('product_name', 'asc')
            ->paginate(12)
            ->withQueryString();

        $categories = Category::orderBy('name')->pluck('name');

        return view('procurement.products.index', compact(
            'products',
            'search',
            'selectedCategory',
            'stockFilter',
            'categories'
        ));
    }

    /**
     * Read-only product details including assigned supplier contact info.
     */
    public function show(Product $product)
    {
        $product->load(['supplier', 'category']);

        return view('procurement.products.show', compact('product'));
    }
}
