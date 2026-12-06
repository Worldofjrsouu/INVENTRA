<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    /**
     * Display the staff product catalog.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');

        $products = Product::query()
            ->with('category')
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('product_name', 'like', '%' . $search . '%')
                      ->orWhere('brand', 'like', '%' . $search . '%')
                      ->orWhereHas('category', function ($catQuery) use ($search) {
                          $catQuery->where('name', 'like', '%' . $search . '%');
                      });
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('staff.products.index', compact('products', 'search'));
    }

    /**
     * Display the details of a product.
     */
    public function show(Product $product)
    {
        $product->load(['supplier', 'category']);
        return view('staff.products.show', compact('product'));
    }
}
