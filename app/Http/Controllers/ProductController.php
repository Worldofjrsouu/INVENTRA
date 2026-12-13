<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\InventoryTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');
        $tab = $request->query('tab') === 'archived' ? 'archived' : 'active';

        $products = ($tab === 'archived' ? Product::onlyTrashed() : Product::query())
            ->with(['supplier', 'category'])
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('product_name', 'like', "%{$search}%")
                      ->orWhere('brand', 'like', "%{$search}%")
                      ->orWhereHas('category', function ($catQuery) use ($search) {
                          $catQuery->where('name', 'like', "%{$search}%");
                      });
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $archivedCount = Product::onlyTrashed()->count();

        return view('products.index', compact('products', 'search', 'tab', 'archivedCount'));
    }

    public function create()
    {
        $suppliers = Supplier::orderBy('supplier_name')->get();
        $categories = Category::orderBy('name')->get();
        return view('products.create', compact('suppliers', 'categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_name'       => 'required|string|max:255',
            'brand'              => 'nullable|string|max:255',
            'category_id'        => 'required|exists:categories,id',
            'supplier_id'        => 'nullable|exists:suppliers,id',
            'purchase_price'     => 'required|numeric|min:0',
            'stock_quantity'     => 'required|integer|min:0',
            'low_stock_threshold'=> 'required|integer|min:0',
            'expiration_date'    => 'nullable|date',
        ]);

        $validated['product_name'] = trim($validated['product_name']);
        $validated['brand'] = isset($validated['brand']) && trim($validated['brand']) !== '' ? trim($validated['brand']) : null;

        if ($duplicate = $this->findDuplicateProduct($validated)) {
            $message = $duplicate->trashed()
                ? "An archived product matching \"{$duplicate->product_name}\" already exists for this brand, category, and supplier. Restore the archived product or adjust its attributes instead of creating a duplicate."
                : "A product matching \"{$duplicate->product_name}\" already exists for this brand, category, and supplier (Current stock: {$duplicate->stock_quantity} units). Use Inventory Stock-In to add stock, or specify a different brand/supplier for a distinct variation.";

            return back()->withInput()->withErrors(['product_name' => $message]);
        }

        $product = DB::transaction(function () use ($validated) {
            $created = Product::create($validated);

            if ($created->stock_quantity > 0) {
                InventoryTransaction::create([
                    'product_id'       => $created->id,
                    'user_id'          => Auth::id(),
                    'supplier_id'      => $created->supplier_id,
                    'transaction_type' => 'stock_in',
                    'quantity'         => $created->stock_quantity,
                    'remarks'          => 'Initial stock logged on product creation',
                ]);
            }

            return $created;
        });

        return redirect()->route('products.index')
            ->with('success', 'Product added successfully!');
    }

    public function show(Product $product)
    {
        $product->load(['supplier', 'category', 'inventoryTransactions.user']);
        return view('products.show', compact('product'));
    }

    public function edit(Product $product)
    {
        $suppliers = Supplier::orderBy('supplier_name')->get();
        $categories = Category::orderBy('name')->get();
        return view('products.edit', compact('product', 'suppliers', 'categories'));
    }

    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'product_name'        => 'required|string|max:255',
            'brand'               => 'nullable|string|max:255',
            'category_id'         => 'required|exists:categories,id',
            'supplier_id'         => 'nullable|exists:suppliers,id',
            'purchase_price'      => 'required|numeric|min:0',
            'low_stock_threshold' => 'required|integer|min:0',
            'expiration_date'     => 'nullable|date',
        ]);

        $validated['product_name'] = trim($validated['product_name']);
        $validated['brand'] = isset($validated['brand']) && trim($validated['brand']) !== '' ? trim($validated['brand']) : null;

        if ($duplicate = $this->findDuplicateProduct($validated, $product->id)) {
            $message = $duplicate->trashed()
                ? "Another archived product matching \"{$duplicate->product_name}\" already exists for this brand, category, and supplier."
                : "Another active product matching \"{$duplicate->product_name}\" already exists for this brand, category, and supplier.";

            return back()->withInput()->withErrors(['product_name' => $message]);
        }

        // Stock quantity is intentionally excluded from product editing to prevent silent overwrites.
        // All stock changes must go through Inventory Stock-In, Stock-Out, or Stock Adjustment.
        $product->update($validated);

        return redirect()->route('products.index')
            ->with('success', 'Product updated successfully!');
    }

    public function destroy(Product $product)
    {
        $name = $product->product_name;
        $hasTransactions = $product->inventoryTransactions()->exists();
        $hasDeliveries = Schema::hasTable('supplier_deliveries') && $product->supplierDeliveries()->exists();
        $hasRequests = Schema::hasTable('replenishment_requests') && $product->replenishmentRequests()->exists();

        if ($hasTransactions || $hasDeliveries || $hasRequests) {
            $product->delete();

            return redirect()->route('products.index')
                ->with('success', "Product \"{$name}\" is referenced by existing inventory transaction, replenishment request, or supplier delivery history and was archived instead of permanently deleted to preserve audit-trail integrity.");
        }

        $product->forceDelete();

        return redirect()->route('products.index')
            ->with('success', "Product \"{$name}\" permanently deleted.");
    }

    /**
     * Restore an archived (soft-deleted) product back to the active catalog.
     */
    public function restore(int $id)
    {
        $product = Product::onlyTrashed()->findOrFail($id);
        $product->restore();

        return redirect()->route('products.index')
            ->with('success', "Product \"{$product->product_name}\" restored successfully.");
    }

    private function findDuplicateProduct(array $validated, ?int $ignoreId = null): ?Product
    {
        $normalizedName = mb_strtolower(trim((string) ($validated['product_name'] ?? '')));
        $normalizedBrand = mb_strtolower(trim((string) ($validated['brand'] ?? '')));
        $categoryId = $validated['category_id'] ?? null;
        $supplierId = $validated['supplier_id'] ?? null;

        return Product::withTrashed()
            ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->whereRaw('LOWER(TRIM(product_name)) = ?', [$normalizedName])
            ->whereRaw("LOWER(TRIM(COALESCE(brand, ''))) = ?", [$normalizedBrand])
            ->where('category_id', $categoryId)
            ->when(
                $supplierId === null || $supplierId === '',
                fn ($q) => $q->whereNull('supplier_id'),
                fn ($q) => $q->where('supplier_id', $supplierId)
            )
            ->first();
    }
}
