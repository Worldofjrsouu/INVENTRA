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

class SupplierDeliveryMonitoringTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $staff;
    protected User $procurement;
    protected Category $category;
    protected Supplier $supplier;
    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name'     => 'Owner Admin',
            'email'    => 'deliv_admin@example.com',
            'password' => Hash::make('password123'),
            'role'     => 'admin',
            'status'   => 'active',
        ]);

        $this->staff = User::create([
            'name'     => 'Inventory Staff',
            'email'    => 'deliv_staff@example.com',
            'password' => Hash::make('password123'),
            'role'     => 'staff',
            'status'   => 'active',
        ]);

        $this->procurement = User::create([
            'name'     => 'Procurement Officer',
            'email'    => 'deliv_proc@example.com',
            'password' => Hash::make('password123'),
            'role'     => 'procurement',
            'status'   => 'active',
        ]);

        $this->category = Category::create(['name' => 'Proteins', 'slug' => 'proteins']);

        $this->supplier = Supplier::create([
            'supplier_name'  => 'Apex Supplement Distributors',
            'contact_person' => 'Ramon Diaz',
            'phone_number'   => '09175551111',
            'email'          => 'ramon@apex.test',
        ]);

        $this->product = Product::create([
            'product_name'        => 'Whey Isolate 5lb',
            'brand'               => 'Apex',
            'category_id'         => $this->category->id,
            'supplier_id'         => $this->supplier->id,
            'purchase_price'      => 2400,
            'stock_quantity'      => 5,
            'low_stock_threshold' => 10,
        ]);
    }

    public function test_procurement_can_create_and_update_delivery_without_affecting_stock(): void
    {
        $approvedRequest = ReplenishmentRequest::create([
            'product_id'   => $this->product->id,
            'requested_by' => $this->staff->id,
            'quantity'     => 25,
            'priority'     => ReplenishmentRequest::PRIORITY_HIGH,
            'reason'       => 'Low stock on Whey Isolate 5lb',
            'status'       => ReplenishmentRequest::STATUS_APPROVED,
            'reviewed_by'  => $this->admin->id,
            'reviewed_at'  => now(),
        ]);

        $this->actingAs($this->procurement)
            ->get(route('procurement.deliveries.create'))
            ->assertOk();

        $this->actingAs($this->procurement)
            ->post(route('procurement.deliveries.store'), [
                'replenishment_request_id' => $approvedRequest->id,
                'supplier_id'              => $this->supplier->id,
                'product_id'               => $this->product->id,
                'expected_quantity'        => 20,
                'expected_delivery_date'   => now()->addDays(2)->toDateString(),
                'supplier_reference'       => 'DR-2026-101',
                'notes'                    => 'Morning truck arrival',
            ])
            ->assertRedirect(route('procurement.deliveries.index'));

        $delivery = SupplierDelivery::firstOrFail();
        $this->assertEquals($approvedRequest->id, $delivery->replenishment_request_id);
        $this->assertEquals('pending', $delivery->status);
        $this->assertEquals(20, $delivery->expected_quantity);
        $this->assertEquals($this->procurement->id, $delivery->created_by);
        $this->assertNull($delivery->actual_received_quantity);
        $this->assertNull($delivery->inventory_transaction_id);

        // Update progress to in_transit and delayed — stock must remain untouched
        foreach (['in_transit', 'delayed'] as $nextStatus) {
            $this->actingAs($this->procurement)
                ->put(route('procurement.deliveries.update', $delivery), [
                    'supplier_id'            => $this->supplier->id,
                    'product_id'             => $this->product->id,
                    'expected_quantity'      => 20,
                    'expected_delivery_date' => now()->addDays(3)->toDateString(),
                    'supplier_reference'     => 'DR-2026-101',
                    'status'                 => $nextStatus,
                    'notes'                  => "Status changed to {$nextStatus}",
                ])
                ->assertRedirect(route('procurement.deliveries.index'));

            $this->assertEquals($nextStatus, $delivery->fresh()->status);
            $this->assertEquals(5, $this->product->fresh()->stock_quantity);
            $this->assertEquals(0, InventoryTransaction::count());
        }
    }

    public function test_procurement_cannot_mark_delivery_received_or_confirm_stock_in(): void
    {
        $delivery = SupplierDelivery::create([
            'supplier_id'            => $this->supplier->id,
            'product_id'             => $this->product->id,
            'expected_quantity'      => 15,
            'expected_delivery_date' => now()->addDay()->toDateString(),
            'status'                 => 'in_transit',
            'created_by'             => $this->procurement->id,
        ]);

        // Attempting to set status=received via Procurement update is rejected
        $this->actingAs($this->procurement)
            ->put(route('procurement.deliveries.update', $delivery), [
                'supplier_id'            => $this->supplier->id,
                'product_id'             => $this->product->id,
                'expected_quantity'      => 15,
                'expected_delivery_date' => now()->addDay()->toDateString(),
                'status'                 => 'received',
            ])
            ->assertSessionHasErrors('status');

        // Attempting Staff confirmation endpoint directly is blocked by StaffMiddleware
        $this->actingAs($this->procurement)
            ->post(route('staff.deliveries.confirm', $delivery), [
                'actual_received_quantity' => 15,
            ])
            ->assertRedirect(route('procurement.dashboard'));

        $this->assertEquals('in_transit', $delivery->fresh()->status);
        $this->assertEquals(5, $this->product->fresh()->stock_quantity);
        $this->assertEquals(0, InventoryTransaction::count());
    }

    public function test_staff_can_verify_delivery_and_record_single_stock_in_with_discrepancy_and_duplicate_prevention(): void
    {
        $delivery = SupplierDelivery::create([
            'supplier_id'            => $this->supplier->id,
            'product_id'             => $this->product->id,
            'expected_quantity'      => 20,
            'expected_delivery_date' => now()->toDateString(),
            'supplier_reference'     => 'DR-2026-205',
            'status'                 => 'in_transit',
            'created_by'             => $this->procurement->id,
        ]);

        $this->actingAs($this->staff)
            ->get(route('staff.deliveries.index'))
            ->assertOk()
            ->assertSee('Whey Isolate 5lb')
            ->assertSee('DR-2026-205');

        // Discrepancy (18 received vs 20 expected) without discrepancy notes must fail
        $this->actingAs($this->staff)
            ->post(route('staff.deliveries.confirm', $delivery), [
                'actual_received_quantity' => 18,
            ])
            ->assertSessionHasErrors('discrepancy_notes');

        $this->assertEquals(5, $this->product->fresh()->stock_quantity);
        $this->assertEquals(0, InventoryTransaction::count());

        // Confirm with discrepancy notes -> succeeds atomically
        $this->actingAs($this->staff)
            ->post(route('staff.deliveries.confirm', $delivery), [
                'actual_received_quantity' => 18,
                'discrepancy_notes'        => '2 tubs damaged in transit and rejected',
                'remarks'                  => 'Verified at receiving bay',
            ])
            ->assertRedirect(route('staff.deliveries.index'));

        $delivery->refresh();
        $this->product->refresh();

        $this->assertEquals('partially_received', $delivery->status);
        $this->assertEquals('open', $delivery->discrepancy_status);
        $this->assertEquals(18, $delivery->actual_received_quantity);
        $this->assertEquals(-2, $delivery->discrepancyQuantity());
        $this->assertEquals($this->staff->id, $delivery->received_by);
        $this->assertNotNull($delivery->received_at);
        $this->assertNotNull($delivery->inventory_transaction_id);
        $this->assertEquals('2 tubs damaged in transit and rejected', $delivery->discrepancy_notes);

        // Exactly one stock_in transaction recorded and stock incremented by actual received (5 + 18 = 23)
        $this->assertEquals(23, $this->product->stock_quantity);
        $this->assertEquals(1, InventoryTransaction::count());
        $tx = InventoryTransaction::firstOrFail();
        $this->assertEquals('stock_in', $tx->transaction_type);
        $this->assertEquals(18, $tx->quantity);
        $this->assertEquals($this->staff->id, $tx->user_id);
        $this->assertEquals($delivery->inventory_transaction_id, $tx->id);

        // Duplicate confirmation must be rejected and leave stock & transactions unchanged
        $this->actingAs($this->staff)
            ->post(route('staff.deliveries.confirm', $delivery), [
                'actual_received_quantity' => 18,
                'discrepancy_notes'        => 'Duplicate attempt',
            ])
            ->assertSessionHasErrors('delivery');

        $this->assertEquals(23, $this->product->fresh()->stock_quantity);
        $this->assertEquals(1, InventoryTransaction::count());
    }

    public function test_admin_can_oversee_deliveries_and_cross_role_access_is_blocked(): void
    {
        $delivery = SupplierDelivery::create([
            'supplier_id'            => $this->supplier->id,
            'product_id'             => $this->product->id,
            'expected_quantity'      => 12,
            'expected_delivery_date' => now()->addDay()->toDateString(),
            'supplier_reference'     => 'DR-ADMIN-01',
            'status'                 => 'pending',
            'created_by'             => $this->procurement->id,
        ]);

        // Admin oversight view works
        $this->actingAs($this->admin)
            ->get(route('admin.deliveries.index'))
            ->assertOk()
            ->assertSee('Supplier Delivery Monitoring Oversight')
            ->assertSee('DR-ADMIN-01');

        // Cross-role blocks
        $this->actingAs($this->staff)->get(route('admin.deliveries.index'))->assertRedirect(route('staff.dashboard'));
        $this->actingAs($this->staff)->get(route('procurement.deliveries.index'))->assertRedirect(route('staff.dashboard'));
        $this->actingAs($this->staff)->post(route('procurement.deliveries.store'), [])->assertRedirect(route('staff.dashboard'));

        $this->actingAs($this->procurement)->get(route('admin.deliveries.index'))->assertRedirect(route('procurement.dashboard'));
        $this->actingAs($this->procurement)->get(route('staff.deliveries.index'))->assertRedirect(route('procurement.dashboard'));

        $this->actingAs($this->admin)->get(route('procurement.deliveries.index'))->assertRedirect(route('admin.dashboard'));
        $this->actingAs($this->admin)->post(route('staff.deliveries.confirm', $delivery), [
            'actual_received_quantity' => 12,
        ])->assertRedirect(route('admin.dashboard'));
    }
}
