<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\InventoryReview;
use App\Models\Product;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class InventoryReviewController extends Controller
{
    public function index(Request $request)
    {
        $tableReady = Schema::hasTable('inventory_reviews');
        $products = Product::with('category')->orderBy('product_name')->get();

        $reviews = $tableReady
            ? InventoryReview::with(['product.category', 'reviewer', 'inventoryTransaction'])
                ->latest('review_date')
                ->latest('id')
                ->paginate(15)
                ->withQueryString()
            : collect();

        return view('staff.inventory.reviews', compact('products', 'reviews', 'tableReady'));
    }

    public function store(Request $request, InventoryService $inventoryService)
    {
        $validated = $request->validate([
            'product_id'        => ['required', 'integer', Rule::exists('products', 'id')->whereNull('deleted_at')],
            'physical_quantity' => ['required', 'integer', 'min:0'],
            'review_date'       => ['nullable', 'date'],
            'notes'             => ['nullable', 'string', 'max:500'],
        ], [
            'product_id.exists' => 'Selected product is invalid or has been archived.',
        ]);

        $review = $inventoryService->recordPhysicalReview(
            productId: (int) $validated['product_id'],
            physicalQuantity: (int) $validated['physical_quantity'],
            reviewerUserId: (int) Auth::id(),
            reviewDate: $validated['review_date'] ?? null,
            notes: $validated['notes'] ?? null
        );

        $msg = $review->status === InventoryReview::STATUS_ADJUSTED
            ? "Physical inventory review #{$review->id} recorded with variance ({$review->variance}) and reconciled via Adjustment Transaction #{$review->inventory_transaction_id}."
            : "Physical inventory review #{$review->id} verified with zero variance (no adjustment required).";

        return redirect()->route('staff.inventory.reviews.index')->with('success', $msg);
    }
}
