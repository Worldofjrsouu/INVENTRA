<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\SupplierDelivery;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class DeliveryController extends Controller
{
    public function index(Request $request)
    {
        $statusFilter = trim((string) $request->query('status', 'incoming')) ?: 'incoming';
        $tableReady = Schema::hasTable('supplier_deliveries');

        if (!$tableReady) {
            return view('staff.deliveries.index', [
                'deliveries'    => collect(),
                'statusFilter'  => $statusFilter,
                'incomingCount'          => 0,
                'receivedCount'          => 0,
                'partiallyReceivedCount' => 0,
                'overdueCount'           => 0,
                'tableReady'    => false,
            ]);
        }

        $relations = ['supplier', 'product', 'creator', 'receiver', 'inventoryTransaction'];
        if (Schema::hasTable('replenishment_requests') && Schema::hasColumn('supplier_deliveries', 'replenishment_request_id')) {
            $relations[] = 'replenishmentRequest';
        }

        $deliveries = SupplierDelivery::with($relations)
            ->when($statusFilter === 'incoming', fn ($q) => $q->whereIn('status', SupplierDelivery::PROCUREMENT_MUTABLE_STATUSES))
            ->when($statusFilter === 'partially_received', fn ($q) => $q->where('status', SupplierDelivery::STATUS_PARTIALLY_RECEIVED))
            ->when($statusFilter === 'received', fn ($q) => $q->whereIn('status', SupplierDelivery::COMPLETED_STATUSES))
            ->when($statusFilter === 'overdue', fn ($q) => $q->overdue())
            ->orderByRaw("CASE WHEN status IN ('received', 'partially_received') THEN 1 ELSE 0 END")
            ->orderBy('expected_delivery_date', 'asc')
            ->paginate(12)
            ->withQueryString();

        $incomingCount          = SupplierDelivery::whereIn('status', SupplierDelivery::PROCUREMENT_MUTABLE_STATUSES)->count();
        $partiallyReceivedCount = SupplierDelivery::where('status', SupplierDelivery::STATUS_PARTIALLY_RECEIVED)->count();
        $receivedCount          = SupplierDelivery::whereIn('status', SupplierDelivery::COMPLETED_STATUSES)->count();
        $overdueCount           = SupplierDelivery::overdue()->count();

        return view('staff.deliveries.index', compact(
            'deliveries',
            'statusFilter',
            'incomingCount',
            'partiallyReceivedCount',
            'receivedCount',
            'overdueCount',
            'tableReady'
        ));
    }

    /**
     * Physically verify a supplier delivery and confirm stock-in atomically.
     */
    public function confirm(Request $request, SupplierDelivery $delivery, InventoryService $inventoryService)
    {
        $validated = $request->validate([
            'actual_received_quantity' => ['required', 'integer', 'min:0'],
            'expiration_date'          => ['nullable', 'date'],
            'discrepancy_notes'        => ['nullable', 'string', 'max:1000'],
            'remarks'                  => ['nullable', 'string', 'max:255'],
        ], [
            'actual_received_quantity.min' => 'Verified received quantity cannot be negative. Enter 0 with discrepancy notes if no usable units were received.',
        ]);

        $confirmed = $inventoryService->confirmSupplierDeliveryReceipt(
            deliveryId: $delivery->id,
            actualQuantity: (int) $validated['actual_received_quantity'],
            staffUserId: (int) Auth::id(),
            discrepancyNotes: $validated['discrepancy_notes'] ?? null,
            expirationDate: $validated['expiration_date'] ?? null,
            remarks: $validated['remarks'] ?? null
        );

        if ((int) $confirmed->actual_received_quantity === 0) {
            $message = "Delivery #{$confirmed->id} confirmed with 0 of {$confirmed->expected_quantity} units received (no stock added). Discrepancy escalated for Admin review.";
        } elseif ($confirmed->isPartiallyReceived()) {
            $message = "Delivery #{$confirmed->id} partially received ({$confirmed->actual_received_quantity} of {$confirmed->expected_quantity} units stocked in, Transaction #{$confirmed->inventory_transaction_id}). Discrepancy escalated for Admin review.";
        } else {
            $message = "Delivery #{$confirmed->id} verified and received ({$confirmed->actual_received_quantity} units stocked in, Transaction #{$confirmed->inventory_transaction_id}).";
        }

        return redirect()
            ->route('staff.deliveries.index')
            ->with('success', $message);
    }
}
