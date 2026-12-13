<?php

namespace Tests\Feature;

use App\Models\Supplier;
use App\Models\SupplierRecommendation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SupplierRecommendationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $procurement;
    protected User $staff;
    protected Supplier $existingSupplier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name'     => 'Master Admin',
            'email'    => 'sr_admin@example.com',
            'password' => Hash::make('password123'),
            'role'     => 'admin',
            'status'   => 'active',
        ]);

        $this->procurement = User::create([
            'name'     => 'Procurement Lead',
            'email'    => 'sr_proc@example.com',
            'password' => Hash::make('password123'),
            'role'     => 'procurement',
            'status'   => 'active',
        ]);

        $this->staff = User::create([
            'name'     => 'Inventory Staff',
            'email'    => 'sr_staff@example.com',
            'password' => Hash::make('password123'),
            'role'     => 'staff',
            'status'   => 'active',
        ]);

        $this->existingSupplier = Supplier::create([
            'supplier_name'  => 'FitSupplements PH',
            'contact_person' => 'Carlos Cruz',
            'phone_number'   => '09171112222',
            'email'          => 'carlos@fitsupplements.test',
            'address'        => 'Makati City',
        ]);
    }

    public function test_procurement_is_blocked_with_403_from_direct_supplier_creation_and_staff_cannot_create_suppliers(): void
    {
        // Procurement gets 403 on GET /procurement/suppliers/create and POST /procurement/suppliers
        $this->actingAs($this->procurement)
            ->get(route('procurement.suppliers.create'))
            ->assertForbidden();

        $this->actingAs($this->procurement)
            ->post(route('procurement.suppliers.store'), [
                'supplier_name' => 'Bypass Supplier',
            ])
            ->assertForbidden();

        // Procurement also blocked from Admin supplier creation endpoints
        $this->actingAs($this->procurement)
            ->get(route('suppliers.create'))
            ->assertRedirect(route('procurement.dashboard'));

        $this->actingAs($this->procurement)
            ->post(route('suppliers.store'), ['supplier_name' => 'Bypass Supplier'])
            ->assertRedirect(route('procurement.dashboard'));

        // Staff cannot create suppliers via Admin or Procurement routes
        $this->actingAs($this->staff)
            ->get(route('suppliers.create'))
            ->assertRedirect(route('staff.dashboard'));

        $this->actingAs($this->staff)
            ->post(route('suppliers.store'), ['supplier_name' => 'Staff Supplier'])
            ->assertRedirect(route('staff.dashboard'));

        $this->actingAs($this->staff)
            ->post(route('procurement.supplier-recommendations.store'), [
                'supplier_name' => 'Staff Recommended Supplier',
                'reason'        => 'Staff should not submit procurement recommendations',
            ])
            ->assertRedirect(route('staff.dashboard'));

        $this->assertSame(1, Supplier::count());
        $this->assertSame(0, SupplierRecommendation::count());
    }

    public function test_procurement_can_submit_recommendation_and_admin_can_approve_to_create_official_supplier(): void
    {
        $this->actingAs($this->procurement)
            ->get(route('procurement.supplier-recommendations.create'))
            ->assertOk()
            ->assertSee('Recommend New Supplier');

        $this->actingAs($this->procurement)
            ->post(route('procurement.supplier-recommendations.store'), [
                'supplier_name'  => 'Apex Muscle Wholesale',
                'contact_person' => 'Elena Reyes',
                'phone_number'   => '09178889999',
                'email'          => 'elena@apexmuscle.test',
                'address'        => 'Taguig City, Metro Manila',
                'reason'         => 'Reliable backup distributor with fast 2-day turnaround for Whey Isolate.',
            ])
            ->assertRedirect(route('procurement.supplier-recommendations.index'));

        // Recommendation exists, but official suppliers table MUST NOT be modified yet
        $rec = SupplierRecommendation::firstOrFail();
        $this->assertSame(SupplierRecommendation::STATUS_PENDING, $rec->status);
        $this->assertSame($this->procurement->id, $rec->recommended_by);
        $this->assertDatabaseMissing('suppliers', ['supplier_name' => 'Apex Muscle Wholesale']);

        // Procurement cannot approve or reject its own recommendation
        $this->actingAs($this->procurement)
            ->post(route('admin.supplier-recommendations.approve', $rec))
            ->assertRedirect(route('procurement.dashboard'));

        // Admin reviews and approves recommendation
        $this->actingAs($this->admin)
            ->get(route('admin.supplier-recommendations.index'))
            ->assertOk()
            ->assertSee('Apex Muscle Wholesale');

        $this->actingAs($this->admin)
            ->get(route('admin.supplier-recommendations.show', $rec))
            ->assertOk()
            ->assertSee('Elena Reyes')
            ->assertSee('Approve &amp; Create Official Supplier', false);

        $this->actingAs($this->admin)
            ->post(route('admin.supplier-recommendations.approve', $rec), [
                'review_notes' => 'Verified business credentials; approved as official supplier.',
            ])
            ->assertRedirect(route('admin.supplier-recommendations.show', $rec));

        $rec->refresh();
        $this->assertSame(SupplierRecommendation::STATUS_APPROVED, $rec->status);
        $this->assertSame($this->admin->id, $rec->reviewed_by);
        $this->assertNotNull($rec->reviewed_at);
        $this->assertNotNull($rec->approved_supplier_id);

        // Official supplier created with exact proposed details
        $this->assertDatabaseHas('suppliers', [
            'id'             => $rec->approved_supplier_id,
            'supplier_name'  => 'Apex Muscle Wholesale',
            'contact_person' => 'Elena Reyes',
            'phone_number'   => '09178889999',
            'email'          => 'elena@apexmuscle.test',
            'address'        => 'Taguig City, Metro Manila',
        ]);

        // Duplicate approval is blocked
        $this->actingAs($this->admin)
            ->post(route('admin.supplier-recommendations.approve', $rec))
            ->assertSessionHasErrors('status');
    }

    public function test_admin_can_reject_recommendation_with_mandatory_reason_without_creating_supplier(): void
    {
        $rec = SupplierRecommendation::create([
            'supplier_name'  => 'Unverified Supplement Co',
            'contact_person' => 'Unknown Rep',
            'reason'         => 'Low unit cost offer.',
            'status'         => SupplierRecommendation::STATUS_PENDING,
            'recommended_by' => $this->procurement->id,
        ]);

        // Rejection without reason fails validation
        $this->actingAs($this->admin)
            ->post(route('admin.supplier-recommendations.reject', $rec), [
                'review_notes' => '',
            ])
            ->assertSessionHasErrors('review_notes');

        $this->assertSame(SupplierRecommendation::STATUS_PENDING, $rec->fresh()->status);

        // Rejection with reason succeeds
        $this->actingAs($this->admin)
            ->post(route('admin.supplier-recommendations.reject', $rec), [
                'review_notes' => 'Supplier lacks FDA registration documents.',
            ])
            ->assertRedirect(route('admin.supplier-recommendations.show', $rec));

        $rec->refresh();
        $this->assertSame(SupplierRecommendation::STATUS_REJECTED, $rec->status);
        $this->assertSame($this->admin->id, $rec->reviewed_by);
        $this->assertNull($rec->approved_supplier_id);
        $this->assertDatabaseMissing('suppliers', ['supplier_name' => 'Unverified Supplement Co']);
    }

    public function test_duplicate_supplier_creation_is_prevented_across_recommendations_and_admin_approval(): void
    {
        // Procurement cannot recommend a supplier whose name already exists (case-insensitive)
        $this->actingAs($this->procurement)
            ->post(route('procurement.supplier-recommendations.store'), [
                'supplier_name' => '  fitsupplements ph  ',
                'reason'        => 'Attempting duplicate recommendation.',
            ])
            ->assertSessionHasErrors('supplier_name');

        // Even if a pending recommendation existed before Admin created the same supplier, approval must block duplicate
        $rec = SupplierRecommendation::create([
            'supplier_name'  => 'FitSupplements PH',
            'reason'         => 'Pre-existing duplicate name.',
            'status'         => SupplierRecommendation::STATUS_PENDING,
            'recommended_by' => $this->procurement->id,
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.supplier-recommendations.approve', $rec))
            ->assertSessionHasErrors('supplier_name');

        $this->assertSame(SupplierRecommendation::STATUS_PENDING, $rec->fresh()->status);
        $this->assertSame(1, Supplier::count());

        // Admin direct creation also prevents duplicate names
        $this->actingAs($this->admin)
            ->post(route('suppliers.store'), [
                'supplier_name' => 'FITSUPPLEMENTS PH',
            ])
            ->assertSessionHasErrors('supplier_name');

        // Existing Admin creation of a unique supplier still works cleanly
        $this->actingAs($this->admin)
            ->post(route('suppliers.store'), [
                'supplier_name'  => 'Metro Gym Distributors',
                'contact_person' => 'Mark Tan',
            ])
            ->assertRedirect(route('suppliers.index'));

        $this->assertDatabaseHas('suppliers', ['supplier_name' => 'Metro Gym Distributors']);
    }
}
