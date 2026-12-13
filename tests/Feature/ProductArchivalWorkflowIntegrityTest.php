<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\ReplenishmentRequest;
use App\Models\Supplier;
use App\Models\SupplierDelivery;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductArchivalWorkflowIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $staff;
    private User $procurement;
    private Category $category;
    private Supplier $supplier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin       = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $this->staff       = User::factory()->create(['role' => 'staff', 'status' => 'active']);
        $this->procurement = User::factory()->create(['role' => 'procurement', 'status' => 'active']);
        $this->category    = Category::create(['name' => 'Proteins', 'slug' => 'proteins']);
        $this->supplier    = Supplier::create(['supplier_name' => 'Apex Nutrition']);
    }

    public function test_cannot_archive_product_with_stock_and_valuation_remains_intact(): void
    {
        $product = Product::create([
            'product_name'        => 'Stocked Whey',
            'category_id'         => $this->category->id,
            'supplier_id'         => $this->supplier->id,
            'purchase_price'      => 1000.00,
            'stock_quantity'      => 18,
            'low_stock_threshold' => 5,
        ]);

        $this->actingAs($this->admin)
            ->delete(route('products.destroy', $product))
            ->assertRedirect(route('products.index'))
            ->assertSessionHasErrors('product');

        $this->assertDatabaseHas('products', [
            'id'             => $product->id,
            'stock_quantity' => 18,
            'deleted_at'     => null,
        ]);

        $metrics = app(InventoryService::class)->getMetrics();
        $this->assertEquals(18000.00, $metrics['totalCostValue']);
    }

    public function test_cannot_archive_product_with_pending_replenishment_request(): void
    {
        $product = Product::create([
            'product_name'        => 'Requested BCAA',
            'category_id'         => $this->category->id,
            'supplier_id'         => $this->supplier->id,
            'purchase_price'      => 800.00,
            'stock_quantity'      => 0,
            'low_stock_threshold' => 5,
        ]);

        ReplenishmentRequest::create([
            'product_id'   => $product->id,
            'requested_by' => $this->staff->id,
            'quantity'     => 20,
            'priority'     => ReplenishmentRequest::PRIORITY_HIGH,
            'reason'       => 'Out of stock',
            'status'       => ReplenishmentRequest::STATUS_PENDING,
        ]);

        $this->actingAs($this->admin)
            ->delete(route('products.destroy', $product))
            ->assertRedirect(route('products.index'))
            ->assertSessionHasErrors('product');

        $this->assertDatabaseHas('products', ['id' => $product->id, 'deleted_at' => null]);
    }

    public function test_cannot_archive_product_with_outstanding_delivery(): void
    {
        $product = Product::create([
            'product_name'        => 'Inbound Creatine',
            'category_id'         => $this->category->id,
            'supplier_id'         => $this->supplier->id,
            'purchase_price'      => 750.00,
            'stock_quantity'      => 0,
            'low_stock_threshold' => 5,
        ]);

        SupplierDelivery::create([
            'supplier_id'            => $this->supplier->id,
            'product_id'             => $product->id,
            'expected_quantity'      => 15,
            'expected_delivery_date' => now()->addDays(3)->toDateString(),
            'status'                 => SupplierDelivery::STATUS_IN_TRANSIT,
            'created_by'             => $this->procurement->id,
        ]);

        $this->actingAs($this->admin)
            ->delete(route('products.destroy', $product))
            ->assertRedirect(route('products.index'))
            ->assertSessionHasErrors('product');

        $this->assertDatabaseHas('products', ['id' => $product->id, 'deleted_at' => null]);
    }

    public function test_archived_product_blocked_from_approval_delivery_scheduling_and_direct_stock_posts(): void
    {
        $product = Product::create([
            'product_name'        => 'Discontinued Pre-Workout',
            'category_id'         => $this->category->id,
            'supplier_id'         => $this->supplier->id,
            'purchase_price'      => 1200.00,
            'stock_quantity'      => 0,
            'low_stock_threshold' => 5,
        ]);

        $pendingReq = ReplenishmentRequest::create([
            'product_id'   => $product->id,
            'requested_by' => $this->staff->id,
            'quantity'     => 10,
            'priority'     => ReplenishmentRequest::PRIORITY_NORMAL,
            'reason'       => 'Legacy request',
            'status'       => ReplenishmentRequest::STATUS_PENDING,
        ]);

        $approvedReq = ReplenishmentRequest::create([
            'product_id'   => $product->id,
            'requested_by' => $this->staff->id,
            'quantity'     => 10,
            'priority'     => ReplenishmentRequest::PRIORITY_NORMAL,
            'reason'       => 'Legacy approved request',
            'status'       => ReplenishmentRequest::STATUS_APPROVED,
            'reviewed_by'  => $this->admin->id,
            'reviewed_at'  => now(),
        ]);

        // Legacy delivery already scheduled before product was soft-deleted
        $legacyDelivery = SupplierDelivery::create([
            'supplier_id'              => $this->supplier->id,
            'product_id'               => $product->id,
            'replenishment_request_id' => $approvedReq->id,
            'expected_quantity'        => 5,
            'expected_delivery_date'   => now()->addDay()->toDateString(),
            'status'                   => SupplierDelivery::STATUS_PENDING,
            'created_by'               => $this->procurement->id,
        ]);

        // Simulate product previously archived
        $product->delete();

        // 1. Admin cannot approve request for archived product (but CAN reject it)
        $this->actingAs($this->admin)
            ->post(route('admin.replenishment-requests.approve', $pendingReq), ['decision_notes' => 'Try approve'])
            ->assertSessionHasErrors('product_id');
        $this->assertSame(ReplenishmentRequest::STATUS_PENDING, $pendingReq->fresh()->status);

        $this->actingAs($this->admin)
            ->post(route('admin.replenishment-requests.reject', $pendingReq), ['decision_notes' => 'Product discontinued'])
            ->assertRedirect(route('admin.replenishment-requests.show', $pendingReq));
        $this->assertSame(ReplenishmentRequest::STATUS_REJECTED, $pendingReq->fresh()->status);

        // 2. Procurement cannot schedule a new delivery for archived product
        $this->actingAs($this->procurement)
            ->post(route('procurement.deliveries.store'), [
                'replenishment_request_id' => $approvedReq->id,
                'supplier_id'              => $this->supplier->id,
                'product_id'               => $product->id,
                'expected_quantity'        => 5,
                'expected_delivery_date'   => now()->addDays(2)->toDateString(),
            ])
            ->assertSessionHasErrors('product_id');

        // 3. Direct stock-in, stock-out, and adjustment POSTs against archived product rejected for Admin & Staff
        $this->actingAs($this->admin)
            ->post(route('inventory.stock-in'), ['product_id' => $product->id, 'quantity' => 5])
            ->assertSessionHasErrors('product_id');

        $this->actingAs($this->staff)
            ->post(route('staff.inventory.stock-in'), ['product_id' => $product->id, 'quantity' => 5, 'remarks' => 'Direct attempt'])
            ->assertSessionHasErrors('product_id');

        $this->actingAs($this->staff)
            ->post(route('staff.inventory.adjust'), [
                'product_id'   => $product->id,
                'new_quantity' => 5,
                'reason'       => 'System Entry Correction',
                'remarks'      => 'Direct attempt',
            ])
            ->assertSessionHasErrors('product_id');

        // 4. Legacy scheduled delivery gives clean validation error (NOT 404 crash) when Staff tries to confirm
        $this->actingAs($this->staff)
            ->post(route('staff.deliveries.confirm', $legacyDelivery), [
                'actual_received_quantity' => 5,
            ])
            ->assertSessionHasErrors('delivery');

        // 5. Archived supplier cannot be used to schedule a new delivery
        $activeProduct = Product::create([
            'product_name'        => 'Active Creatine',
            'category_id'         => $this->category->id,
            'supplier_id'         => $this->supplier->id,
            'purchase_price'      => 900.00,
            'stock_quantity'      => 0,
            'low_stock_threshold' => 5,
        ]);
        $activeReq = ReplenishmentRequest::create([
            'product_id'   => $activeProduct->id,
            'requested_by' => $this->staff->id,
            'quantity'     => 10,
            'priority'     => ReplenishmentRequest::PRIORITY_NORMAL,
            'reason'       => 'Need stock',
            'status'       => ReplenishmentRequest::STATUS_APPROVED,
            'reviewed_by'  => $this->admin->id,
            'reviewed_at'  => now(),
        ]);
        $archivedSupplier = Supplier::create(['supplier_name' => 'Archived Vendor']);
        $archivedSupplier->delete();

        $this->actingAs($this->procurement)
            ->post(route('procurement.deliveries.store'), [
                'replenishment_request_id' => $activeReq->id,
                'supplier_id'              => $archivedSupplier->id,
                'product_id'               => $activeProduct->id,
                'expected_quantity'        => 5,
                'expected_delivery_date'   => now()->addDays(2)->toDateString(),
            ])
            ->assertSessionHasErrors('supplier_id');
    }
}
