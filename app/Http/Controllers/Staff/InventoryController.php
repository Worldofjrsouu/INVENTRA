<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\Supplier;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class InventoryController extends Controller
{
    /**
     * Display inventory monitoring, operation forms, and transaction history for staff.
     */
    public function index(Request $request, InventoryService $inventoryService)
    {
        $search = $request->input('search');
        $historyType = $request->input('history_type', 'all');

        // Aggregated stock list â€” consolidates duplicate product records
        $stockListQuery = Product::leftJoin('suppliers', 'products.supplier_id', '=', 'suppliers.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->select(
                DB::raw('MIN(products.id) as id'),
                'products.product_name',
                'products.brand',
                'products.category_id',
                DB::raw("COALESCE(categories.name, 'Uncategorized') as category"),
                'products.supplier_id',
                'suppliers.supplier_name',
                DB::raw("COALESCE(suppliers.supplier_name, 'Unassigned') as supplier"),
                DB::raw('SUM(products.stock_quantity) as total_stock'),
                DB::raw('MIN(products.low_stock_threshold) as low_stock_threshold'),
                'products.purchase_price',
                DB::raw('MIN(CASE WHEN products.stock_quantity > 0 THEN products.expiration_date ELSE NULL END) as nearest_expiry'),
                DB::raw('COUNT(*) as record_count')
            )
            ->groupBy(
                'products.product_name',
                'products.brand',
                'products.category_id',
                'categories.name',
                'products.supplier_id',
                'suppliers.supplier_name',
                'products.purchase_price'
            )
            ->orderBy('products.product_name');

        if ($search) {
            $stockListQuery->where(function ($q) use ($search) {
                $q->where('products.product_name', 'like', '%' . $search . '%')
                  ->orWhere('products.brand', 'like', '%' . $search . '%')
                  ->orWhere('categories.name', 'like', '%' . $search . '%');
            });
        }

        $stockList = $stockListQuery->paginate(10)->withQueryString();

        $metrics = $inventoryService->getMetrics();
        $totalProducts      = $metrics['totalProducts'];
        $totalStockUnits    = $metrics['totalStockUnits'];
        $lowStockProducts   = $metrics['lowStockCount'];
        $outOfStockProducts = $metrics['outOfStockCount'];
        $expiredProducts    = $metrics['expiredCount'];

        $products  = Product::with('supplier')->orderBy('product_name', 'asc')->get();
        $suppliers = Supplier::orderBy('supplier_name', 'asc')->get();

        $transactions = InventoryTransaction::with(['product', 'user', 'supplier'])
            ->when(in_array($historyType, ['stock_in', 'stock_out', 'adjustment'], true), function ($q) use ($historyType) {
                $q->where('transaction_type', $historyType);
            })
            ->latest()
            ->paginate(10, ['*'], 'history_page')
            ->withQueryString();

        return view('staff.inventory.index', compact(
            'stockList',
            'search',
            'historyType',
            'totalProducts',
            'totalStockUnits',
            'lowStockProducts',
            'outOfStockProducts',
            'expiredProducts',
            'products',
            'suppliers',
            'transactions'
        ));
    }

    /**
     * Record received stock (Stock-In) by Staff.
     */
    public function stockIn(Request $request, InventoryService $inventoryService)
    {
        $validated = $request->validate([
            'product_id'      => ['required', Rule::exists('products', 'id')->whereNull('deleted_at')],
            'quantity'        => ['required', 'integer', 'min:1'],
            'supplier_id'     => ['nullable', Rule::exists('suppliers', 'id')->whereNull('deleted_at')],
            'expiration_date' => ['nullable', 'date'],
            'remarks'         => ['required', 'string', 'max:255'],
        ], [
            'product_id.exists'  => 'Selected product is invalid or has been archived.',
            'supplier_id.exists' => 'Selected supplier is invalid or has been archived.',
        ]);

        $inventoryService->recordStockIn(
            productId: (int) $validated['product_id'],
            quantity: (int) $validated['quantity'],
            userId: Auth::id(),
            supplierId: !empty($validated['supplier_id']) ? (int) $validated['supplier_id'] : null,
            remarks: $validated['remarks'],
            expirationDate: $validated['expiration_date'] ?? null
        );

        return redirect()->back(fallback: route('staff.inventory.index'))
            ->with('success', "Stock-In of {$validated['quantity']} unit(s) recorded successfully!");
    }

    /**
     * Record Stock-Out (Dispensed / Gym Use, Damaged, Expired, Missing, Other) by Staff.
     */
    public function stockOut(Request $request, InventoryService $inventoryService)
    {
        $validated = $request->validate([
            'product_id' => ['required', Rule::exists('products', 'id')->whereNull('deleted_at')],
            'quantity'   => ['required', 'integer', 'min:1'],
            'reason'     => ['required', 'string', 'in:Dispensed / Gym Use,Damaged / Spoiled,Expired Stock,Missing / Lost,Other'],
            'remarks'    => ['required', 'string', 'max:200'],
        ], [
            'product_id.exists' => 'Selected product is invalid or has been archived.',
        ]);

        $formattedRemarks = Str::limit("[{$validated['reason']}] {$validated['remarks']}", 255, '');

        $inventoryService->recordStockOut(
            productId: (int) $validated['product_id'],
            quantity: (int) $validated['quantity'],
            userId: Auth::id(),
            remarks: $formattedRemarks
        );

        return redirect()->back(fallback: route('staff.inventory.index'))
            ->with('success', "Stock-Out ({$validated['reason']}) of {$validated['quantity']} unit(s) recorded successfully!");
    }

    /**
     * Record a physical-count Stock Adjustment by Staff via InventoryService::adjustStock().
     */
    public function adjust(Request $request, InventoryService $inventoryService)
    {
        $validated = $request->validate([
            'product_id'   => ['required', Rule::exists('products', 'id')->whereNull('deleted_at')],
            'new_quantity' => ['required', 'integer', 'min:0'],
            'reason'       => ['required', 'string', 'in:Physical Count Discrepancy,Damaged / Expired Reconciliation,Missing Stock Reconciliation,System Entry Correction'],
            'remarks'      => ['required', 'string', 'max:160'],
        ], [
            'product_id.exists' => 'Selected product is invalid or has been archived.',
        ]);

        /** @var Product $product */
        $product = Product::findOrFail((int) $validated['product_id']);
        $newQuantity = (int) $validated['new_quantity'];

        $tx = $inventoryService->adjustStock(
            product: $product,
            newQuantity: $newQuantity,
            userId: Auth::id(),
            remarks: $validated['remarks'],
            reason: $validated['reason']
        );

        if ($tx === null) {
            return redirect()->back(fallback: route('staff.inventory.index'))
                ->withErrors(['new_quantity' => "New physical count ({$newQuantity}) matches current stock. No adjustment recorded."]);
        }

        $beforeDisplay = $tx->quantity_before ?? '?';
        $afterDisplay  = $tx->quantity_after ?? $newQuantity;

        return redirect()->back(fallback: route('staff.inventory.index'))
            ->with('success', "Stock adjustment ({$validated['reason']}) recorded: {$product->product_name} updated from {$beforeDisplay} to {$afterDisplay} units.");
    }
}
