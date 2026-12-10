<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\Supplier;
use App\Services\InventoryService;
use App\Services\DashboardQueueService;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index(InventoryService $inventoryService, DashboardQueueService $queueService)
    {
        $actionQueue = $queueService->forStaff((int) auth()->id());
        $metrics = $inventoryService->getMetrics();

        $totalProducts      = $metrics['totalProducts'];
        $totalStockUnits    = $metrics['totalStockUnits'];
        $lowStockProducts   = $metrics['lowStockCount'];
        $outOfStockProducts = $metrics['outOfStockCount'];
        $expiredProducts    = $metrics['expiredCount'];

        $lowStockList = Product::with(['category', 'supplier'])
            ->where(function ($q) {
                $q->where('stock_quantity', '<=', 0)
                  ->orWhereColumn('stock_quantity', '<=', 'low_stock_threshold');
            })
            ->orderBy('stock_quantity', 'asc')
            ->take(6)
            ->get();

        $products  = Product::with('supplier')->orderBy('product_name', 'asc')->get();
        $suppliers = Supplier::orderBy('supplier_name', 'asc')->get();

        $recentTransactions = Schema::hasTable('inventory_transactions')
            ? InventoryTransaction::with(['product', 'user', 'supplier'])
                ->latest()
                ->take(8)
                ->get()
            : collect();

        return view('staff.dashboard', compact(
            'totalProducts',
            'totalStockUnits',
            'lowStockProducts',
            'outOfStockProducts',
            'expiredProducts',
            'lowStockList',
            'products',
            'suppliers',
            'recentTransactions',
            'actionQueue'
        ));
    }
}
