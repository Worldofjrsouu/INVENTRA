<?php

namespace App\Http\Controllers;

use App\Models\AdminAuthorizationCode;
use App\Models\Product;
use App\Services\InventoryService;
use App\Services\DashboardQueueService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index(InventoryService $inventoryService, DashboardQueueService $queueService)
    {
        $actionQueue = $queueService->forAdmin();
        $metrics = $inventoryService->getMetrics();

        $totalProducts       = $metrics['totalProducts'];
        $totalSuppliers      = $metrics['totalSuppliers'];
        $totalStockUnits     = $metrics['totalStockUnits'];
        $lowStockProducts    = $metrics['lowStockCount'];
        $outOfStockCount     = $metrics['outOfStockCount'];
        $expiredCount        = $metrics['expiredCount'];
        $inventoryValue      = $metrics['totalCostValue'];
        $expiringSoonCount   = $metrics['expiringSoonCount'];
        $expirationAlertDays = $metrics['expirationAlertDays'];

        // Recently registered / cataloged supplements
        $recentProducts = Product::with(['supplier', 'category'])->latest()->take(6)->get();

        // Critical stock replenishment list (Out of stock or low stock supplements)
        $criticalStockList = Product::with(['supplier', 'category'])
            ->where(function ($q) {
                $q->where('stock_quantity', '<=', 0)
                  ->orWhereColumn('stock_quantity', '<=', 'low_stock_threshold');
            })
            ->orderBy('stock_quantity', 'asc')
            ->take(6)
            ->get();

        $authorizationCodes = Schema::hasTable('admin_authorization_codes')
            ? AdminAuthorizationCode::with(['creator', 'usedBy'])
                ->latest()
                ->take(8)
                ->get()
            : collect();

        return view('dashboard', compact(
            'totalProducts',
            'totalSuppliers',
            'totalStockUnits',
            'lowStockProducts',
            'outOfStockCount',
            'expiredCount',
            'inventoryValue',
            'expiringSoonCount',
            'expirationAlertDays',
            'recentProducts',
            'criticalStockList',
            'authorizationCodes',
            'actionQueue'
        ));
    }
}
