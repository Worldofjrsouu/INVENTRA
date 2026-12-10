<?php

namespace App\Http\Controllers\Procurement;

use App\Http\Controllers\Controller;
use App\Models\ReplenishmentRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class ReplenishmentRequestController extends Controller
{
    public function index(Request $request)
    {
        $priorityFilter = trim((string) $request->query('priority', 'all')) ?: 'all';
        $search         = trim((string) $request->query('search', ''));
        $tableReady     = Schema::hasTable('replenishment_requests');

        if (!$tableReady) {
            return view('procurement.replenishment_requests.index', [
                'requests'       => collect(),
                'priorityFilter' => $priorityFilter,
                'search'         => $search,
                'tableReady'     => false,
            ]);
        }

        $requests = ReplenishmentRequest::with(['product.category', 'product.supplier', 'requester', 'reviewer', 'deliveries'])
            ->where('status', ReplenishmentRequest::STATUS_APPROVED)
            ->when($priorityFilter !== 'all', fn ($q) => $q->where('priority', $priorityFilter))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('reason', 'like', "%{$search}%")
                        ->orWhere('decision_notes', 'like', "%{$search}%")
                        ->orWhereHas('product', fn ($p) => $p->withTrashed()->where('product_name', 'like', "%{$search}%"));
                });
            })
            ->orderByRaw("CASE WHEN priority = 'urgent' THEN 0 WHEN priority = 'high' THEN 1 WHEN priority = 'normal' THEN 2 ELSE 3 END")
            ->latest('reviewed_at')
            ->paginate(12)
            ->withQueryString();

        return view('procurement.replenishment_requests.index', compact(
            'requests',
            'priorityFilter',
            'search',
            'tableReady'
        ));
    }

    public function show(ReplenishmentRequest $replenishmentRequest)
    {
        abort_unless(
            $replenishmentRequest->isApproved(),
            403,
            'Procurement Officers may only access Admin-approved replenishment requests.'
        );

        $replenishmentRequest->load([
            'product.category',
            'product.supplier',
            'requester',
            'reviewer',
            'deliveries.supplier',
            'deliveries.receiver',
        ]);

        return view('procurement.replenishment_requests.show', compact('replenishmentRequest'));
    }
}
