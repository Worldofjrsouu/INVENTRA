<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Supplier;
use App\Models\InventoryTransaction;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    public function index(Request $request, InventoryService $inventoryService)
    {
        $products = Product::with('supplier')->orderBy('product_name', 'asc')->get();
        $suppliers = Supplier::orderBy('supplier_name', 'asc')->get();

        $metrics = $inventoryService->getMetrics();

        $totalProducts   = $metrics['totalProducts'];
        $totalUnits      = $metrics['totalStockUnits'];
        $totalStockValue = $metrics['totalRetailValue'];
        $lowStock        = $metrics['lowStockCount'];
        $outOfStock      = $metrics['outOfStockCount'];
        $expired         = $metrics['expiredCount'];

        // Aggregated stock list â€” consolidates duplicate product records
        $stockList = Product::leftJoin('suppliers', 'products.supplier_id', '=', 'suppliers.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->select(
                DB::raw('MIN(products.id) as id'),
                'products.product_name',
                'products.brand',
                'products.category_id',
                DB::raw('COALESCE(categories.name, "Uncategorized") as category'),
                'products.supplier_id',
                'suppliers.supplier_name',
                DB::raw('COALESCE(suppliers.supplier_name, "Unassigned") as supplier'),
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
            ->orderBy('products.product_name')
            ->get();

        // Paginated stock movement audit log with preserved filters
        $txType   = in_array($request->query('tx_type'), ['stock_in', 'stock_out'], true) ? $request->query('tx_type') : 'all';
        $txUser   = $request->query('tx_user');
        $txFrom   = $request->query('tx_from');
        $txTo     = $request->query('tx_to');
        $txSearch = trim((string) $request->query('tx_search', ''));

        $recentTransactions = InventoryTransaction::with(['product.supplier', 'user', 'supplier'])
            ->when($txType !== 'all', fn ($q) => $q->where('transaction_type', $txType))
            ->when($txUser, fn ($q) => $q->where('user_id', (int) $txUser))
            ->when($txFrom, fn ($q) => $q->whereDate('created_at', '>=', $txFrom))
            ->when($txTo, fn ($q) => $q->whereDate('created_at', '<=', $txTo))
            ->when($txSearch !== '', function ($q) use ($txSearch) {
                $q->where(function ($sub) use ($txSearch) {
                    $sub->where('remarks', 'like', "%{$txSearch}%")
                        ->orWhereHas('product', fn ($p) => $p->withTrashed()->where('product_name', 'like', "%{$txSearch}%"))
                        ->orWhereHas('supplier', fn ($s) => $s->withTrashed()->where('supplier_name', 'like', "%{$txSearch}%"));
                });
            })
            ->latest()
            ->paginate(15, ['*'], 'history_page')
            ->withQueryString();

        $txUsers = \App\Models\User::orderBy('name')->get(['id', 'name']);
        $txFilters = ['tx_type' => $txType, 'tx_user' => $txUser, 'tx_from' => $txFrom, 'tx_to' => $txTo, 'tx_search' => $txSearch];

        return view('inventory.index', compact(
            'products',
            'suppliers',
            'stockList',
            'totalProducts',
            'totalUnits',
            'totalStockValue',
            'lowStock',
            'outOfStock',
            'expired',
            'recentTransactions',
            'txUsers',
            'txFilters'
        ));
    }

    public function stockIn(Request $request, InventoryService $inventoryService)
    {
        $validated = $request->validate([
            'product_id'      => 'required|exists:products,id',
            'quantity'        => 'required|integer|min:1',
            'supplier_id'     => 'nullable|exists:suppliers,id',
            'expiration_date' => 'nullable|date',
            'remarks'         => 'nullable|string|max:255',
        ]);

        $inventoryService->recordStockIn(
            productId: (int) $validated['product_id'],
            quantity: (int) $validated['quantity'],
            userId: Auth::id(),
            supplierId: !empty($validated['supplier_id']) ? (int) $validated['supplier_id'] : null,
            remarks: $validated['remarks'] ?? null,
            expirationDate: $validated['expiration_date'] ?? null
        );

        return redirect()->route('inventory.index')
            ->with('success', "Stock-in of {$validated['quantity']} unit(s) recorded successfully!");
    }

    public function stockOut(Request $request, InventoryService $inventoryService)
    {
        $validated = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'quantity'   => ['required', 'integer', 'min:1'],
            'reason'     => ['required', 'string', 'in:Dispensed / Gym Use,Damaged / Spoiled,Expired Stock,Missing / Lost,Other'],
            'remarks'    => ['required', 'string', 'max:200'],
        ]);

        $formattedRemarks = \Illuminate\Support\Str::limit("[{$validated['reason']}] {$validated['remarks']}", 255, '');

        $inventoryService->recordStockOut(
            productId: (int) $validated['product_id'],
            quantity: (int) $validated['quantity'],
            userId: Auth::id(),
            remarks: $formattedRemarks
        );

        return redirect()->route('inventory.index')
            ->with('success', "Stock-out ({$validated['reason']}) of {$validated['quantity']} unit(s) recorded successfully!");
    }

    /**
     * Record a physical-count Stock Adjustment by Admin via InventoryService::adjustStock().
     */
    public function adjust(Request $request, InventoryService $inventoryService)
    {
        $validated = $request->validate([
            'product_id'   => ['required', 'exists:products,id'],
            'new_quantity' => ['required', 'integer', 'min:0'],
            'reason'       => ['required', 'string', 'in:Physical Count Discrepancy,Damaged / Expired Reconciliation,Missing Stock Reconciliation,System Entry Correction'],
            'remarks'      => ['required', 'string', 'max:160'],
        ]);

        /** @var Product $product */
        $product = Product::findOrFail((int) $validated['product_id']);
        $oldQuantity = (int) $product->stock_quantity;
        $newQuantity = (int) $validated['new_quantity'];

        $formattedRemarks = \Illuminate\Support\Str::limit(
            "[Adjustment: {$validated['reason']}] {$validated['remarks']} (from {$oldQuantity} to {$newQuantity})",
            255,
            ''
        );

        $tx = $inventoryService->adjustStock(
            product: $product,
            newQuantity: $newQuantity,
            userId: Auth::id(),
            remarks: $formattedRemarks
        );

        if ($tx === null) {
            return redirect()->route('inventory.index')
                ->withErrors(['new_quantity' => "New physical count ({$newQuantity}) matches current stock. No adjustment recorded."]);
        }

        return redirect()->route('inventory.index')
            ->with('success', "Stock adjustment ({$validated['reason']}) recorded: {$product->product_name} updated from {$oldQuantity} to {$newQuantity} units.");
    }
}
