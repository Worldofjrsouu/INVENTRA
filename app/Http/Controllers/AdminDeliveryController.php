<?php

namespace App\Http\Controllers;

use App\Models\SupplierDelivery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class AdminDeliveryController extends Controller
{
    public function index(Request $request)
    {
        $statusFilter      = trim((string) $request->query('status', 'all')) ?: 'all';
        $discrepancyFilter = trim((string) $request->query('discrepancy', 'all')) ?: 'all';
        $search            = trim((string) $request->query('search', ''));
        $tableReady        = Schema::hasTable('supplier_deliveries');
        $hasDiscrepancyCol = $tableReady && Schema::hasColumn('supplier_deliveries', 'discrepancy_status');

        if (!$tableReady) {
            return view('admin.deliveries.index', [
                'deliveries'        => collect(),
                'statusFilter'      => $statusFilter,
                'discrepancyFilter' => $discrepancyFilter,
                'search'            => $search,
                'stats'             => [
                    'pending'            => 0,
                    'in_transit'         => 0,
                    'delayed'            => 0,
                    'partially_received' => 0,
                    'received'           => 0,
                    'open_discrepancies' => 0,
                ],
                'tableReady'        => false,
                'hasDiscrepancyCol' => false,
            ]);
        }

        $relations = ['supplier', 'product', 'creator', 'receiver', 'inventoryTransaction'];
        if (Schema::hasTable('replenishment_requests') && Schema::hasColumn('supplier_deliveries', 'replenishment_request_id')) {
            $relations[] = 'replenishmentRequest';
        }
        if ($hasDiscrepancyCol) {
            $relations[] = 'discrepancyResolver';
        }

        $deliveries = SupplierDelivery::with($relations)
            ->when($statusFilter === 'overdue', fn ($q) => $q->overdue())
            ->when($statusFilter !== 'all' && $statusFilter !== 'overdue', fn ($q) => $q->where('status', $statusFilter))
            ->when($hasDiscrepancyCol && $discrepancyFilter !== 'all', fn ($q) => $q->where('discrepancy_status', $discrepancyFilter))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('supplier_reference', 'like', "%{$search}%")
                        ->orWhere('notes', 'like', "%{$search}%")
                        ->orWhere('discrepancy_notes', 'like', "%{$search}%")
                        ->orWhereHas('supplier', fn ($s) => $s->where('supplier_name', 'like', "%{$search}%"))
                        ->orWhereHas('product', fn ($p) => $p->where('product_name', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'pending'            => SupplierDelivery::where('status', SupplierDelivery::STATUS_PENDING)->count(),
            'in_transit'         => SupplierDelivery::where('status', SupplierDelivery::STATUS_IN_TRANSIT)->count(),
            'delayed'            => SupplierDelivery::where('status', SupplierDelivery::STATUS_DELAYED)->count(),
            'partially_received' => SupplierDelivery::where('status', SupplierDelivery::STATUS_PARTIALLY_RECEIVED)->count(),
            'received'           => SupplierDelivery::where('status', SupplierDelivery::STATUS_RECEIVED)->count(),
            'open_discrepancies' => $hasDiscrepancyCol
                ? SupplierDelivery::where('discrepancy_status', SupplierDelivery::DISCREPANCY_OPEN)->count()
                : 0,
            'overdue'            => SupplierDelivery::overdue()->count(),
        ];

        return view('admin.deliveries.index', compact(
            'deliveries',
            'statusFilter',
            'discrepancyFilter',
            'search',
            'stats',
            'tableReady',
            'hasDiscrepancyCol'
        ));
    }

    /**
     * Admin-only resolution of an escalated supplier delivery discrepancy.
     */
    public function resolveDiscrepancy(Request $request, SupplierDelivery $delivery)
    {
        $validated = $request->validate([
            'discrepancy_resolution_notes' => ['required', 'string', 'max:1000'],
        ], [
            'discrepancy_resolution_notes.required' => 'Resolution notes are required when closing an escalated discrepancy.',
        ]);

        DB::transaction(function () use ($delivery, $validated) {
            /** @var SupplierDelivery $locked */
            $locked = SupplierDelivery::where('id', $delivery->id)->lockForUpdate()->firstOrFail();

            if (!$locked->hasOpenDiscrepancy()) {
                throw ValidationException::withMessages([
                    'discrepancy' => "Delivery #{$locked->id} does not have an open discrepancy awaiting resolution.",
                ]);
            }

            $locked->update([
                'discrepancy_status'           => SupplierDelivery::DISCREPANCY_RESOLVED,
                'discrepancy_resolved_by'      => (int) Auth::id(),
                'discrepancy_resolved_at'      => now(),
                'discrepancy_resolution_notes' => trim($validated['discrepancy_resolution_notes']),
            ]);
        });

        return redirect()
            ->route('admin.deliveries.index')
            ->with('success', "Discrepancy on Delivery #{$delivery->id} has been reviewed and marked Resolved.");
    }
}
