<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\ReplenishmentRequest;
use App\Models\Supplier;
use App\Models\SupplierDelivery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PartialDeliveryAndDiscrepancyTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $staff;
    protected User $procurement;
    protected Category $category;
    protected Supplier $supplier;
    protected Product $product;
    protected Product $otherProduct;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name'     => 'Owner Admin',
            'email'    => 'p3_admin@example.com',
            'password' => Hash::make('password123'),
            'role'     => 'admin',
            'status'   => 'active',
        ]);

        $this->staff = User::create([
            'name'     => 'Inventory Staff',
            'email'    => 'p3_staff@example.com',
            'password' => Hash::make('password123'),
            'role'     => 'staff',
            'status'   => 'active',
        ]);

        $this->procurement = User::create([
            'name'     => 'Procurement Officer',
            'email'    => 'p3_proc@example.com',
            'password' => Hash::make('password123'),
            'role'     => 'procurement',
            'status'   => 'active',
        ]);

        $this->category = Category::create(['name' => 'Proteins', 'slug' => 'proteins']);
        $this->supplier = Supplier::create(['supplier_name' => 'Prime Supplement Supply']);

        $this->product = Product::create([
            'product_name'        => 'Gold Whey 5lb',
            'brand'               => 'Prime',
            'category_id'         => $this->category->id,
            'supplier_id'         => $this->supplier->id,
            'purchase_price'      => 2000,
            'stock_quantity'      => 10,
            'low_stock_threshold' => 15,
        ]);

        $this->otherProduct = Product::create([
            'product_name'        => 'Creatine 500g',
            'brand'               => 'Prime',
            'category_id'         => $this->category->id,
            'supplier_id'         => $this->supplier->id,
            'purchase_price'      => 800,
            'stock_quantity'      => 5,
            'low_stock_threshold' => 10,
        ]);
    }

    protected function createApprovedRequest(int $quantity = 50): ReplenishmentRequest
    {
        return ReplenishmentRequest::create([
            'product_id'   => $this->product->id,
            'requested_by' => $this->staff->id,
            'quantity'     => $quantity,
            'priority'     => 'high',
            'reason'       => 'Replenishment needed for low stock',
            'status'       => 'approved',
            'reviewed_by'  => $this->admin->id,
            'reviewed_at'  => now(),
        ]);
    }

    public function test_multiple_partial_deliveries_fulfill_approved_request_and_release_shortfall_balance(): void
    {
        $request = $this->createApprovedRequest(50);

        // Shipment 1: Procurement plans 30 units
        $this->actingAs($this->procurement)->post(route('procurement.deliveries.store'), [
            'replenishment_request_id' => $request->id,
            'supplier_id'              => $this->supplier->id,
            'product_id'               => $this->product->id,
            'expected_quantity'        => 30,
            'expected_delivery_date'   => now()->addDays(2)->toDateString(),
            'supplier_reference'       => 'DR-PART-1',
        ])->assertRedirect(route('procurement.deliveries.index'));

        $shipment1 = SupplierDelivery::where('supplier_reference', 'DR-PART-1')->firstOrFail();
        $this->assertSame(30, $request->plannedDeliveryQuantity());
        $this->assertSame(20, $request->remainingPlannedQuantity());
        $this->assertSame('In Progress', $request->fulfillmentStatusLabel());

        // Staff physically receives only 25 of 30 (shortfall of 5) -> partially_received + open discrepancy
        $this->actingAs($this->staff)->post(route('staff.deliveries.confirm', $shipment1), [
            'actual_received_quantity' => 25,
            'discrepancy_notes'        => '5 tubs arrived with broken seals and were returned to courier',
        ])->assertRedirect(route('staff.deliveries.index'));

        $shipment1->refresh();
        $this->assertSame(SupplierDelivery::STATUS_PARTIALLY_RECEIVED, $shipment1->status);
        $this->assertSame(SupplierDelivery::DISCREPANCY_OPEN, $shipment1->discrepancy_status);
        $this->assertSame(-5, $shipment1->discrepancyQuantity());
        $this->assertSame(35, $this->product->fresh()->stock_quantity); // 10 + 25 (NOT +30!)
        $this->assertSame(1, InventoryTransaction::count());

        // Shortfall released 5 units back into remaining schedulable balance: 50 - 25 = 25 remaining!
        $this->assertSame(25, $request->receivedDeliveryQuantity());
        $this->assertSame(25, $request->remainingPlannedQuantity());
        $this->assertSame('Partially Fulfilled', $request->fulfillmentStatusLabel());

        // Shipment 2: Procurement schedules remaining 25 units
        $this->actingAs($this->procurement)->post(route('procurement.deliveries.store'), [
            'replenishment_request_id' => $request->id,
            'supplier_id'              => $this->supplier->id,
            'product_id'               => $this->product->id,
            'expected_quantity'        => 25,
            'expected_delivery_date'   => now()->addDays(4)->toDateString(),
            'supplier_reference'       => 'DR-PART-2',
        ])->assertRedirect(route('procurement.deliveries.index'));

        $shipment2 = SupplierDelivery::where('supplier_reference', 'DR-PART-2')->firstOrFail();
        $this->assertSame(0, $request->remainingPlannedQuantity());

        // Staff confirms full 25 units on Shipment 2 -> Fulfilled!
        $this->actingAs($this->staff)->post(route('staff.deliveries.confirm', $shipment2), [
            'actual_received_quantity' => 25,
        ])->assertRedirect(route('staff.deliveries.index'));

        $shipment2->refresh();
        $this->assertSame(SupplierDelivery::STATUS_RECEIVED, $shipment2->status);
        $this->assertSame(SupplierDelivery::DISCREPANCY_NONE, $shipment2->discrepancy_status);
        $this->assertSame(60, $this->product->fresh()->stock_quantity); // 10 + 25 + 25
        $this->assertSame(2, InventoryTransaction::count());
        $this->assertSame(50, $request->receivedDeliveryQuantity());
        $this->assertSame(0, $request->remainingToReceiveQuantity());
        $this->assertSame('Fulfilled', $request->fulfillmentStatusLabel());
        $this->assertTrue($request->isCompletedByDeliveries());
    }

    public function test_zero_unit_delivery_requires_discrepancy_notes_skips_transaction_and_rejects_negative_or_over_planned(): void
    {
        $request = $this->createApprovedRequest(10);
        $delivery = SupplierDelivery::create([
            'supplier_id'              => $this->supplier->id,
            'product_id'               => $this->product->id,
            'replenishment_request_id' => $request->id,
            'expected_quantity'        => 10,
            'expected_delivery_date'   => now()->toDateString(),
            'status'                   => SupplierDelivery::STATUS_IN_TRANSIT,
            'created_by'               => $this->procurement->id,
        ]);

        // Negative quantity rejected
        $this->actingAs($this->staff)->post(route('staff.deliveries.confirm', $delivery), [
            'actual_received_quantity' => -3,
            'discrepancy_notes'        => 'Negative received',
        ])->assertSessionHasErrors('actual_received_quantity');

        // Actual quantity > planned delivery quantity (over-delivery) rejected
        $this->actingAs($this->staff)->post(route('staff.deliveries.confirm', $delivery), [
            'actual_received_quantity' => 12,
            'discrepancy_notes'        => 'Overage attempt',
        ])->assertSessionHasErrors('actual_received_quantity');

        // Zero-unit receipt WITHOUT discrepancy explanation rejected
        $this->actingAs($this->staff)->post(route('staff.deliveries.confirm', $delivery), [
            'actual_received_quantity' => 0,
            'discrepancy_notes'        => '',
        ])->assertSessionHasErrors('discrepancy_notes');

        // Unauthorized confirmation by Procurement rejected
        $this->actingAs($this->procurement)->post(route('staff.deliveries.confirm', $delivery), [
            'actual_received_quantity' => 0,
            'discrepancy_notes'        => 'Procurement attempt',
        ])->assertRedirect(route('procurement.dashboard'));

        // Valid zero-unit receipt WITH discrepancy notes succeeds without altering stock or creating 0-qty transaction
        $this->actingAs($this->staff)->post(route('staff.deliveries.confirm', $delivery), [
            'actual_received_quantity' => 0,
            'discrepancy_notes'        => 'All 10 tubs arrived water-damaged and were rejected at dock.',
        ])->assertRedirect(route('staff.deliveries.index'))
          ->assertSessionHas('success');

        $delivery->refresh();
        $this->assertSame(0, $delivery->actual_received_quantity);
        $this->assertSame(10, $delivery->expected_quantity);
        $this->assertSame(-10, $delivery->discrepancyQuantity());
        $this->assertSame(SupplierDelivery::STATUS_PARTIALLY_RECEIVED, $delivery->status);
        $this->assertSame(SupplierDelivery::DISCREPANCY_OPEN, $delivery->discrepancy_status);
        $this->assertNotNull($delivery->received_at);
        $this->assertSame($this->staff->id, $delivery->received_by);
        $this->assertNull($delivery->inventory_transaction_id);
        $this->assertSame(10, $this->product->fresh()->stock_quantity);
        $this->assertSame(0, InventoryTransaction::count());
        $this->assertSame(10, $request->fresh()->remainingPlannedQuantity());

        // Duplicate receipt confirmation blocked
        $this->actingAs($this->staff)->post(route('staff.deliveries.confirm', $delivery), [
            'actual_received_quantity' => 5,
            'discrepancy_notes'        => 'Retry attempt',
        ])->assertSessionHasErrors('delivery');

        // Admin can review and resolve the zero-unit discrepancy
        $this->actingAs($this->admin)->post(route('admin.deliveries.resolve-discrepancy', $delivery), [
            'discrepancy_resolution_notes' => 'Supplier confirmed full replacement shipment.',
        ])->assertRedirect(route('admin.deliveries.index'));

        $this->assertSame(SupplierDelivery::DISCREPANCY_RESOLVED, $delivery->fresh()->discrepancy_status);
    }

    public function test_cumulative_over_receipt_and_product_mismatch_are_rejected(): void
    {
        $request = $this->createApprovedRequest(20);

        // Product mismatch rejected
        $this->actingAs($this->procurement)->post(route('procurement.deliveries.store'), [
            'replenishment_request_id' => $request->id,
            'supplier_id'              => $this->supplier->id,
            'product_id'               => $this->otherProduct->id,
            'expected_quantity'        => 10,
            'expected_delivery_date'   => now()->addDay()->toDateString(),
        ])->assertSessionHasErrors('product_id');

        // Simulate two deliveries whose cumulative total would exceed 20 if both were confirmed
        $d1 = SupplierDelivery::create([
            'supplier_id'              => $this->supplier->id,
            'product_id'               => $this->product->id,
            'replenishment_request_id' => $request->id,
            'expected_quantity'        => 15,
            'expected_delivery_date'   => now()->toDateString(),
            'status'                   => SupplierDelivery::STATUS_IN_TRANSIT,
            'created_by'               => $this->procurement->id,
        ]);
        $d2 = SupplierDelivery::create([
            'supplier_id'              => $this->supplier->id,
            'product_id'               => $this->product->id,
            'replenishment_request_id' => $request->id,
            'expected_quantity'        => 10,
            'expected_delivery_date'   => now()->toDateString(),
            'status'                   => SupplierDelivery::STATUS_IN_TRANSIT,
            'created_by'               => $this->procurement->id,
        ]);

        // Confirm d1 (15 units) -> succeeds
        $this->actingAs($this->staff)->post(route('staff.deliveries.confirm', $d1), [
            'actual_received_quantity' => 15,
        ])->assertRedirect(route('staff.deliveries.index'));

        // Confirm d2 for 10 units -> blocked because 15 + 10 > 20 approved!
        $this->actingAs($this->staff)->post(route('staff.deliveries.confirm', $d2), [
            'actual_received_quantity' => 10,
        ])->assertSessionHasErrors('actual_received_quantity');

        // Stock only increased by 15 (10 + 15 = 25), exactly 1 transaction
        $this->assertSame(25, $this->product->fresh()->stock_quantity);
        $this->assertSame(1, InventoryTransaction::count());
    }

    public function test_discrepancy_escalation_admin_resolution_and_unauthorized_blocks(): void
    {
        $request = $this->createApprovedRequest(20);
        $delivery = SupplierDelivery::create([
            'supplier_id'              => $this->supplier->id,
            'product_id'               => $this->product->id,
            'replenishment_request_id' => $request->id,
            'expected_quantity'        => 20,
            'expected_delivery_date'   => now()->toDateString(),
            'supplier_reference'       => 'DR-DISC-01',
            'status'                   => SupplierDelivery::STATUS_IN_TRANSIT,
            'created_by'               => $this->procurement->id,
        ]);

        // Staff records short delivery (14 of 20) -> escalates discrepancy
        $this->actingAs($this->staff)->post(route('staff.deliveries.confirm', $delivery), [
            'actual_received_quantity' => 14,
            'discrepancy_notes'        => '6 containers missing from pallet',
        ])->assertRedirect(route('staff.deliveries.index'));

        $delivery->refresh();
        $this->assertSame(SupplierDelivery::STATUS_PARTIALLY_RECEIVED, $delivery->status);
        $this->assertSame(SupplierDelivery::DISCREPANCY_OPEN, $delivery->discrepancy_status);

        // Visible to Admin and Procurement
        $this->actingAs($this->admin)
            ->get(route('admin.deliveries.index', ['discrepancy' => 'open']))
            ->assertOk()
            ->assertSee('DR-DISC-01')
            ->assertSee('Escalated (Open)')
            ->assertSee('6 containers missing from pallet');

        $this->actingAs($this->procurement)
            ->get(route('procurement.deliveries.index'))
            ->assertOk()
            ->assertSee('DR-DISC-01')
            ->assertSee('Escalated (Open)');

        // Staff and Procurement cannot resolve discrepancy
        $this->actingAs($this->staff)
            ->post(route('admin.deliveries.resolve-discrepancy', $delivery), [
                'discrepancy_resolution_notes' => 'Staff self-resolution attempt',
            ])
            ->assertRedirect(route('staff.dashboard'));

        $this->actingAs($this->procurement)
            ->post(route('admin.deliveries.resolve-discrepancy', $delivery), [
                'discrepancy_resolution_notes' => 'Procurement resolution attempt',
            ])
            ->assertRedirect(route('procurement.dashboard'));

        $this->assertSame(SupplierDelivery::DISCREPANCY_OPEN, $delivery->fresh()->discrepancy_status);

        // Admin cannot resolve without resolution notes
        $this->actingAs($this->admin)
            ->post(route('admin.deliveries.resolve-discrepancy', $delivery), [
                'discrepancy_resolution_notes' => '',
            ])
            ->assertSessionHasErrors('discrepancy_resolution_notes');

        // Admin resolves discrepancy with notes -> recorded cleanly
        $this->actingAs($this->admin)
            ->post(route('admin.deliveries.resolve-discrepancy', $delivery), [
                'discrepancy_resolution_notes' => 'Supplier confirmed replacement shipment of 6 containers.',
            ])
            ->assertRedirect(route('admin.deliveries.index'));

        $delivery->refresh();
        $this->assertSame(SupplierDelivery::DISCREPANCY_RESOLVED, $delivery->discrepancy_status);
        $this->assertSame($this->admin->id, $delivery->discrepancy_resolved_by);
        $this->assertNotNull($delivery->discrepancy_resolved_at);
        $this->assertSame('Supplier confirmed replacement shipment of 6 containers.', $delivery->discrepancy_resolution_notes);

        // Resolving an already-resolved discrepancy is blocked
        $this->actingAs($this->admin)
            ->post(route('admin.deliveries.resolve-discrepancy', $delivery), [
                'discrepancy_resolution_notes' => 'Duplicate resolution attempt',
            ])
            ->assertSessionHasErrors('discrepancy');
    }

    public function test_duplicate_receipt_prevented_and_historical_unlinked_partial_delivery_works(): void
    {
        $historical = SupplierDelivery::create([
            'supplier_id'              => $this->supplier->id,
            'product_id'               => $this->product->id,
            'replenishment_request_id' => null,
            'expected_quantity'        => 10,
            'expected_delivery_date'   => now()->toDateString(),
            'status'                   => SupplierDelivery::STATUS_IN_TRANSIT,
            'created_by'               => $this->procurement->id,
        ]);

        // Partial receipt on historical unlinked delivery succeeds
        $this->actingAs($this->staff)->post(route('staff.deliveries.confirm', $historical), [
            'actual_received_quantity' => 8,
            'discrepancy_notes'        => '2 units damaged on legacy shipment',
        ])->assertRedirect(route('staff.deliveries.index'));

        $this->assertSame(18, $this->product->fresh()->stock_quantity);
        $this->assertSame(1, InventoryTransaction::count());

        // Duplicate receipt on partially received delivery is strictly blocked
        $this->actingAs($this->staff)->post(route('staff.deliveries.confirm', $historical), [
            'actual_received_quantity' => 2,
            'discrepancy_notes'        => 'Duplicate attempt',
        ])->assertSessionHasErrors('delivery');

        $this->assertSame(18, $this->product->fresh()->stock_quantity);
        $this->assertSame(1, InventoryTransaction::count());
    }
}
