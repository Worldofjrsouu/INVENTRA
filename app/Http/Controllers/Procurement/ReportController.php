<?php

namespace App\Http\Controllers\Procurement;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Services\InventoryService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /**
     * Read-only inventory, replenishment, expiration, and supplier distribution reports.
     */
    public function index(Request $request, InventoryService $inventoryService)
    {
        $validated = $request->validate([
            'category' => ['nullable', 'string', 'max:255'],
            'search'   => ['nullable', 'string', 'max:255'],
        ]);

        $selectedCategory  = trim((string) ($validated['category'] ?? 'all')) ?: 'all';
        $search            = trim((string) ($validated['search'] ?? ''));
        $hasCategoryFilter = $selectedCategory !== 'all' && $selectedCategory !== '';

        $products = $this->buildFilteredProductQuery($selectedCategory, $search)
            ->orderBy('stock_quantity', 'asc')
            ->orderBy('product_name', 'asc')
            ->paginate(15)
            ->withQueryString();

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

        $categoryBreakdown = Product::leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->when($hasCategoryFilter, fn (Builder $q) => $q->where('categories.name', $selectedCategory))
            ->selectRaw("COALESCE(categories.name, 'Uncategorized') as category, COUNT(products.id) as count, SUM(products.stock_quantity) as total_units, SUM(products.stock_quantity * products.purchase_price) as total_value")
            ->groupBy('categories.id', 'categories.name')
            ->orderBy('total_units', 'desc')
            ->get();

        $supplierBreakdown = Product::leftJoin('suppliers', 'products.supplier_id', '=', 'suppliers.id')
            ->when($hasCategoryFilter, fn (Builder $q) => $q->whereHas('category', fn (Builder $catQ) => $catQ->where('name', $selectedCategory)))
            ->selectRaw("products.supplier_id, COALESCE(suppliers.supplier_name, 'Unassigned / Direct') as supplier, COUNT(products.id) as count, SUM(products.stock_quantity) as total_units")
            ->groupBy('products.supplier_id', 'suppliers.supplier_name')
            ->orderBy('total_units', 'desc')
            ->get();

        $replenishmentList = Product::with(['supplier', 'category'])
            ->when($hasCategoryFilter, fn (Builder $q) => $q->whereHas('category', fn (Builder $catQ) => $catQ->where('name', $selectedCategory)))
            ->where(function ($q) {
                $q->where('stock_quantity', '<=', 0)
                  ->orWhereColumn('stock_quantity', '<=', 'low_stock_threshold');
            })
            ->orderBy('stock_quantity', 'asc')
            ->get();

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

        $allCategories = Category::orderBy('name')->pluck('name');

        return view('procurement.reports.index', compact(
            'products',
            'selectedCategory',
            'search',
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
            'shelfLifeAlerts'
        ));
    }

    /**
     * Formula-injection-safe CSV export of the filtered inventory/replenishment report.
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
        $filename = 'procurement-inventory-report-' . now()->format('Y-m-d_His') . '.csv';

        return response()->streamDownload(function () use ($products, $today) {
            $handle = fopen('php://output', 'w');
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

    private function buildFilteredProductQuery(string $selectedCategory, string $search): Builder
    {
        return Product::with(['supplier', 'category'])
            ->when($selectedCategory !== 'all' && $selectedCategory !== '', function (Builder $query) use ($selectedCategory) {
                $query->whereHas('category', fn (Builder $q) => $q->where('name', $selectedCategory));
            })
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->where(function (Builder $q) use ($search) {
                    $q->where('product_name', 'like', "%{$search}%")
                      ->orWhere('brand', 'like', "%{$search}%")
                      ->orWhereHas('category', fn (Builder $catQ) => $catQ->where('name', 'like', "%{$search}%"))
                      ->orWhereHas('supplier', fn (Builder $supQ) => $supQ->where('supplier_name', 'like', "%{$search}%"));
                });
            });
    }

    private function sanitizeCsvCell(?string $value): string
    {
        $str = (string) ($value ?? '');
        if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str)) {
            return "'" . $str;
        }
        return $str;
    }
}
