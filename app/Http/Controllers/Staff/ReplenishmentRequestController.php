<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ReplenishmentRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class ReplenishmentRequestController extends Controller
{
    public function index(Request $request)
    {
        $statusFilter = trim((string) $request->query('status', 'all')) ?: 'all';
        $priorityFilter = trim((string) $request->query('priority', 'all')) ?: 'all';
        $tableReady = Schema::hasTable('replenishment_requests');

        if (!$tableReady) {
            return view('staff.replenishment_requests.index', [
                'requests'       => collect(),
                'statusFilter'   => $statusFilter,
                'priorityFilter' => $priorityFilter,
                'stats'          => [
                    'pending_procurement' => 0,
                    'pending_admin'       => 0,
                    'pending'             => 0,
                    'approved'            => 0,
                    'rejected'            => 0,
                ],
                'tableReady'     => false,
            ]);
        }

        $userId = (int) Auth::id();

        $requests = ReplenishmentRequest::with(['product.category', 'proposedSupplier', 'preparer', 'reviewer', 'deliveries'])
            ->where('requested_by', $userId)
            ->when($statusFilter === 'pending', fn ($q) => $q->whereIn('status', [
                ReplenishmentRequest::STATUS_PENDING_PROCUREMENT,
                ReplenishmentRequest::STATUS_PENDING_ADMIN,
                ReplenishmentRequest::STATUS_PENDING,
            ]))
            ->when($statusFilter === 'pending_admin', fn ($q) => $q->whereIn('status', ReplenishmentRequest::ADMIN_REVIEWABLE_STATUSES))
            ->when(
                in_array($statusFilter, [
                    ReplenishmentRequest::STATUS_PENDING_PROCUREMENT,
                    ReplenishmentRequest::STATUS_APPROVED,
                    ReplenishmentRequest::STATUS_REJECTED,
                ], true),
                fn ($q) => $q->where('status', $statusFilter)
            )
            ->when($priorityFilter !== 'all', fn ($q) => $q->where('priority', $priorityFilter))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $pendingProcurement = ReplenishmentRequest::where('requested_by', $userId)
            ->where('status', ReplenishmentRequest::STATUS_PENDING_PROCUREMENT)
            ->count();
        $pendingAdmin = ReplenishmentRequest::where('requested_by', $userId)
            ->whereIn('status', ReplenishmentRequest::ADMIN_REVIEWABLE_STATUSES)
            ->count();

        $stats = [
            'pending_procurement' => $pendingProcurement,
            'pending_admin'       => $pendingAdmin,
            'pending'             => $pendingProcurement + $pendingAdmin,
            'approved'            => ReplenishmentRequest::where('requested_by', $userId)->where('status', ReplenishmentRequest::STATUS_APPROVED)->count(),
            'rejected'            => ReplenishmentRequest::where('requested_by', $userId)->where('status', ReplenishmentRequest::STATUS_REJECTED)->count(),
        ];

        return view('staff.replenishment_requests.index', compact(
            'requests',
            'statusFilter',
            'priorityFilter',
            'stats',
            'tableReady'
        ));
    }

    public function create(Request $request)
    {
        $products = Product::with(['category', 'supplier'])
            ->orderBy('product_name')
            ->get();

        $selectedProductId = $request->query('product_id');

        return view('staff.replenishment_requests.create', compact('products', 'selectedProductId'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'id')->whereNull('deleted_at'),
            ],
            'quantity' => ['required', 'integer', 'min:1'],
            'priority' => ['required', 'string', Rule::in(ReplenishmentRequest::PRIORITIES)],
            'reason'   => ['required', 'string', 'max:1000'],
        ], [
            'product_id.exists' => 'Selected supplement product is invalid or has been archived.',
        ]);

        $created = ReplenishmentRequest::create([
            'product_id'   => (int) $validated['product_id'],
            'requested_by' => (int) Auth::id(),
            'quantity'     => (int) $validated['quantity'],
            'priority'     => $validated['priority'],
            'reason'       => trim($validated['reason']),
            'status'       => ReplenishmentRequest::STATUS_PENDING_PROCUREMENT,
        ]);

        return redirect()
            ->route('staff.replenishment-requests.show', $created)
            ->with('success', "Replenishment request #{$created->id} submitted for Procurement review.");
    }

    public function show(ReplenishmentRequest $replenishmentRequest)
    {
        abort_unless((int) $replenishmentRequest->requested_by === (int) Auth::id(), 403, 'You may only view your own replenishment requests.');

        $replenishmentRequest->load(['product.category', 'product.supplier', 'proposedSupplier', 'preparer', 'reviewer', 'deliveries.supplier']);

        return view('staff.replenishment_requests.show', compact('replenishmentRequest'));
    }
}
