<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\ReplenishmentRequest;
use App\Models\Supplier;
use App\Models\SupplierDelivery;
use App\Models\InventoryTransaction;
use Illuminate\Database\QueryException;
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

        try {
            $product = DB::transaction(function () use ($validated) {
                $created = Product::create($validated);

                if ($created->stock_quantity > 0) {
                    $tx = InventoryTransaction::create([
                        'product_id'       => $created->id,
                        'user_id'          => Auth::id(),
                        'supplier_id'      => $created->supplier_id,
                        'transaction_type' => InventoryTransaction::TYPE_STOCK_IN,
                        'quantity'         => $created->stock_quantity,
                        'remarks'          => 'Initial stock logged on product creation',
                    ]);

                    if (Schema::hasTable('product_batches')) {
                        ProductBatch::create([
                            'product_id'               => $created->id,
                            'supplier_id'              => $created->supplier_id,
                            'inventory_transaction_id' => $tx->id,
                            'batch_code'               => ProductBatch::CODE_INITIAL,
                            'quantity_received'        => (int) $created->stock_quantity,
                            'quantity_remaining'       => (int) $created->stock_quantity,
                            'expiration_date'          => $created->expiration_date,
                            'received_at'              => now(),
                        ]);
                    }
                }

                return $created;
            });
        } catch (QueryException $e) {
            if ($this->isUniqueConstraintViolation($e)) {
                return back()->withInput()->withErrors([
                    'product_name' => 'A matching active product with this name, brand, category, and supplier already exists.',
                ]);
            }
            throw $e;
        }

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
        try {
            $product->update($validated);
        } catch (QueryException $e) {
            if ($this->isUniqueConstraintViolation($e)) {
                return back()->withInput()->withErrors([
                    'product_name' => 'Another active product with this name, brand, category, and supplier already exists.',
                ]);
            }
            throw $e;
        }

        return redirect()->route('products.index')
            ->with('success', 'Product updated successfully!');
    }

    public function destroy(Product $product)
    {
        $result = DB::transaction(function () use ($product) {
            /** @var Product $locked */
            $locked = Product::where('id', $product->id)->lockForUpdate()->firstOrFail();
            $name = $locked->product_name;

            if ((int) $locked->stock_quantity > 0) {
                return [
                    'blocked' => true,
                    'message' => "Cannot archive or delete \"{$name}\" while {$locked->stock_quantity} unit(s) remain in stock. Reduce stock to 0 via Stock-Out or Stock Adjustment first so physical inventory and valuation are not silently hidden.",
                ];
            }

            $hasPendingRequests = Schema::hasTable('replenishment_requests')
                && $locked->replenishmentRequests()
                    ->where('status', ReplenishmentRequest::STATUS_PENDING)
                    ->exists();

            if ($hasPendingRequests) {
                return [
                    'blocked' => true,
                    'message' => "Cannot archive or delete \"{$name}\" while pending replenishment request(s) reference this product. Review or reject pending requests first.",
                ];
            }

            $hasActiveDeliveries = Schema::hasTable('supplier_deliveries')
                && $locked->supplierDeliveries()
                    ->whereIn('status', SupplierDelivery::PROCUREMENT_MUTABLE_STATUSES)
                    ->exists();

            if ($hasActiveDeliveries) {
                return [
                    'blocked' => true,
                    'message' => "Cannot archive or delete \"{$name}\" while outstanding supplier delivery record(s) are still pending, in transit, or delayed.",
                ];
            }

            $hasTransactions = $locked->inventoryTransactions()->exists();
            $hasDeliveries = Schema::hasTable('supplier_deliveries') && $locked->supplierDeliveries()->exists();
            $hasRequests = Schema::hasTable('replenishment_requests') && $locked->replenishmentRequests()->exists();

            if ($hasTransactions || $hasDeliveries || $hasRequests) {
                $locked->delete();

                return [
                    'blocked' => false,
                    'message' => "Product \"{$name}\" has zero stock and is referenced by historical inventory, replenishment, or delivery records; it was archived instead of permanently deleted to preserve audit-trail integrity.",
                ];
            }

            $locked->forceDelete();

            return [
                'blocked' => false,
                'message' => "Product \"{$name}\" permanently deleted.",
            ];
        });

        if ($result['blocked']) {
            return redirect()->route('products.index')
                ->with('error', $result['message'])
                ->withErrors(['product' => $result['message']]);
        }

        return redirect()->route('products.index')
            ->with('success', $result['message']);
    }

    /**
     * Restore an archived (soft-deleted) product back to the active catalog.
     */
    public function restore(int $id)
    {
        $product = Product::onlyTrashed()->findOrFail($id);

        try {
            $product->restore();
        } catch (QueryException $e) {
            if ($this->isUniqueConstraintViolation($e)) {
                $message = "Cannot restore \"{$product->product_name}\" because an active product with the same name, brand, category, and supplier already exists.";
                return redirect()->route('products.index', ['tab' => 'archived'])
                    ->with('error', $message)
                    ->withErrors(['product' => $message]);
            }
            throw $e;
        }

        return redirect()->route('products.index')
            ->with('success', "Product \"{$product->product_name}\" restored successfully.");
    }

    private function isUniqueConstraintViolation(QueryException $e): bool
    {
        $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
        $driverCode = (int) ($e->errorInfo[1] ?? 0);
        $message = strtolower($e->getMessage());

        return $sqlState === '23000'
            || $driverCode === 1062
            || $driverCode === 19
            || str_contains($message, 'unique constraint')
            || str_contains($message, 'duplicate entry');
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
