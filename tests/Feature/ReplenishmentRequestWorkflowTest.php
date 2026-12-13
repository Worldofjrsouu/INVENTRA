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
        $this->assertSame(ReplenishmentRequest::STATUS_PENDING_PROCUREMENT, $req->status);
        $this->assertNull($req->prepared_by);
        $this->assertNull($req->prepared_at);
        $this->assertNull($req->reviewed_by);
        $this->assertNull($req->reviewed_at);

        // Stock, transactions, and supplier deliveries must remain untouched
        $this->assertSame(4, $this->product->fresh()->stock_quantity);
        $this->assertSame(0, InventoryTransaction::count());
        $this->assertSame(0, SupplierDelivery::count());

        $this->actingAs($this->staff)
            ->get(route('staff.replenishment-requests.index'))
            ->assertOk()
            ->assertSee('Whey Isolate 5lb')
            ->assertSee('Pending Procurement Review');

        // Newly submitted request immediately appears in Procurement's review queue
        $this->actingAs($this->procurement)
            ->get(route('procurement.replenishment-requests.index', ['status' => 'pending_procurement']))
            ->assertOk()
            ->assertSee('Whey Isolate 5lb')
            ->assertSee('Pending Procurement Review');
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
            'status'       => ReplenishmentRequest::STATUS_PENDING_PROCUREMENT,
        ]);

        // Another Staff member gets 403 on show and does not see it in their index
        $this->actingAs($this->otherStaff)
            ->get(route('staff.replenishment-requests.show', $req))
            ->assertForbidden();

        $this->actingAs($this->otherStaff)
            ->get(route('staff.replenishment-requests.index'))
            ->assertOk()
            ->assertDontSee('Whey Isolate 5lb');

        // Staff cannot prepare a Procurement proposal
        $this->actingAs($this->staff)
            ->post(route('procurement.replenishment-requests.prepare', $req), [
                'proposed_supplier_id'   => $this->supplier->id,
                'proposed_quantity'      => 15,
                'proposed_delivery_date' => now()->addDays(3)->toDateString(),
                'procurement_notes'      => 'Unauthorized staff prepare attempt',
            ])
            ->assertRedirect(route('staff.dashboard'));

        // Staff cannot access Admin approve/reject routes
        $this->actingAs($this->staff)
            ->post(route('admin.replenishment-requests.approve', $req))
            ->assertRedirect(route('staff.dashboard'));

        $this->actingAs($this->staff)
            ->post(route('admin.replenishment-requests.reject', $req), [
                'decision_notes' => 'Self reject attempt',
            ])
            ->assertRedirect(route('staff.dashboard'));

        $this->assertSame(ReplenishmentRequest::STATUS_PENDING_PROCUREMENT, $req->fresh()->status);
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

    public function test_procurement_prepares_proposal_for_admin_without_approving_or_creating_delivery(): void
    {
        $secondSupplier = Supplier::create(['supplier_name' => 'Titan Distributors']);

        $req = ReplenishmentRequest::create([
            'product_id'   => $this->product->id,
            'requested_by' => $this->staff->id,
            'quantity'     => 25,
            'priority'     => 'high',
            'reason'       => 'Low shelf count after weekend rush',
            'status'       => ReplenishmentRequest::STATUS_PENDING_PROCUREMENT,
        ]);

        // Admin CANNOT bypass Procurement review by approving or rejecting directly
        $this->actingAs($this->admin)
            ->post(route('admin.replenishment-requests.approve', $req))
            ->assertSessionHasErrors('status');

        $this->actingAs($this->admin)
            ->post(route('admin.replenishment-requests.reject', $req), [
                'decision_notes' => 'Attempting to skip Procurement',
            ])
            ->assertSessionHasErrors('status');

        $this->assertSame(ReplenishmentRequest::STATUS_PENDING_PROCUREMENT, $req->fresh()->status);

        // Procurement views the Staff request and prepares a proposal
        $this->actingAs($this->procurement)
            ->get(route('procurement.replenishment-requests.show', $req))
            ->assertOk()
            ->assertSee('Prepare Replenishment Proposal');

        $expectedDate = now()->addDays(5)->toDateString();
        $this->actingAs($this->procurement)
            ->post(route('procurement.replenishment-requests.prepare', $req), [
                'proposed_supplier_id'   => $secondSupplier->id,
                'proposed_quantity'      => 20,
                'proposed_delivery_date' => $expectedDate,
                'procurement_notes'      => 'Titan Distributors has 20 units ready for immediate dispatch.',
            ])
            ->assertRedirect(route('procurement.replenishment-requests.show', $req));

        $req->refresh();
        $this->assertSame(ReplenishmentRequest::STATUS_PENDING_ADMIN, $req->status);
        $this->assertSame($secondSupplier->id, $req->proposed_supplier_id);
        $this->assertSame(20, $req->proposed_quantity);
        $this->assertSame($expectedDate, $req->proposed_delivery_date?->toDateString());
        $this->assertSame('Titan Distributors has 20 units ready for immediate dispatch.', $req->procurement_notes);
        $this->assertSame($this->procurement->id, $req->prepared_by);
        $this->assertNotNull($req->prepared_at);

        // Preparing proposal MUST NOT create a delivery or alter stock
        $this->assertSame(0, SupplierDelivery::count());
        $this->assertSame(4, $this->product->fresh()->stock_quantity);

        // Cannot prepare the same request twice
        $this->actingAs($this->procurement)
            ->post(route('procurement.replenishment-requests.prepare', $req), [
                'proposed_supplier_id'   => $this->supplier->id,
                'proposed_quantity'      => 15,
                'proposed_delivery_date' => $expectedDate,
            ])
            ->assertSessionHasErrors('status');

        // Procurement still cannot approve or reject the prepared proposal
        $this->actingAs($this->procurement)
            ->post(route('admin.replenishment-requests.approve', $req))
            ->assertRedirect(route('procurement.dashboard'));

        $this->actingAs($this->procurement)
            ->post(route('admin.replenishment-requests.reject', $req), ['decision_notes' => 'No'])
            ->assertRedirect(route('procurement.dashboard'));

        // Procurement cannot schedule a delivery while awaiting Admin approval
        $this->actingAs($this->procurement)->post(route('procurement.deliveries.store'), [
            'replenishment_request_id' => $req->id,
            'supplier_id'              => $secondSupplier->id,
            'product_id'               => $this->product->id,
            'expected_quantity'        => 20,
            'expected_delivery_date'   => $expectedDate,
        ])->assertSessionHasErrors('replenishment_request_id');
        $this->assertSame(0, SupplierDelivery::count());
    }

    public function test_complete_six_stage_replenishment_workflow_end_to_end(): void
    {
        $altSupplier = Supplier::create(['supplier_name' => 'Peak Form Wholesale']);
        $expectedDate = now()->addDays(4)->toDateString();

        // STAGE 1: Staff submits replenishment request -> enters pending_procurement
        $this->actingAs($this->staff)->post(route('staff.replenishment-requests.store'), [
            'product_id' => $this->product->id,
            'quantity'   => 30,
            'priority'   => 'urgent',
            'reason'     => 'Only 4 tubs remaining on gym floor.',
        ])->assertRedirect();

        $req = ReplenishmentRequest::firstOrFail();
        $this->assertSame(ReplenishmentRequest::STATUS_PENDING_PROCUREMENT, $req->status);

        // STAGE 2: Procurement reviews and forwards proposal -> pending_admin
        $this->actingAs($this->procurement)->post(route('procurement.replenishment-requests.prepare', $req), [
            'proposed_supplier_id'   => $altSupplier->id,
            'proposed_quantity'      => 24,
            'proposed_delivery_date' => $expectedDate,
            'procurement_notes'      => 'Confirmed 2 cases (24 tubs) with Peak Form Wholesale.',
        ])->assertRedirect(route('procurement.replenishment-requests.show', $req));

        $req->refresh();
        $this->assertSame(ReplenishmentRequest::STATUS_PENDING_ADMIN, $req->status);
        $this->assertSame(0, SupplierDelivery::count());

        // STAGE 3: Admin reviews proposal and approves -> approved
        $this->actingAs($this->admin)
            ->get(route('admin.replenishment-requests.show', $req))
            ->assertOk()
            ->assertSee('Peak Form Wholesale')
            ->assertSee('24 units')
            ->assertSee('Confirmed 2 cases (24 tubs) with Peak Form Wholesale.');

        $this->actingAs($this->admin)->post(route('admin.replenishment-requests.approve', $req), [
            'decision_notes' => 'Approved 24 units from Peak Form Wholesale.',
        ])->assertRedirect(route('admin.replenishment-requests.show', $req));

        $req->refresh();
        $this->assertSame(ReplenishmentRequest::STATUS_APPROVED, $req->status);
        $this->assertSame(24, $req->approvedQuantity());

        // STAGE 4: Procurement schedules delivery preserving approved supplier & quantity
        // Wrong supplier rejected
        $this->actingAs($this->procurement)->post(route('procurement.deliveries.store'), [
            'replenishment_request_id' => $req->id,
            'supplier_id'              => $this->supplier->id,
            'product_id'               => $this->product->id,
            'expected_quantity'        => 24,
            'expected_delivery_date'   => $expectedDate,
        ])->assertSessionHasErrors('supplier_id');

        // Exceeding approved proposed quantity (25 > 24, even though original Staff qty was 30) rejected
        $this->actingAs($this->procurement)->post(route('procurement.deliveries.store'), [
            'replenishment_request_id' => $req->id,
            'supplier_id'              => $altSupplier->id,
            'product_id'               => $this->product->id,
            'expected_quantity'        => 25,
            'expected_delivery_date'   => $expectedDate,
        ])->assertSessionHasErrors('expected_quantity');

        // Valid delivery matching approved supplier & quantity succeeds
        $this->actingAs($this->procurement)->post(route('procurement.deliveries.store'), [
            'replenishment_request_id' => $req->id,
            'supplier_id'              => $altSupplier->id,
            'product_id'               => $this->product->id,
            'expected_quantity'        => 24,
            'expected_delivery_date'   => $expectedDate,
            'supplier_reference'       => 'DR-6STAGE-01',
        ])->assertRedirect(route('procurement.deliveries.index'));

        $delivery = SupplierDelivery::where('supplier_reference', 'DR-6STAGE-01')->firstOrFail();
        $this->assertSame('Delivery Scheduled', $req->fresh()->statusLabel());

        // STAGE 5: Staff verifies physical receipt (short by 4 units -> discrepancy escalated)
        $this->actingAs($this->staff)->post(route('staff.deliveries.confirm', $delivery), [
            'actual_received_quantity' => 20,
            'discrepancy_notes'        => '4 tubs arrived damaged and were rejected at receiving.',
        ])->assertRedirect(route('staff.deliveries.index'));

        $delivery->refresh();
        $this->assertSame(SupplierDelivery::STATUS_PARTIALLY_RECEIVED, $delivery->status);
        $this->assertSame(SupplierDelivery::DISCREPANCY_OPEN, $delivery->discrepancy_status);
        $this->assertSame(24, $this->product->fresh()->stock_quantity); // 4 initial + 20 received
        $this->assertSame(1, InventoryTransaction::count());
        $this->assertSame('Partially Received', $req->fresh()->statusLabel());

        // STAGE 6: Admin monitors and resolves the discrepancy with documented notes
        $this->actingAs($this->admin)->post(route('admin.deliveries.resolve-discrepancy', $delivery), [
            'discrepancy_resolution_notes' => 'Supplier confirmed replacement of 4 damaged tubs on next drop.',
        ])->assertRedirect(route('admin.deliveries.index'));

        $delivery->refresh();
        $this->assertSame(SupplierDelivery::DISCREPANCY_RESOLVED, $delivery->discrepancy_status);
        $this->assertSame($this->admin->id, $delivery->discrepancy_resolved_by);

        // Staff sees the full proposal & decision trail on their request view
        $this->actingAs($this->staff)
            ->get(route('staff.replenishment-requests.show', $req))
            ->assertOk()
            ->assertSee('Peak Form Wholesale')
            ->assertSee('Approved 24 units from Peak Form Wholesale.')
            ->assertSee('Partially Received');
    }

    public function test_procurement_can_filter_workflow_stages_and_cannot_approve_or_reject(): void
    {
        $pendingProc = ReplenishmentRequest::create([
            'product_id'   => $this->secondProduct->id,
            'requested_by' => $this->staff->id,
            'quantity'     => 10,
            'priority'     => 'normal',
            'reason'       => 'Pending procurement review item',
            'status'       => ReplenishmentRequest::STATUS_PENDING_PROCUREMENT,
        ]);

        $approved = ReplenishmentRequest::create([
            'product_id'   => $this->product->id,
            'requested_by' => $this->staff->id,
            'quantity'     => 20,
            'priority'     => 'high',
            'reason'       => 'Approved item',
            'status'       => ReplenishmentRequest::STATUS_APPROVED,
            'reviewed_by'  => $this->admin->id,
            'reviewed_at'  => now(),
        ]);

        $rejected = ReplenishmentRequest::create([
            'product_id'     => $this->secondProduct->id,
            'requested_by'   => $this->staff->id,
            'quantity'       => 15,
            'priority'       => 'low',
            'reason'         => 'Rejected item',
            'status'         => ReplenishmentRequest::STATUS_REJECTED,
            'reviewed_by'    => $this->admin->id,
            'reviewed_at'    => now(),
            'decision_notes' => 'Not needed',
        ]);

        // Procurement index filtered by approved shows ONLY approved request
        $this->actingAs($this->procurement)
            ->get(route('procurement.replenishment-requests.index', ['status' => 'approved']))
            ->assertOk()
            ->assertSee('Whey Isolate 5lb')
            ->assertDontSee('Micronized Creatine');

        // Procurement index filtered by pending_procurement shows Staff's new request
        $this->actingAs($this->procurement)
            ->get(route('procurement.replenishment-requests.index', ['status' => 'pending_procurement']))
            ->assertOk()
            ->assertSee('Micronized Creatine')
            ->assertDontSee('Whey Isolate 5lb');

        // Procurement can view pending_procurement, approved, and rejected requests
        $this->actingAs($this->procurement)
            ->get(route('procurement.replenishment-requests.show', $approved))
            ->assertOk()
            ->assertSee('Whey Isolate 5lb');

        $this->actingAs($this->procurement)
            ->get(route('procurement.replenishment-requests.show', $pendingProc))
            ->assertOk()
            ->assertSee('Prepare Replenishment Proposal');

        $this->actingAs($this->procurement)
            ->get(route('procurement.replenishment-requests.show', $rejected))
            ->assertOk()
            ->assertSee('Not needed');

        // Procurement cannot approve or reject requests
        $this->actingAs($this->procurement)
            ->post(route('admin.replenishment-requests.approve', $pendingProc))
            ->assertRedirect(route('procurement.dashboard'));

        $this->actingAs($this->procurement)
            ->post(route('admin.replenishment-requests.reject', $pendingProc), ['decision_notes' => 'No'])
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
