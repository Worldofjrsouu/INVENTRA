<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class LandingController extends Controller
{
    public function index()
    {
        $featuredProducts = collect([]);
        $totalProducts = 0;
        $totalBrands = 0;
        $totalCategories = 0;

        try {
            if (Schema::hasTable('products')) {
                $featuredProducts = Product::query()
                    ->orderBy('stock_quantity', 'desc')
                    ->take(6)
                    ->get();

                $totalProducts = Product::count();
                $totalBrands = Product::distinct('brand')->whereNotNull('brand')->count('brand');
                $totalCategories = Schema::hasTable('categories')
                    ? Category::count()
                    : 0;
            }
        } catch (\Throwable $e) {
            // Gracefully fallback if table does not exist
        }

        return view('welcome', compact(
            'featuredProducts',
            'totalProducts',
            'totalBrands',
            'totalCategories'
        ));
    }
}
