<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use App\Services\SupplierProfileService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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
     * Display supplier profile and read-only activity for Inventory Staff.
     */
    public function show(Request $request, Supplier $supplier, SupplierProfileService $profileService)
    {
        $profile = $profileService->build($supplier, $request, 'staff', (int) Auth::id());

        return view('staff.suppliers.show', array_merge(['supplier' => $supplier], $profile));
    }
}
