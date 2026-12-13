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

        $totalProducts       = $metrics['totalProducts'];
        $totalSuppliers      = $metrics['totalSuppliers'];
        $totalStockUnits     = $metrics['totalStockUnits'];
        $inStockCount        = $metrics['inStockCount'];
        $lowStockProducts    = $metrics['lowStockCount'];
        $outOfStockCount     = $metrics['outOfStockCount'];
        $expiredCount        = $metrics['expiredCount'];
        $expiringSoonCount   = $metrics['expiringSoonCount'];
        $expirationAlertDays = $metrics['expirationAlertDays'];

        $criticalStockList = Product::with(['supplier', 'category'])
            ->where(function ($q) {
                $q->where('stock_quantity', '<=', 0)
                  ->orWhereColumn('stock_quantity', '<=', 'low_stock_threshold');
            })
            ->orderBy('stock_quantity', 'asc')
            ->take(10)
            ->get();

        $today = Carbon::today()->toDateString();
        $alertCutoff = Carbon::today()->addDays($expirationAlertDays)->toDateString();
        $hasBatches = \Illuminate\Support\Facades\Schema::hasTable('product_batches');

        $expiringSoonList = Product::with(['supplier', 'category'])
            ->where('stock_quantity', '>', 0)
            ->when($hasBatches, function ($q) use ($today, $alertCutoff) {
                $q->where(function ($sub) use ($today, $alertCutoff) {
                    $sub->whereHas('batches', function ($b) use ($today, $alertCutoff) {
                        $b->where('quantity_remaining', '>', 0)
                          ->whereNotNull('expiration_date')
                          ->whereDate('expiration_date', '>=', $today)
                          ->whereDate('expiration_date', '<=', $alertCutoff);
                    })->orWhere(function ($legacy) use ($today, $alertCutoff) {
                        $legacy->whereDoesntHave('batches')
                            ->whereNotNull('expiration_date')
                            ->whereDate('expiration_date', '>=', $today)
                            ->whereDate('expiration_date', '<=', $alertCutoff);
                    });
                });
            }, function ($q) use ($today, $alertCutoff) {
                $q->whereNotNull('expiration_date')
                  ->whereDate('expiration_date', '>=', $today)
                  ->whereDate('expiration_date', '<=', $alertCutoff);
            })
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
            'expirationAlertDays',
            'criticalStockList',
            'expiringSoonList',
            'suppliers',
            'actionQueue'
        ));
    }
}
