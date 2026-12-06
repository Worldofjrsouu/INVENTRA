<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    /**
     * Display the supplier list for staff.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');

        $suppliers = Supplier::query()
            ->when($search, function ($query, $search) {
                $query->where('supplier_name', 'like', '%' . $search . '%')
                      ->orWhere('contact_person', 'like', '%' . $search . '%');
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('staff.suppliers.index', compact('suppliers', 'search'));
    }

    /**
     * Display supplier details.
     */
    public function show(Supplier $supplier)
    {
        return view('staff.suppliers.show', compact('supplier'));
    }
}
