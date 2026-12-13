<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Services\InventoryService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request, InventoryService $inventoryService)
    {
        $validated = $request->validate([
            'category'    => ['nullable', 'string', 'max:255'],
            'search'      => ['nullable', 'string', 'max:255'],
            'date_preset' => ['nullable', 'in:all,today,last_7_days,last_30_days,this_month,custom'],
            'start_date'  => ['nullable', 'date'],
            'end_date'    => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $selectedCategory = trim((string) ($validated['category'] ?? 'all')) ?: 'all';
        $search           = trim((string) ($validated['search'] ?? ''));
        $rawStartDate     = $validated['start_date'] ?? null;
        $rawEndDate       = $validated['end_date'] ?? null;
        $datePreset       = $validated['date_preset'] ?? ((!empty($rawStartDate) || !empty($rawEndDate)) ? 'custom' : 'all');

        [$effectiveStartDate, $effectiveEndDate, $datePresetLabel] = $this->resolveDateRange($datePreset, $rawStartDate, $rawEndDate);
        $startDate = $datePreset === 'custom' ? $rawStartDate : null;
        $endDate   = $datePreset === 'custom' ? $rawEndDate : null;

        $products = $this->buildFilteredProductQuery($selectedCategory, $search)
            ->orderBy('product_name')
            ->paginate(15)
            ->withQueryString();

        // Core Management Metrics via centralized InventoryService (scoped when a category is selected)
        $hasCategoryFilter = $selectedCategory !== 'all' && $selectedCategory !== '';
        $metrics = $inventoryService->getMetrics($hasCategoryFilter ? $selectedCategory : null);

        $totalProducts       = $metrics['totalProducts'];
        $totalStockUnits     = $metrics['totalStockUnits'];
        $totalSuppliers      = $metrics['totalSuppliers'];
        $totalInventoryCost  = $metrics['totalCostValue'];
        $inStockCount        = $metrics['inStockCount'];
        $lowStockCount       = $metrics['lowStockCount'];
        $outOfStockCount     = $metrics['outOfStockCount'];
        $expiredCount        = $metrics['expiredCount'];
        $expiringSoonCount   = $metrics['expiringSoonCount'];
        $expirationAlertDays = $metrics['expirationAlertDays'];

        // Category Breakdown
        $categoryBreakdown = Product::leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->when($hasCategoryFilter, fn (Builder $q) => $q->where('categories.name', $selectedCategory))
            ->selectRaw("COALESCE(categories.name, 'Uncategorized') as category, COUNT(products.id) as count, SUM(products.stock_quantity) as total_units, SUM(products.stock_quantity * products.purchase_price) as total_value")
            ->groupBy('categories.id', 'categories.name')
            ->orderBy('total_units', 'desc')
            ->get();

        // Supplier Distribution (uses leftJoin so unassigned supplier products are not dropped)
        $supplierBreakdown = Product::leftJoin('suppliers', 'products.supplier_id', '=', 'suppliers.id')
            ->when($hasCategoryFilter, fn (Builder $q) => $q->whereHas('category', fn (Builder $catQ) => $catQ->where('name', $selectedCategory)))
            ->selectRaw("products.supplier_id, COALESCE(suppliers.supplier_name, 'Unassigned / Direct') as supplier_name, COALESCE(suppliers.supplier_name, 'Unassigned / Direct') as supplier, COUNT(products.id) as count, SUM(products.stock_quantity) as total_units")
            ->groupBy('products.supplier_id', 'suppliers.supplier_name')
            ->orderBy('total_units', 'desc')
            ->get();

        // Critical Stock Replenishment List (Out of stock or low stock supplements)
        $replenishmentList = Product::with(['supplier', 'category'])
            ->when($hasCategoryFilter, fn (Builder $q) => $q->whereHas('category', fn (Builder $catQ) => $catQ->where('name', $selectedCategory)))
            ->where(function ($q) {
                $q->where('stock_quantity', '<=', 0)
                  ->orWhereColumn('stock_quantity', '<=', 'low_stock_threshold');
            })
            ->orderBy('stock_quantity', 'asc')
            ->get();

        // Shelf-Life & Expiration Monitoring (Batch-aware: expiring within configured alert days or expired, strictly for on-hand stock > 0)
        $alertCutoff = Carbon::today()->addDays($expirationAlertDays)->toDateString();
        $hasBatches = \Illuminate\Support\Facades\Schema::hasTable('product_batches');

        $shelfLifeAlerts = Product::with(['supplier', 'category'])
            ->when($hasCategoryFilter, fn (Builder $q) => $q->whereHas('category', fn (Builder $catQ) => $catQ->where('name', $selectedCategory)))
            ->where('stock_quantity', '>', 0)
            ->when($hasBatches, function ($q) use ($alertCutoff) {
                $q->where(function ($sub) use ($alertCutoff) {
                    $sub->whereHas('batches', function ($b) use ($alertCutoff) {
                        $b->where('quantity_remaining', '>', 0)
                          ->whereNotNull('expiration_date')
                          ->whereDate('expiration_date', '<=', $alertCutoff);
                    })->orWhere(function ($legacy) use ($alertCutoff) {
                        $legacy->whereDoesntHave('batches')
                            ->whereNotNull('expiration_date')
                            ->whereDate('expiration_date', '<=', $alertCutoff);
                    });
                });
            }, function ($q) use ($alertCutoff) {
                $q->whereNotNull('expiration_date')
                  ->whereDate('expiration_date', '<=', $alertCutoff);
            })
            ->orderBy('expiration_date', 'asc')
            ->get();

        // Stock-In & Stock-Out Movement Summary (filtered by preset or custom date range)
        $txBaseQuery = InventoryTransaction::query()
            ->when($effectiveStartDate, fn (Builder $q) => $q->whereDate('created_at', '>=', $effectiveStartDate))
            ->when($effectiveEndDate, fn (Builder $q) => $q->whereDate('created_at', '<=', $effectiveEndDate));

        $stockInCount       = (int) (clone $txBaseQuery)->where('transaction_type', 'stock_in')->count();
        $stockInTotalUnits  = (int) (clone $txBaseQuery)->where('transaction_type', 'stock_in')->sum('quantity');
        $stockOutCount      = (int) (clone $txBaseQuery)->where('transaction_type', 'stock_out')->count();
        $stockOutTotalUnits = (int) (clone $txBaseQuery)->where('transaction_type', 'stock_out')->sum('quantity');
        $adjustmentCount    = (int) (clone $txBaseQuery)->where('transaction_type', 'adjustment')->count();

        $stockMovements = (clone $txBaseQuery)
            ->with(['product', 'user', 'supplier'])
            ->latest()
            ->take(25)
            ->get();

        $allCategories = Category::orderBy('name')->pluck('name');

        return view('reports.index', compact(
            'products',
            'selectedCategory',
            'search',
            'datePreset',
            'datePresetLabel',
            'startDate',
            'endDate',
            'allCategories',
            'totalProducts',
            'totalStockUnits',
            'totalSuppliers',
            'totalInventoryCost',
            'inStockCount',
            'lowStockCount',
            'outOfStockCount',
            'expiredCount',
            'expiringSoonCount',
            'expirationAlertDays',
            'categoryBreakdown',
            'supplierBreakdown',
            'replenishmentList',
            'shelfLifeAlerts',
            'stockInCount',
            'stockInTotalUnits',
            'stockOutCount',
            'stockOutTotalUnits',
            'adjustmentCount',
            'stockMovements'
        ));
    }

    /**
     * Export the filtered Full Supplement Inventory List to CSV.
     */
    public function export(Request $request): StreamedResponse
    {
        $validated = $request->validate([
            'category' => ['nullable', 'string', 'max:255'],
            'search'   => ['nullable', 'string', 'max:255'],
        ]);

        $selectedCategory = trim((string) ($validated['category'] ?? 'all')) ?: 'all';
        $search           = trim((string) ($validated['search'] ?? ''));

        $products = $this->buildFilteredProductQuery($selectedCategory, $search)
            ->orderBy('product_name')
            ->get();

        $today    = Carbon::today()->toDateString();
        $filename = 'supplement-inventory-report-' . now()->format('Y-m-d_His') . '.csv';

        return response()->streamDownload(function () use ($products, $today) {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM for proper Excel handling of currency/special characters
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'ID',
                'Product Name',
                'Brand',
                'Category',
                'Supplier',
                'Stock Quantity',
                'Low Stock Threshold',
                'Purchase Price',
                'Expiration Date',
                'Stock Status',
            ]);

            foreach ($products as $product) {
                $isExpired = $product->stock_quantity > 0
                    && !empty($product->expiration_date)
                    && $product->expiration_date < $today;

                if ($product->stock_quantity <= 0) {
                    $status = 'Out of Stock';
                } elseif ($product->stock_quantity <= $product->low_stock_threshold) {
                    $status = 'Low Stock';
                } else {
                    $status = 'In Stock';
                }

                if ($isExpired) {
                    $status .= ' (Expired)';
                }

                fputcsv($handle, [
                    $product->id,
                    $this->sanitizeCsvCell($product->product_name),
                    $this->sanitizeCsvCell($product->brand ?? 'N/A'),
                    $this->sanitizeCsvCell($product->category?->name ?? 'Uncategorized'),
                    $this->sanitizeCsvCell($product->supplier?->supplier_name ?? 'Unassigned'),
                    $product->stock_quantity,
                    $product->low_stock_threshold,
                    number_format((float) $product->purchase_price, 2, '.', ''),
                    $product->expiration_date ?? 'N/A',
                    $status,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Build the filtered product query shared between index() and export().
     */
    private function buildFilteredProductQuery(string $selectedCategory, string $search): Builder
    {
        return Product::with(['supplier', 'category'])
            ->when($selectedCategory !== 'all' && $selectedCategory !== '', function (Builder $query) use ($selectedCategory) {
                $query->whereHas('category', function (Builder $q) use ($selectedCategory) {
                    $q->where('name', $selectedCategory);
                });
            })
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->where(function (Builder $q) use ($search) {
                    $q->where('product_name', 'like', "%{$search}%")
                      ->orWhere('brand', 'like', "%{$search}%")
                      ->orWhereHas('category', function (Builder $catQ) use ($search) {
                          $catQ->where('name', 'like', "%{$search}%");
                      })
                      ->orWhereHas('supplier', function (Builder $supQ) use ($search) {
                          $supQ->where('supplier_name', 'like', "%{$search}%");
                      });
                });
            });
    }

    /**
     * Resolve effective [startDate, endDate, label] for a Stock Movement date preset.
     *
     * @return array{0: ?string, 1: ?string, 2: string}
     */
    private function resolveDateRange(string $preset, ?string $customStart, ?string $customEnd): array
    {
        $today = Carbon::today();

        return match ($preset) {
            'today' => [
                $today->toDateString(),
                $today->toDateString(),
                'Today (' . $today->format('M d, Y') . ')',
            ],
            'last_7_days' => [
                $today->copy()->subDays(6)->toDateString(),
                $today->toDateString(),
                'Last 7 Days',
            ],
            'last_30_days' => [
                $today->copy()->subDays(29)->toDateString(),
                $today->toDateString(),
                'Last 30 Days',
            ],
            'this_month' => [
                $today->copy()->startOfMonth()->toDateString(),
                $today->toDateString(),
                'This Month (' . $today->format('M Y') . ')',
            ],
            'custom' => [
                $customStart,
                $customEnd,
                ($customStart || $customEnd)
                    ? (($customStart ?: 'Start') . ' to ' . ($customEnd ?: 'Today'))
                    : 'Custom Range',
            ],
            default => [
                null,
                null,
                'All Time (Latest 25)',
            ],
        };
    }

    /**
     * Neutralize spreadsheet formula injection on string CSV cells.
     */
    private function sanitizeCsvCell(?string $value): string
    {
        $str = (string) ($value ?? '');
        if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str)) {
            return "'" . $str;
        }
        return $str;
    }
}
