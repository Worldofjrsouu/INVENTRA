<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\Request;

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

        return view('suppliers.index', compact('suppliers', 'tab', 'archivedCount'));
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

        Supplier::create($validated);

        return redirect()->route('suppliers.index')
            ->with('success', 'Supplier added successfully!');
    }

    /**
     * Display the specified supplier.
     */
    public function show(string $id)
    {
        $supplier = Supplier::findOrFail($id);

        return view('suppliers.show', compact('supplier'));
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

        if ($supplier->products()->withTrashed()->exists() || $supplier->inventoryTransactions()->exists()) {
            $supplier->delete();

            return redirect()->route('suppliers.index')
                ->with('success', "Supplier \"{$name}\" is linked to existing products or inventory history and was archived instead of permanently deleted.");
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
