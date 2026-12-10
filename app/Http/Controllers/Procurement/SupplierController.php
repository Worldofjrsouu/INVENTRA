<?php

namespace App\Http\Controllers\Procurement;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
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
     * Show the create supplier form.
     */
    public function create()
    {
        return view('procurement.suppliers.create');
    }

    /**
     * Store a new supplier record.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'supplier_name'  => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'phone_number'   => 'nullable|string|max:20',
            'email'          => 'nullable|email|max:255',
            'address'        => 'nullable|string|max:255',
        ]);

        Supplier::create($validated);

        return redirect()
            ->route('procurement.suppliers.index')
            ->with('success', 'Supplier added successfully!');
    }

    /**
     * Display supplier details along with linked products and replenishment needs.
     */
    public function show(Supplier $supplier)
    {
        $products = $supplier->products()
            ->with('category')
            ->orderBy('stock_quantity', 'asc')
            ->get();

        $lowStockCount = $products->filter(function ($p) {
            return $p->stock_quantity <= 0 || $p->stock_quantity <= $p->low_stock_threshold;
        })->count();

        return view('procurement.suppliers.show', compact('supplier', 'products', 'lowStockCount'));
    }

    /**
     * Show the edit supplier form.
     */
    public function edit(Supplier $supplier)
    {
        return view('procurement.suppliers.edit', compact('supplier'));
    }

    /**
     * Update an existing supplier record.
     */
    public function update(Request $request, Supplier $supplier)
    {
        $validated = $request->validate([
            'supplier_name'  => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'phone_number'   => 'nullable|string|max:20',
            'email'          => 'nullable|email|max:255',
            'address'        => 'nullable|string|max:255',
        ]);

        $supplier->update($validated);

        return redirect()
            ->route('procurement.suppliers.index')
            ->with('success', 'Supplier updated successfully!');
    }
}
