<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Models\SupplierRecommendation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class AdminSupplierRecommendationController extends Controller
{
    public function index(Request $request)
    {
        $tableReady = Schema::hasTable('supplier_recommendations');
        $statusFilter = $request->query('status', 'pending');

        if (!$tableReady) {
            return view('admin.supplier_recommendations.index', [
                'tableReady'      => false,
                'recommendations' => collect(),
                'statusFilter'    => $statusFilter,
                'stats'           => ['pending' => 0, 'approved' => 0, 'rejected' => 0],
            ]);
        }

        $stats = [
            'pending'  => SupplierRecommendation::where('status', SupplierRecommendation::STATUS_PENDING)->count(),
            'approved' => SupplierRecommendation::where('status', SupplierRecommendation::STATUS_APPROVED)->count(),
            'rejected' => SupplierRecommendation::where('status', SupplierRecommendation::STATUS_REJECTED)->count(),
        ];

        $recommendations = SupplierRecommendation::with(['recommender', 'reviewer', 'approvedSupplier'])
            ->when(
                in_array($statusFilter, [
                    SupplierRecommendation::STATUS_PENDING,
                    SupplierRecommendation::STATUS_APPROVED,
                    SupplierRecommendation::STATUS_REJECTED,
                ], true),
                fn ($q) => $q->where('status', $statusFilter)
            )
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.supplier_recommendations.index', compact(
            'tableReady',
            'recommendations',
            'statusFilter',
            'stats'
        ));
    }

    public function show(SupplierRecommendation $supplierRecommendation)
    {
        $supplierRecommendation->load(['recommender', 'reviewer', 'approvedSupplier']);
        $existingDuplicate = SupplierRecommendation::findExistingSupplierByName($supplierRecommendation->supplier_name);

        return view('admin.supplier_recommendations.show', compact('supplierRecommendation', 'existingDuplicate'));
    }

    public function approve(Request $request, SupplierRecommendation $supplierRecommendation)
    {
        $validated = $request->validate([
            'review_notes' => 'nullable|string|max:1000',
        ]);

        try {
            $createdSupplier = DB::transaction(function () use ($supplierRecommendation, $validated) {
                $locked = SupplierRecommendation::where('id', $supplierRecommendation->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (!$locked->isPending()) {
                    throw ValidationException::withMessages([
                        'status' => 'This supplier recommendation has already been reviewed.',
                    ]);
                }

                if (SupplierRecommendation::findExistingSupplierByName($locked->supplier_name)) {
                    throw ValidationException::withMessages([
                        'supplier_name' => 'An official supplier with this name already exists (active or archived). Duplicate supplier creation is not allowed.',
                    ]);
                }

                $supplier = Supplier::create([
                    'supplier_name'  => $locked->supplier_name,
                    'contact_person' => $locked->contact_person,
                    'phone_number'   => $locked->phone_number,
                    'email'          => $locked->email,
                    'address'        => $locked->address,
                ]);

                $locked->update([
                    'status'               => SupplierRecommendation::STATUS_APPROVED,
                    'reviewed_by'          => Auth::id(),
                    'reviewed_at'          => now(),
                    'review_notes'         => $validated['review_notes'] ?? null,
                    'approved_supplier_id' => $supplier->id,
                ]);

                return $supplier;
            });
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return redirect()
            ->route('admin.supplier-recommendations.show', $supplierRecommendation)
            ->with('success', "Recommendation approved and official supplier \"{$createdSupplier->supplier_name}\" created.");
    }

    public function reject(Request $request, SupplierRecommendation $supplierRecommendation)
    {
        $validated = $request->validate([
            'review_notes' => 'required|string|min:5|max:1000',
        ], [
            'review_notes.required' => 'Please provide a reason for rejecting this supplier recommendation.',
        ]);

        try {
            DB::transaction(function () use ($supplierRecommendation, $validated) {
                $locked = SupplierRecommendation::where('id', $supplierRecommendation->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (!$locked->isPending()) {
                    throw ValidationException::withMessages([
                        'status' => 'This supplier recommendation has already been reviewed.',
                    ]);
                }

                $locked->update([
                    'status'       => SupplierRecommendation::STATUS_REJECTED,
                    'reviewed_by'  => Auth::id(),
                    'reviewed_at'  => now(),
                    'review_notes' => trim($validated['review_notes']),
                ]);
            });
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return redirect()
            ->route('admin.supplier-recommendations.show', $supplierRecommendation)
            ->with('success', 'Supplier recommendation rejected.');
    }
}
