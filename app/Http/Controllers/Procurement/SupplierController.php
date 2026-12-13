<?php

namespace App\Http\Controllers\Procurement;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use App\Services\SupplierProfileService;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    /**
     * Display active suppliers for procurement coordination.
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
     * Direct supplier creation is restricted to Administrators.
     */
    public function create()
    {
        abort(403, 'Procurement Officers cannot directly create official supplier records. Please submit a Supplier Recommendation for Admin review.');
    }

    /**
     * Direct supplier creation is restricted to Administrators.
     */
    public function store(Request $request)
    {
        abort(403, 'Procurement Officers cannot directly create official supplier records. Please submit a Supplier Recommendation for Admin review.');
    }

    /**
     * Display supplier profile along with linked products, deliveries, replenishment, and activity history.
     */
    public function show(Request $request, Supplier $supplier, SupplierProfileService $profileService)
    {
        $profile = $profileService->build($supplier, $request, 'procurement');

        return view('procurement.suppliers.show', array_merge(['supplier' => $supplier], $profile));
    }

    /**
     * Show the edit supplier form.
     */
    public function edit(Supplier $supplier)
    {
        return view('procurement.suppliers.edit', compact('supplier'));
    }

    /**
     * Update only permitted supplier contact and coordination fields.
     * Supplier identity (supplier_name) and lifecycle remain Admin-only.
     */
    public function update(Request $request, Supplier $supplier)
    {
        $validated = $request->validate([
            'contact_person' => 'nullable|string|max:255',
            'phone_number'   => 'nullable|string|max:20',
            'email'          => 'nullable|email|max:255',
            'address'        => 'nullable|string|max:255',
        ]);

        $supplier->update([
            'contact_person' => $validated['contact_person'] ?? null,
            'phone_number'   => $validated['phone_number'] ?? null,
            'email'          => $validated['email'] ?? null,
            'address'        => $validated['address'] ?? null,
        ]);

        return redirect()
            ->route('procurement.suppliers.index')
            ->with('success', 'Supplier contact details updated successfully!');
    }
}
