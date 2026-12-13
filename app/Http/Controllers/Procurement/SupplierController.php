<?php

namespace App\Http\Controllers\Procurement;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use App\Services\SupplierProfileService;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    /**
     * Display active registered suppliers (read-only) for procurement coordination.
     */
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));

        $suppliers = Supplier::query()
            ->withCount([
                'products',
                'products as low_stock_products_count' => function ($q) {
                    $q->where('stock_quantity', '<=', 0)
                      ->orWhereColumn('stock_quantity', '<=', 'low_stock_threshold');
                },
            ])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('supplier_name', 'like', "%{$search}%")
                      ->orWhere('contact_person', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%")
                      ->orWhere('phone_number', 'like', "%{$search}%");
                });
            })
            ->orderBy('supplier_name')
            ->paginate(12)
            ->withQueryString();

        return view('procurement.suppliers.index', compact('suppliers', 'search'));
    }

    /**
     * Display read-only supplier profile along with linked products, deliveries, replenishment, and activity history.
     */
    public function show(Request $request, Supplier $supplier, SupplierProfileService $profileService)
    {
        $profile = $profileService->build($supplier, $request, 'procurement');

        return view('procurement.suppliers.show', array_merge(['supplier' => $supplier], $profile));
    }
}
