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
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SupplierProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_supplier_profiles(): void
    {
        $supplier = Supplier::create(['supplier_name' => 'Alpha Labs']);

        $this->get(route('suppliers.show', $supplier->id))->assertRedirect(route('login'));
        $this->get(route('procurement.suppliers.show', $supplier))->assertRedirect(route('login'));
        $this->get(route('staff.suppliers.show', $supplier))->assertRedirect(route('login'));
    }

    public function test_role_authorization_and_action_visibility_on_supplier_profile(): void
    {
        $admin       = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $procurement = User::factory()->create(['role' => 'procurement', 'status' => 'active']);
        $staff       = User::factory()->create(['role' => 'staff', 'status' => 'active']);

        $supplier = Supplier::create([
            'supplier_name'  => 'FitSupplements PH',
            'contact_person' => 'Maria Santos',
            'email'          => 'maria@fitsupplements.ph',
            'phone_number'   => '09171234567',
            'address'        => 'Makati City, Metro Manila',
        ]);

        // Admin sees full profile + Edit + Archive/Delete
        $this->actingAs($admin)
            ->get(route('suppliers.show', $supplier->id))
            ->assertOk()
            ->assertSee('FitSupplements PH')
            ->assertSee('Maria Santos')
            ->assertSee('maria@fitsupplements.ph')
            ->assertSee('09171234567')
            ->assertSee('Makati City, Metro Manila')
            ->assertSee('Active')
            ->assertSee('Edit Supplier')
            ->assertSee('Archive / Delete');

        // Procurement sees profile + Edit + Schedule Delivery, but NO Archive/Delete or Restore
        $this->actingAs($procurement)
            ->get(route('procurement.suppliers.show', $supplier))
            ->assertOk()
            ->assertSee('FitSupplements PH')
            ->assertSee('Edit Supplier')
            ->assertSee('Schedule Delivery')
            ->assertDontSee('Archive / Delete')
            ->assertDontSee('Restore Supplier');

        // Staff sees read-only profile with NO Edit, NO Archive/Delete, NO Restore
        $this->actingAs($staff)
            ->get(route('staff.suppliers.show', $supplier))
            ->assertOk()
            ->assertSee('FitSupplements PH')
            ->assertDontSee('Edit Supplier')
            ->assertDontSee('Archive / Delete')
            ->assertDontSee('Restore Supplier');

        // Cross-role route protection preserved
        $this->actingAs($staff)->get(route('suppliers.show', $supplier->id))->assertRedirect(route('staff.dashboard'));
        $this->actingAs($procurement)->get(route('suppliers.show', $supplier->id))->assertRedirect(route('procurement.dashboard'));
    }

    public function test_supplier_profile_displays_accurate_metrics_and_isolates_other_suppliers(): void
    {
        $admin       = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $procurement = User::factory()->create(['role' => 'procurement', 'status' => 'active']);
        $staff       = User::factory()->create(['role' => 'staff', 'status' => 'active']);

        $category = Category::create(['name' => 'Protein', 'slug' => 'protein']);

        $supplierA = Supplier::create(['supplier_name' => 'Supplier Alpha']);
        $supplierB = Supplier::create(['supplier_name' => 'Supplier Beta']);

        // Supplier A products: 2 active (1 low stock, 1 healthy) + 1 archived (must not count in active products)
        $prodA1 = Product::create([
            'product_name'        => 'Alpha Whey',
            'brand'               => 'AlphaBrand',
            'category_id'         => $category->id,
            'supplier_id'         => $supplierA->id,
            'purchase_price'      => 1500.00,
            'stock_quantity'      => 3,
            'low_stock_threshold' => 5,
            'expiration_date'     => Carbon::today()->addDays(30)->toDateString(),
        ]);

        $prodA2 = Product::create([
            'product_name'        => 'Alpha Creatine',
            'brand'               => 'AlphaBrand',
            'category_id'         => $category->id,
            'supplier_id'         => $supplierA->id,
            'purchase_price'      => 900.00,
            'stock_quantity'      => 20,
            'low_stock_threshold' => 5,
            'expiration_date'     => Carbon::today()->addMonths(10)->toDateString(),
        ]);

        $archivedProdA = Product::create([
            'product_name'        => 'Archived Alpha Product',
            'brand'               => 'OldBrand',
            'category_id'         => $category->id,
            'supplier_id'         => $supplierA->id,
            'purchase_price'      => 500.00,
            'stock_quantity'      => 0,
            'low_stock_threshold' => 5,
        ]);
        $archivedProdA->delete();

        // Supplier B product (must NEVER appear on Supplier A's profile)
        $prodB = Product::create([
            'product_name'        => 'Beta Secret Mass',
            'brand'               => 'BetaBrand',
            'category_id'         => $category->id,
            'supplier_id'         => $supplierB->id,
            'purchase_price'      => 2100.00,
            'stock_quantity'      => 15,
            'low_stock_threshold' => 5,
        ]);

        // Replenishment requests
        $reqA = ReplenishmentRequest::create([
            'product_id'     => $prodA1->id,
            'requested_by'   => $staff->id,
            'quantity'       => 25,
            'priority'       => ReplenishmentRequest::PRIORITY_HIGH,
            'reason'         => 'Restock Alpha Whey',
            'status'         => ReplenishmentRequest::STATUS_APPROVED,
            'reviewed_by'    => $admin->id,
            'reviewed_at'    => now()->subDays(2),
            'decision_notes' => 'Approved for coordination',
        ]);

        $reqB = ReplenishmentRequest::create([
            'product_id'   => $prodB->id,
            'requested_by' => $staff->id,
            'quantity'     => 40,
            'priority'     => ReplenishmentRequest::PRIORITY_NORMAL,
            'reason'       => 'Restock Beta Secret Mass',
            'status'       => ReplenishmentRequest::STATUS_APPROVED,
            'reviewed_by'  => $admin->id,
            'reviewed_at'  => now()->subDay(),
        ]);

        // Deliveries for Supplier A:
        // 1 completed (received), 1 pending (future), 1 partially_received with open discrepancy, 1 delayed/overdue
        $txCompleted = InventoryTransaction::create([
            'product_id'       => $prodA1->id,
            'supplier_id'      => $supplierA->id,
            'user_id'          => $staff->id,
            'transaction_type' => 'stock_in',
            'quantity'         => 10,
            'remarks'          => 'Delivery verified',
        ]);

        SupplierDelivery::create([
            'supplier_id'              => $supplierA->id,
            'product_id'               => $prodA1->id,
            'replenishment_request_id' => $reqA->id,
            'expected_quantity'        => 10,
            'actual_received_quantity' => 10,
            'expected_delivery_date'   => Carbon::today()->subDays(3)->toDateString(),
            'supplier_reference'       => 'ALPHA-DEL-001',
            'status'                   => SupplierDelivery::STATUS_RECEIVED,
            'discrepancy_status'       => SupplierDelivery::DISCREPANCY_NONE,
            'created_by'               => $procurement->id,
            'received_by'              => $staff->id,
            'received_at'              => now()->subDays(2),
            'inventory_transaction_id' => $txCompleted->id,
        ]);

        SupplierDelivery::create([
            'supplier_id'            => $supplierA->id,
            'product_id'             => $prodA2->id,
            'expected_quantity'      => 15,
            'expected_delivery_date' => Carbon::today()->addDays(5)->toDateString(),
            'supplier_reference'     => 'ALPHA-DEL-002',
            'status'                 => SupplierDelivery::STATUS_PENDING,
            'discrepancy_status'     => SupplierDelivery::DISCREPANCY_NONE,
            'created_by'             => $procurement->id,
        ]);

        SupplierDelivery::create([
            'supplier_id'              => $supplierA->id,
            'product_id'               => $prodA1->id,
            'replenishment_request_id' => $reqA->id,
            'expected_quantity'        => 15,
            'actual_received_quantity' => 10,
            'expected_delivery_date'   => Carbon::today()->subDay()->toDateString(),
            'supplier_reference'       => 'ALPHA-DEL-003',
            'status'                   => SupplierDelivery::STATUS_PARTIALLY_RECEIVED,
            'discrepancy_status'       => SupplierDelivery::DISCREPANCY_OPEN,
            'discrepancy_notes'        => '5 tubs damaged in transit',
            'created_by'               => $procurement->id,
            'received_by'              => $staff->id,
            'received_at'              => now()->subHours(5),
        ]);

        SupplierDelivery::create([
            'supplier_id'            => $supplierA->id,
            'product_id'             => $prodA2->id,
            'expected_quantity'      => 12,
            'expected_delivery_date' => Carbon::today()->subDays(2)->toDateString(),
            'supplier_reference'     => 'ALPHA-DEL-004',
            'status'                 => SupplierDelivery::STATUS_DELAYED,
            'discrepancy_status'     => SupplierDelivery::DISCREPANCY_NONE,
            'created_by'             => $procurement->id,
        ]);

        // Unrelated delivery for Supplier B
        SupplierDelivery::create([
            'supplier_id'              => $supplierB->id,
            'product_id'               => $prodB->id,
            'replenishment_request_id' => $reqB->id,
            'expected_quantity'        => 40,
            'expected_delivery_date'   => Carbon::today()->addDays(2)->toDateString(),
            'supplier_reference'       => 'BETA-SECRET-999',
            'status'                   => SupplierDelivery::STATUS_PENDING,
            'discrepancy_status'       => SupplierDelivery::DISCREPANCY_NONE,
            'created_by'               => $procurement->id,
        ]);

        // Verify accurate metrics on Overview
        $overviewRes = $this->actingAs($admin)->get(route('suppliers.show', $supplierA->id));
        $overviewRes->assertOk();
        $metrics = $overviewRes->viewData('metrics');

        $this->assertSame(2, $metrics['active_products']);
        $this->assertSame(1, $metrics['low_stock_products']);
        $this->assertSame(4, $metrics['total_deliveries']);
        $this->assertSame(1, $metrics['completed_deliveries']);
        $this->assertSame(1, $metrics['pending_deliveries']);
        $this->assertSame(1, $metrics['partially_received']);
        $this->assertSame(1, $metrics['delayed_or_overdue']);
        $this->assertSame(1, $metrics['open_discrepancies']);
        $this->assertSame(1, $metrics['replenishment_count']);

        // Verify Products tab isolates Supplier A products only
        $this->actingAs($admin)
            ->get(route('suppliers.show', ['supplier' => $supplierA->id, 'tab' => 'products']))
            ->assertOk()
            ->assertSee('Alpha Whey')
            ->assertSee('AlphaBrand')
            ->assertDontSee('Unit Purchase Cost')
            ->assertSee('Low Stock')
            ->assertSee('Expiring Soon')
            ->assertSee('Alpha Creatine')
            ->assertDontSee('Archived Alpha Product')
            ->assertDontSee('Beta Secret Mass');

        // Verify Deliveries tab isolates Supplier A deliveries only
        $this->actingAs($admin)
            ->get(route('suppliers.show', ['supplier' => $supplierA->id, 'tab' => 'deliveries']))
            ->assertOk()
            ->assertSee('ALPHA-DEL-001')
            ->assertSee('ALPHA-DEL-002')
            ->assertSee('ALPHA-DEL-003')
            ->assertSee('ALPHA-DEL-004')
            ->assertSee('Escalated (Open)')
            ->assertDontSee('BETA-SECRET-999');

        // Verify Replenishment tab isolates Supplier A requests only
        $this->actingAs($admin)
            ->get(route('suppliers.show', ['supplier' => $supplierA->id, 'tab' => 'replenishment']))
            ->assertOk()
            ->assertSee('#' . $reqA->id)
            ->assertSee('Alpha Whey')
            ->assertDontSee('Beta Secret Mass');

        // Verify Activity History tab shows chronological delivery & receipt events without Beta leaks
        $this->actingAs($admin)
            ->get(route('suppliers.show', ['supplier' => $supplierA->id, 'tab' => 'activity']))
            ->assertOk()
            ->assertSee('ALPHA-DEL-001')
            ->assertSee('ALPHA-DEL-003')
            ->assertSee('Receipt Confirmed')
            ->assertSee('Partially Received')
            ->assertDontSee('BETA-SECRET-999');
    }

    public function test_replenishment_tab_respects_procurement_and_staff_authorization_scope(): void
    {
        $admin       = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $procurement = User::factory()->create(['role' => 'procurement', 'status' => 'active']);
        $staffOne    = User::factory()->create(['role' => 'staff', 'status' => 'active']);
        $staffTwo    = User::factory()->create(['role' => 'staff', 'status' => 'active']);

        $category = Category::create(['name' => 'Amino Acids', 'slug' => 'amino-acids']);
        $supplier = Supplier::create(['supplier_name' => 'Scoped Supplier']);
        $product  = Product::create([
            'product_name'        => 'Scoped BCAA',
            'category_id'         => $category->id,
            'supplier_id'         => $supplier->id,
            'purchase_price'      => 1000.00,
            'stock_quantity'      => 5,
            'low_stock_threshold' => 10,
        ]);

        $pendingByStaffOne = ReplenishmentRequest::create([
            'product_id'   => $product->id,
            'requested_by' => $staffOne->id,
            'quantity'     => 15,
            'priority'     => ReplenishmentRequest::PRIORITY_NORMAL,
            'reason'       => 'Staff One pending',
            'status'       => ReplenishmentRequest::STATUS_PENDING,
        ]);

        $approvedByStaffTwo = ReplenishmentRequest::create([
            'product_id'   => $product->id,
            'requested_by' => $staffTwo->id,
            'quantity'     => 30,
            'priority'     => ReplenishmentRequest::PRIORITY_HIGH,
            'reason'       => 'Staff Two approved',
            'status'       => ReplenishmentRequest::STATUS_APPROVED,
            'reviewed_by'  => $admin->id,
            'reviewed_at'  => now(),
        ]);

        // Procurement only sees Admin-approved requests (not pending)
        $procRes = $this->actingAs($procurement)
            ->get(route('procurement.suppliers.show', ['supplier' => $supplier, 'tab' => 'replenishment']));
        $procRes->assertOk()
            ->assertSee(route('procurement.replenishment-requests.show', $approvedByStaffTwo))
            ->assertDontSee(route('procurement.replenishment-requests.show', $pendingByStaffOne));
        $this->assertSame(
            [$approvedByStaffTwo->id],
            $procRes->viewData('replenishmentRequests')->pluck('id')->all()
        );

        // Staff One only sees their own request (not Staff Two's request)
        $staffRes = $this->actingAs($staffOne)
            ->get(route('staff.suppliers.show', ['supplier' => $supplier, 'tab' => 'replenishment']));
        $staffRes->assertOk()
            ->assertSee(route('staff.replenishment-requests.show', $pendingByStaffOne))
            ->assertDontSee(route('staff.replenishment-requests.show', $approvedByStaffTwo));
        $this->assertSame(
            [$pendingByStaffOne->id],
            $staffRes->viewData('replenishmentRequests')->pluck('id')->all()
        );
    }

    public function test_archived_supplier_profile_accessible_to_admin_and_blocked_for_other_roles(): void
    {
        $admin       = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $procurement = User::factory()->create(['role' => 'procurement', 'status' => 'active']);
        $staff       = User::factory()->create(['role' => 'staff', 'status' => 'active']);

        $supplier = Supplier::create(['supplier_name' => 'Legacy Nutrition']);
        $supplier->delete();

        // Admin can inspect archived supplier profile and sees Restore action
        $this->actingAs($admin)
            ->get(route('suppliers.show', $supplier->id))
            ->assertOk()
            ->assertSee('Legacy Nutrition')
            ->assertSee('Archived')
            ->assertSee('Restore Supplier')
            ->assertDontSee('Edit Supplier');

        // Procurement and Staff cannot open archived supplier profiles
        $this->actingAs($procurement)
            ->get(route('procurement.suppliers.show', $supplier->id))
            ->assertNotFound();

        $this->actingAs($staff)
            ->get(route('staff.suppliers.show', $supplier->id))
            ->assertNotFound();
    }

    public function test_supplier_profile_renders_clean_empty_states_and_index_has_view_profile_links(): void
    {
        $admin       = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $procurement = User::factory()->create(['role' => 'procurement', 'status' => 'active']);
        $staff       = User::factory()->create(['role' => 'staff', 'status' => 'active']);

        $supplier = Supplier::create(['supplier_name' => 'Fresh Empty Supplier']);

        // Index pages show View Profile
        $this->actingAs($admin)->get(route('suppliers.index'))->assertOk()->assertSee('View Profile');
        $this->actingAs($procurement)->get(route('procurement.suppliers.index'))->assertOk()->assertSee('View Profile');
        $this->actingAs($staff)->get(route('staff.suppliers.index'))->assertOk()->assertSee('View Profile');

        // Empty states across all tabs
        $this->actingAs($admin)
            ->get(route('suppliers.show', ['supplier' => $supplier->id, 'tab' => 'products']))
            ->assertOk()
            ->assertSee('No active products associated with this supplier');

        $this->actingAs($admin)
            ->get(route('suppliers.show', ['supplier' => $supplier->id, 'tab' => 'deliveries']))
            ->assertOk()
            ->assertSee('No supplier deliveries recorded');

        $this->actingAs($admin)
            ->get(route('suppliers.show', ['supplier' => $supplier->id, 'tab' => 'replenishment']))
            ->assertOk()
            ->assertSee('No replenishment activity found');

        $this->actingAs($admin)
            ->get(route('suppliers.show', ['supplier' => $supplier->id, 'tab' => 'activity']))
            ->assertOk()
            ->assertSee('No activity recorded for this supplier');
    }
}
