<?php

namespace App\Http\Controllers\Procurement;

use App\Http\Controllers\Controller;
use App\Models\SupplierRecommendation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class SupplierRecommendationController extends Controller
{
    public function index(Request $request)
    {
        $tableReady = Schema::hasTable('supplier_recommendations');
        $statusFilter = $request->query('status', 'all');

        if (!$tableReady) {
            return view('procurement.supplier_recommendations.index', [
                'tableReady'      => false,
                'recommendations' => collect(),
                'statusFilter'    => $statusFilter,
                'stats'           => ['pending' => 0, 'approved' => 0, 'rejected' => 0],
            ]);
        }

        $baseQuery = SupplierRecommendation::where('recommended_by', Auth::id());

        $stats = [
            'pending'  => (clone $baseQuery)->where('status', SupplierRecommendation::STATUS_PENDING)->count(),
            'approved' => (clone $baseQuery)->where('status', SupplierRecommendation::STATUS_APPROVED)->count(),
            'rejected' => (clone $baseQuery)->where('status', SupplierRecommendation::STATUS_REJECTED)->count(),
        ];

        $recommendations = SupplierRecommendation::with(['reviewer', 'approvedSupplier'])
            ->where('recommended_by', Auth::id())
            ->when(
                in_array($statusFilter, [
                    SupplierRecommendation::STATUS_PENDING,
                    SupplierRecommendation::STATUS_APPROVED,
                    SupplierRecommendation::STATUS_REJECTED,
                ], true),
                fn ($q) => $q->where('status', $statusFilter)
            )
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('procurement.supplier_recommendations.index', compact(
            'tableReady',
            'recommendations',
            'statusFilter',
            'stats'
        ));
    }

    public function create()
    {
        return view('procurement.supplier_recommendations.create');
    }

    public function store(Request $request)
    {
        if (!Schema::hasTable('supplier_recommendations')) {
            return back()
                ->withInput()
                ->withErrors(['supplier_name' => 'Supplier recommendations table is not yet migrated in this environment.']);
        }

        $validated = $request->validate([
            'supplier_name'  => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'phone_number'   => 'nullable|string|max:20',
            'email'          => 'nullable|email|max:255',
            'address'        => 'nullable|string|max:255',
            'reason'         => 'required|string|min:5|max:1500',
        ]);

        $normalizedName = mb_strtolower(trim($validated['supplier_name']));

        if (SupplierRecommendation::findExistingSupplierByName($validated['supplier_name'])) {
            return back()
                ->withInput()
                ->withErrors([
                    'supplier_name' => 'An official supplier with this name already exists (active or archived). Duplicate supplier records are not permitted.',
                ]);
        }

        $pendingDuplicate = SupplierRecommendation::where('status', SupplierRecommendation::STATUS_PENDING)
            ->whereRaw('LOWER(TRIM(supplier_name)) = ?', [$normalizedName])
            ->exists();

        if ($pendingDuplicate) {
            return back()
                ->withInput()
                ->withErrors([
                    'supplier_name' => 'A pending recommendation for this supplier is already awaiting Admin review.',
                ]);
        }

        SupplierRecommendation::create([
            'supplier_name'  => trim($validated['supplier_name']),
            'contact_person' => isset($validated['contact_person']) ? trim($validated['contact_person']) : null,
            'phone_number'   => isset($validated['phone_number']) ? trim($validated['phone_number']) : null,
            'email'          => isset($validated['email']) ? trim($validated['email']) : null,
            'address'        => isset($validated['address']) ? trim($validated['address']) : null,
            'reason'         => trim($validated['reason']),
            'status'         => SupplierRecommendation::STATUS_PENDING,
            'recommended_by' => Auth::id(),
        ]);

        return redirect()
            ->route('procurement.supplier-recommendations.index')
            ->with('success', 'Supplier recommendation submitted for Admin review.');
    }
}
