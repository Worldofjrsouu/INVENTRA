<?php

namespace App\Http\Controllers\Procurement;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Supplier;
use App\Services\InventoryService;
use App\Services\DashboardQueueService;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index(InventoryService $inventoryService, DashboardQueueService $queueService)
    {
        $actionQueue = $queueService->forProcurement();
        $metrics = $inventoryService->getMetrics();

        $totalProducts     = $metrics['totalProducts'];
        $totalSuppliers    = $metrics['totalSuppliers'];
        $totalStockUnits   = $metrics['totalStockUnits'];
        $inStockCount      = $metrics['inStockCount'];
        $lowStockProducts  = $metrics['lowStockCount'];
        $outOfStockCount   = $metrics['outOfStockCount'];
        $expiredCount      = $metrics['expiredCount'];
        $expiringSoonCount = $metrics['expiringSoonCount'];

        $criticalStockList = Product::with(['supplier', 'category'])
            ->where(function ($q) {
                $q->where('stock_quantity', '<=', 0)
                  ->orWhereColumn('stock_quantity', '<=', 'low_stock_threshold');
            })
            ->orderBy('stock_quantity', 'asc')
            ->take(10)
            ->get();

        $expiringSoonList = Product::with(['supplier', 'category'])
            ->where('stock_quantity', '>', 0)
            ->whereNotNull('expiration_date')
            ->where('expiration_date', '<=', Carbon::today()->addDays(60)->toDateString())
            ->orderBy('expiration_date', 'asc')
            ->take(6)
            ->get();

        $suppliers = Supplier::withCount('products')
            ->orderBy('supplier_name')
            ->take(6)
            ->get();

        return view('procurement.dashboard', compact(
            'totalProducts',
            'totalSuppliers',
            'totalStockUnits',
            'inStockCount',
            'lowStockProducts',
            'outOfStockCount',
            'expiredCount',
            'expiringSoonCount',
            'criticalStockList',
            'expiringSoonList',
            'suppliers',
            'actionQueue'
        ));
    }
}
