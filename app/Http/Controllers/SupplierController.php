<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Models\SupplierRecommendation;
use App\Services\SupplierProfileService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class SupplierController extends Controller
{
    /**
     * Display all suppliers.
     */
    public function index(Request $request)
    {
        $tab = $request->query('tab') === 'archived' ? 'archived' : 'active';

        $suppliers = ($tab === 'archived' ? Supplier::onlyTrashed() : Supplier::query())
            ->latest()
            ->get();

        $archivedCount = Supplier::onlyTrashed()->count();
        $pendingRecommendationsCount = Schema::hasTable('supplier_recommendations')
            ? SupplierRecommendation::where('status', SupplierRecommendation::STATUS_PENDING)->count()
            : 0;

        return view('suppliers.index', compact('suppliers', 'tab', 'archivedCount', 'pendingRecommendationsCount'));
    }

    /**
     * Show the Add Supplier form.
     */
    public function create()
    {
        return view('suppliers.create');
    }

    /**
     * Save a new supplier.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'supplier_name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'phone_number' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:255',
        ]);

        if (SupplierRecommendation::findExistingSupplierByName($validated['supplier_name'])) {
            return back()
                ->withInput()
                ->withErrors([
                    'supplier_name' => 'A supplier with this name already exists (active or archived).',
                ]);
        }

        Supplier::create($validated);

        return redirect()->route('suppliers.index')
            ->with('success', 'Supplier added successfully!');
    }

    /**
     * Display the specified supplier profile (supports both active and archived suppliers for Admin).
     */
    public function show(Request $request, string $id, SupplierProfileService $profileService)
    {
        $supplier = Supplier::withTrashed()->findOrFail($id);
        $profile  = $profileService->build($supplier, $request, 'admin');

        return view('suppliers.show', array_merge(['supplier' => $supplier], $profile));
    }

    /**
     * Show the edit form.
     */
    public function edit(string $id)
    {
        $supplier = Supplier::findOrFail($id);

        return view('suppliers.edit', compact('supplier'));
    }

    /**
     * Update the supplier.
     */
    public function update(Request $request, string $id)
    {
        $supplier = Supplier::findOrFail($id);

        $validated = $request->validate([
            'supplier_name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'phone_number' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:255',
        ]);

        $supplier->update($validated);

        return redirect()->route('suppliers.index')
            ->with('success', 'Supplier updated successfully!');
    }

    /**
     * Delete the supplier.
     */
    public function destroy(string $id)
    {
        $supplier = Supplier::findOrFail($id);
        $name = $supplier->supplier_name;

        $hasDeliveries = Schema::hasTable('supplier_deliveries') && $supplier->supplierDeliveries()->exists();

        if ($supplier->products()->withTrashed()->exists() || $supplier->inventoryTransactions()->exists() || $hasDeliveries) {
            $supplier->delete();

            return redirect()->route('suppliers.index')
                ->with('success', "Supplier \"{$name}\" is linked to existing products, inventory history, or supplier delivery records and was archived instead of permanently deleted.");
        }

        $supplier->forceDelete();

        return redirect()->route('suppliers.index')
            ->with('success', "Supplier \"{$name}\" permanently deleted.");
    }

    /**
     * Restore an archived supplier.
     */
    public function restore(int $id)
    {
        $supplier = Supplier::onlyTrashed()->findOrFail($id);
        $supplier->restore();

        return redirect()->route('suppliers.index')
            ->with('success', "Supplier \"{$supplier->supplier_name}\" restored successfully.");
    }
}
