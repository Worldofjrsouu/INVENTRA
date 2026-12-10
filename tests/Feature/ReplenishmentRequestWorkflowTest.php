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

class ReplenishmentRequestWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $staff;
    protected User $otherStaff;
    protected User $procurement;
    protected Category $category;
    protected Supplier $supplier;
    protected Product $product;
    protected Product $secondProduct;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name'     => 'Owner Admin',
            'email'    => 'rep_admin@example.com',
            'password' => Hash::make('password123'),
            'role'     => 'admin',
            'status'   => 'active',
        ]);

        $this->staff = User::create([
            'name'     => 'Staff One',
            'email'    => 'rep_staff1@example.com',
            'password' => Hash::make('password123'),
            'role'     => 'staff',
            'status'   => 'active',
        ]);

        $this->otherStaff = User::create([
            'name'     => 'Staff Two',
            'email'    => 'rep_staff2@example.com',
            'password' => Hash::make('password123'),
            'role'     => 'staff',
            'status'   => 'active',
        ]);

        $this->procurement = User::create([
            'name'     => 'Procurement Officer',
            'email'    => 'rep_proc@example.com',
            'password' => Hash::make('password123'),
            'role'     => 'procurement',
            'status'   => 'active',
        ]);

        $this->category = Category::create(['name' => 'Proteins', 'slug' => 'proteins']);
        $this->supplier = Supplier::create(['supplier_name' => 'Apex Nutrition']);

        $this->product = Product::create([
            'product_name'        => 'Whey Isolate 5lb',
            'brand'               => 'Apex',
            'category_id'         => $this->category->id,
            'supplier_id'         => $this->supplier->id,
            'purchase_price'      => 2200,
            'stock_quantity'      => 4,
            'low_stock_threshold' => 10,
        ]);

        $this->secondProduct = Product::create([
            'product_name'        => 'Micronized Creatine',
            'brand'               => 'Apex',
            'category_id'         => $this->category->id,
            'supplier_id'         => $this->supplier->id,
            'purchase_price'      => 900,
            'stock_quantity'      => 2,
            'low_stock_threshold' => 8,
        ]);
    }

    public function test_staff_can_submit_valid_request_and_stock_remains_unchanged(): void
    {
        $this->actingAs($this->staff)
            ->get(route('staff.replenishment-requests.create'))
            ->assertOk()
            ->assertSee('Submit Replenishment Request');

        $response = $this->actingAs($this->staff)->post(route('staff.replenishment-requests.store'), [
            'product_id' => $this->product->id,
            'quantity'   => 30,
            'priority'   => 'high',
            'reason'     => 'Physical shelf count dropped to 4 tubs below threshold of 10.',
        ]);

        $req = ReplenishmentRequest::firstOrFail();
        $response->assertRedirect(route('staff.replenishment-requests.show', $req));

        $this->assertSame($this->product->id, $req->product_id);
        $this->assertSame($this->staff->id, $req->requested_by);
        $this->assertSame(30, $req->quantity);
        $this->assertSame('high', $req->priority);
        $this->assertSame('pending', $req->status);
        $this->assertNull($req->reviewed_by);
        $this->assertNull($req->reviewed_at);

        // Stock and transactions must remain untouched
        $this->assertSame(4, $this->product->fresh()->stock_quantity);
        $this->assertSame(0, InventoryTransaction::count());

        $this->actingAs($this->staff)
            ->get(route('staff.replenishment-requests.index'))
            ->assertOk()
            ->assertSee('Whey Isolate 5lb')
            ->assertSee('Pending Approval');
    }

    public function test_staff_cannot_submit_invalid_quantity_or_archived_product(): void
    {
        // Zero quantity
        $this->actingAs($this->staff)->post(route('staff.replenishment-requests.store'), [
            'product_id' => $this->product->id,
            'quantity'   => 0,
            'priority'   => 'normal',
            'reason'     => 'Invalid zero quantity',
        ])->assertSessionHasErrors('quantity');

        // Negative quantity
        $this->actingAs($this->staff)->post(route('staff.replenishment-requests.store'), [
            'product_id' => $this->product->id,
            'quantity'   => -5,
            'priority'   => 'normal',
            'reason'     => 'Invalid negative quantity',
        ])->assertSessionHasErrors('quantity');

        // Archived (soft-deleted) product
        $archived = Product::create([
            'product_name'        => 'Discontinued Pre-Workout',
            'category_id'         => $this->category->id,
            'supplier_id'         => $this->supplier->id,
            'purchase_price'      => 1000,
            'stock_quantity'      => 0,
            'low_stock_threshold' => 5,
        ]);
        $archived->delete();

        $this->actingAs($this->staff)->post(route('staff.replenishment-requests.store'), [
            'product_id' => $archived->id,
            'quantity'   => 10,
            'priority'   => 'low',
            'reason'     => 'Attempting archived product',
        ])->assertSessionHasErrors('product_id');

        $this->assertSame(0, ReplenishmentRequest::count());
    }

    public function test_staff_cannot_view_other_staff_request_or_approve_or_reject(): void
    {
        $req = ReplenishmentRequest::create([
            'product_id'   => $this->product->id,
            'requested_by' => $this->staff->id,
            'quantity'     => 15,
            'priority'     => 'normal',
            'reason'       => 'Private request from Staff One',
            'status'       => 'pending',
        ]);

        // Another Staff member gets 403 on show and does not see it in their index
        $this->actingAs($this->otherStaff)
            ->get(route('staff.replenishment-requests.show', $req))
            ->assertForbidden();

        $this->actingAs($this->otherStaff)
            ->get(route('staff.replenishment-requests.index'))
            ->assertOk()
            ->assertDontSee('Whey Isolate 5lb');

        // Staff cannot access Admin approve/reject routes
        $this->actingAs($this->staff)
            ->post(route('admin.replenishment-requests.approve', $req))
            ->assertRedirect(route('staff.dashboard'));

        $this->actingAs($this->staff)
            ->post(route('admin.replenishment-requests.reject', $req), [
                'decision_notes' => 'Self reject attempt',
            ])
            ->assertRedirect(route('staff.dashboard'));

        $this->assertSame('pending', $req->fresh()->status);
    }

    public function test_admin_can_view_approve_and_reject_requests_and_cannot_decide_twice(): void
    {
        $reqToApprove = ReplenishmentRequest::create([
            'product_id'   => $this->product->id,
            'requested_by' => $this->staff->id,
            'quantity'     => 25,
            'priority'     => 'urgent',
            'reason'       => 'Urgent low stock',
            'status'       => 'pending',
        ]);

        $reqToReject = ReplenishmentRequest::create([
            'product_id'   => $this->secondProduct->id,
            'requested_by' => $this->otherStaff->id,
            'quantity'     => 50,
            'priority'     => 'low',
            'reason'       => 'Overstock request',
            'status'       => 'pending',
        ]);

        // Admin views all requests
        $this->actingAs($this->admin)
            ->get(route('admin.replenishment-requests.index'))
            ->assertOk()
            ->assertSee('Whey Isolate 5lb')
            ->assertSee('Micronized Creatine');

        // Approve pending request
        $this->actingAs($this->admin)
            ->post(route('admin.replenishment-requests.approve', $reqToApprove), [
                'decision_notes' => 'Approved for immediate supplier coordination.',
            ])
            ->assertRedirect(route('admin.replenishment-requests.show', $reqToApprove));

        $reqToApprove->refresh();
        $this->assertSame('approved', $reqToApprove->status);
        $this->assertSame($this->admin->id, $reqToApprove->reviewed_by);
        $this->assertNotNull($reqToApprove->reviewed_at);
        $this->assertSame('Approved for immediate supplier coordination.', $reqToApprove->decision_notes);

        // Approval must not change product stock
        $this->assertSame(4, $this->product->fresh()->stock_quantity);

        // Duplicate decision on already-approved request is rejected
        $this->actingAs($this->admin)
            ->post(route('admin.replenishment-requests.reject', $reqToApprove), [
                'decision_notes' => 'Trying to overturn decision',
            ])
            ->assertSessionHasErrors('status');
        $this->assertSame('approved', $reqToApprove->fresh()->status);

        // Rejection requires mandatory decision notes
        $this->actingAs($this->admin)
            ->post(route('admin.replenishment-requests.reject', $reqToReject), [
                'decision_notes' => '',
            ])
            ->assertSessionHasErrors('decision_notes');
        $this->assertSame('pending', $reqToReject->fresh()->status);

        // Reject with decision notes succeeds
        $this->actingAs($this->admin)
            ->post(route('admin.replenishment-requests.reject', $reqToReject), [
                'decision_notes' => 'Sufficient stock available in secondary storage.',
            ])
            ->assertRedirect(route('admin.replenishment-requests.show', $reqToReject));

        $reqToReject->refresh();
        $this->assertSame('rejected', $reqToReject->status);
        $this->assertSame($this->admin->id, $reqToReject->reviewed_by);
        $this->assertSame('Sufficient stock available in secondary storage.', $reqToReject->decision_notes);

        // Cannot approve an already-rejected request
        $this->actingAs($this->admin)
            ->post(route('admin.replenishment-requests.approve', $reqToReject))
            ->assertSessionHasErrors('status');

        // Staff sees the Admin's decision notes on their request detail page
        $this->actingAs($this->otherStaff)
            ->get(route('staff.replenishment-requests.show', $reqToReject))
            ->assertOk()
            ->assertSee('Sufficient stock available in secondary storage.');
    }

    public function test_procurement_can_view_only_approved_requests_and_cannot_approve_or_reject(): void
    {
        $pending = ReplenishmentRequest::create([
            'product_id'   => $this->secondProduct->id,
            'requested_by' => $this->staff->id,
            'quantity'     => 10,
            'priority'     => 'normal',
            'reason'       => 'Pending item',
            'status'       => 'pending',
        ]);

        $approved = ReplenishmentRequest::create([
            'product_id'   => $this->product->id,
            'requested_by' => $this->staff->id,
            'quantity'     => 20,
            'priority'     => 'high',
            'reason'       => 'Approved item',
            'status'       => 'approved',
            'reviewed_by'  => $this->admin->id,
            'reviewed_at'  => now(),
        ]);

        $rejected = ReplenishmentRequest::create([
            'product_id'   => $this->secondProduct->id,
            'requested_by' => $this->staff->id,
            'quantity'     => 15,
            'priority'     => 'low',
            'reason'       => 'Rejected item',
            'status'       => 'rejected',
            'reviewed_by'  => $this->admin->id,
            'reviewed_at'  => now(),
            'decision_notes' => 'Not needed',
        ]);

        // Procurement index shows ONLY approved request
        $this->actingAs($this->procurement)
            ->get(route('procurement.replenishment-requests.index'))
            ->assertOk()
            ->assertSee('Whey Isolate 5lb')
            ->assertDontSee('Micronized Creatine');

        // Procurement show allows approved, blocks pending & rejected
        $this->actingAs($this->procurement)
            ->get(route('procurement.replenishment-requests.show', $approved))
            ->assertOk()
            ->assertSee('Whey Isolate 5lb');

        $this->actingAs($this->procurement)
            ->get(route('procurement.replenishment-requests.show', $pending))
            ->assertForbidden();

        $this->actingAs($this->procurement)
            ->get(route('procurement.replenishment-requests.show', $rejected))
            ->assertForbidden();

        // Procurement cannot approve or reject requests
        $this->actingAs($this->procurement)
            ->post(route('admin.replenishment-requests.approve', $pending))
            ->assertRedirect(route('procurement.dashboard'));

        $this->actingAs($this->procurement)
            ->post(route('admin.replenishment-requests.reject', $pending), ['decision_notes' => 'No'])
            ->assertRedirect(route('procurement.dashboard'));
    }

    public function test_procurement_cannot_create_standalone_or_unapproved_or_mismatched_or_overplanned_deliveries(): void
    {
        $pending = ReplenishmentRequest::create([
            'product_id'   => $this->product->id,
            'requested_by' => $this->staff->id,
            'quantity'     => 20,
            'priority'     => 'normal',
            'reason'       => 'Still pending',
            'status'       => 'pending',
        ]);

        $rejected = ReplenishmentRequest::create([
            'product_id'     => $this->product->id,
            'requested_by'   => $this->staff->id,
            'quantity'       => 20,
            'priority'       => 'normal',
            'reason'         => 'Was rejected',
            'status'         => 'rejected',
            'reviewed_by'    => $this->admin->id,
            'reviewed_at'    => now(),
            'decision_notes' => 'Denied',
        ]);

        $approved = ReplenishmentRequest::create([
            'product_id'   => $this->product->id,
            'requested_by' => $this->staff->id,
            'quantity'     => 30,
            'priority'     => 'high',
            'reason'       => 'Approved for 30 units',
            'status'       => 'approved',
            'reviewed_by'  => $this->admin->id,
            'reviewed_at'  => now(),
        ]);

        // 1. Standalone delivery (no replenishment_request_id) is rejected
        $this->actingAs($this->procurement)->post(route('procurement.deliveries.store'), [
            'supplier_id'            => $this->supplier->id,
            'product_id'             => $this->product->id,
            'expected_quantity'      => 10,
            'expected_delivery_date' => now()->addDays(2)->toDateString(),
        ])->assertSessionHasErrors('replenishment_request_id');

        // 2. Delivery against pending request is rejected
        $this->actingAs($this->procurement)->post(route('procurement.deliveries.store'), [
            'replenishment_request_id' => $pending->id,
            'supplier_id'              => $this->supplier->id,
            'product_id'               => $this->product->id,
            'expected_quantity'        => 10,
            'expected_delivery_date'   => now()->addDays(2)->toDateString(),
        ])->assertSessionHasErrors('replenishment_request_id');

        // 3. Delivery against rejected request is rejected
        $this->actingAs($this->procurement)->post(route('procurement.deliveries.store'), [
            'replenishment_request_id' => $rejected->id,
            'supplier_id'              => $this->supplier->id,
            'product_id'               => $this->product->id,
            'expected_quantity'        => 10,
            'expected_delivery_date'   => now()->addDays(2)->toDateString(),
        ])->assertSessionHasErrors('replenishment_request_id');

        // 4. Product mismatch against approved request is rejected
        $this->actingAs($this->procurement)->post(route('procurement.deliveries.store'), [
            'replenishment_request_id' => $approved->id,
            'supplier_id'              => $this->supplier->id,
            'product_id'               => $this->secondProduct->id,
            'expected_quantity'        => 10,
            'expected_delivery_date'   => now()->addDays(2)->toDateString(),
        ])->assertSessionHasErrors('product_id');

        // 5. First linked delivery (20 of 30) succeeds
        $this->actingAs($this->procurement)->post(route('procurement.deliveries.store'), [
            'replenishment_request_id' => $approved->id,
            'supplier_id'              => $this->supplier->id,
            'product_id'               => $this->product->id,
            'expected_quantity'        => 20,
            'expected_delivery_date'   => now()->addDays(2)->toDateString(),
            'supplier_reference'       => 'DR-SPLIT-1',
        ])->assertRedirect(route('procurement.deliveries.index'));

        // 6. Second linked delivery exceeding remaining balance (15 > 10 left) is rejected
        $this->actingAs($this->procurement)->post(route('procurement.deliveries.store'), [
            'replenishment_request_id' => $approved->id,
            'supplier_id'              => $this->supplier->id,
            'product_id'               => $this->product->id,
            'expected_quantity'        => 15,
            'expected_delivery_date'   => now()->addDays(4)->toDateString(),
        ])->assertSessionHasErrors('expected_quantity');

        // 7. Second linked delivery matching remaining balance (10 of 10 left) succeeds
        $this->actingAs($this->procurement)->post(route('procurement.deliveries.store'), [
            'replenishment_request_id' => $approved->id,
            'supplier_id'              => $this->supplier->id,
            'product_id'               => $this->product->id,
            'expected_quantity'        => 10,
            'expected_delivery_date'   => now()->addDays(4)->toDateString(),
            'supplier_reference'       => 'DR-SPLIT-2',
        ])->assertRedirect(route('procurement.deliveries.index'));

        $this->assertSame(2, $approved->deliveries()->count());
        $this->assertSame(30, $approved->plannedDeliveryQuantity());
        $this->assertSame(0, $approved->remainingPlannedQuantity());
    }

    public function test_historical_unlinked_deliveries_remain_accessible_and_confirmable(): void
    {
        $historical = SupplierDelivery::create([
            'supplier_id'              => $this->supplier->id,
            'product_id'               => $this->product->id,
            'replenishment_request_id' => null,
            'expected_quantity'        => 12,
            'expected_delivery_date'   => now()->toDateString(),
            'supplier_reference'       => 'LEGACY-DR-01',
            'status'                   => SupplierDelivery::STATUS_IN_TRANSIT,
            'created_by'               => $this->procurement->id,
        ]);

        // Procurement can still view and update historical unlinked delivery
        $this->actingAs($this->procurement)
            ->get(route('procurement.deliveries.edit', $historical))
            ->assertOk()
            ->assertSee('Historical / Unlinked Delivery');

        $this->actingAs($this->procurement)
            ->put(route('procurement.deliveries.update', $historical), [
                'supplier_id'            => $this->supplier->id,
                'product_id'             => $this->product->id,
                'expected_quantity'      => 12,
                'expected_delivery_date' => now()->toDateString(),
                'status'                 => 'delayed',
                'notes'                  => 'Traffic delay',
            ])
            ->assertRedirect(route('procurement.deliveries.index'));

        // Staff can still confirm physical receipt on historical unlinked delivery
        $this->actingAs($this->staff)
            ->post(route('staff.deliveries.confirm', $historical), [
                'actual_received_quantity' => 12,
            ])
            ->assertRedirect(route('staff.deliveries.index'));

        $this->assertSame(16, $this->product->fresh()->stock_quantity);
        $this->assertSame('received', $historical->fresh()->status);
        $this->assertNull($historical->fresh()->replenishment_request_id);
    }
}
