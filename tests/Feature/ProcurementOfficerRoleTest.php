<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProcurementOfficerRoleTest extends TestCase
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
            'name'     => 'Primary Admin',
            'email'    => 'proc_test_admin@example.com',
            'password' => Hash::make('password123'),
            'role'     => 'admin',
            'status'   => 'active',
        ]);

        $this->staff = User::create([
            'name'     => 'Counter Staff',
            'email'    => 'proc_test_staff@example.com',
            'password' => Hash::make('password123'),
            'role'     => 'staff',
            'status'   => 'active',
        ]);

        $this->procurement = User::create([
            'name'     => 'Elena Procurement',
            'email'    => 'proc_officer@example.com',
            'password' => Hash::make('password123'),
            'role'     => 'procurement',
            'status'   => 'active',
        ]);

        $this->category = Category::create([
            'name' => 'Proteins',
            'slug' => 'proteins',
        ]);

        $this->supplier = Supplier::create([
            'supplier_name'  => 'Peak Nutrition Supply',
            'contact_person' => 'Carlos Cruz',
            'phone_number'   => '09171234567',
            'email'          => 'supply@peaknutrition.test',
            'address'        => '123 Gym Ave',
        ]);

        $this->product = Product::create([
            'product_name'        => 'Gold Standard Whey',
            'brand'               => 'Optimum Nutrition',
            'category_id'         => $this->category->id,
            'supplier_id'         => $this->supplier->id,
            'purchase_price'      => 2200,
            'stock_quantity'      => 4,
            'low_stock_threshold' => 10,
            'expiration_date'     => now()->addDays(30)->toDateString(),
        ]);
    }

    public function test_active_procurement_officer_can_login_and_reaches_procurement_dashboard(): void
    {
        $response = $this->post('/login', [
            'email'    => $this->procurement->email,
            'password' => 'password123',
        ]);

        $response->assertRedirect('/procurement/dashboard');
        $this->assertAuthenticatedAs($this->procurement);

        $this->actingAs($this->procurement)
            ->get('/procurement/dashboard')
            ->assertOk()
            ->assertSee('Procurement Dashboard')
            ->assertSee('Gold Standard Whey')
            ->assertSee('Peak Nutrition Supply');
    }

    public function test_inactive_procurement_officer_cannot_login_or_access_protected_pages(): void
    {
        $inactive = User::create([
            'name'     => 'Inactive Officer',
            'email'    => 'inactive_proc@example.com',
            'password' => Hash::make('password123'),
            'role'     => 'procurement',
            'status'   => 'inactive',
        ]);

        $this->post('/login', [
            'email'    => $inactive->email,
            'password' => 'password123',
        ])->assertRedirect('/login')
          ->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->actingAs($inactive)
            ->get('/procurement/dashboard')
            ->assertRedirect('/login');
    }

    public function test_procurement_officer_can_view_dashboard_and_read_only_product_catalog(): void
    {
        $this->actingAs($this->procurement)
            ->get(route('procurement.products.index'))
            ->assertOk()
            ->assertSee('Gold Standard Whey')
            ->assertSee('Peak Nutrition Supply');

        $this->actingAs($this->procurement)
            ->get(route('procurement.products.show', $this->product))
            ->assertOk()
            ->assertSee('Gold Standard Whey')
            ->assertSee('Carlos Cruz');
    }

    public function test_procurement_officer_has_read_only_supplier_access_and_cannot_create_edit_or_delete_suppliers(): void
    {
        // Read-only directory and profile access allowed
        $this->actingAs($this->procurement)
            ->get(route('procurement.suppliers.index'))
            ->assertOk()
            ->assertSee('Peak Nutrition Supply')
            ->assertDontSee('Add Supplier');

        $this->actingAs($this->procurement)
            ->get(route('procurement.suppliers.show', $this->supplier))
            ->assertOk()
            ->assertSee('Peak Nutrition Supply')
            ->assertDontSee('Edit Supplier')
            ->assertDontSee('Archive / Delete');

        // Procurement-scoped supplier create/edit routes must not exist
        $this->actingAs($this->procurement)
            ->get('/procurement/suppliers/create')
            ->assertNotFound();

        $this->actingAs($this->procurement)
            ->post('/procurement/suppliers', [
                'supplier_name' => 'Unauthorized Supplier',
            ])
            ->assertStatus(405);

        $this->actingAs($this->procurement)
            ->get('/procurement/suppliers/' . $this->supplier->id . '/edit')
            ->assertNotFound();

        $this->actingAs($this->procurement)
            ->put('/procurement/suppliers/' . $this->supplier->id, [
                'supplier_name' => 'Tampered Supplier',
            ])
            ->assertStatus(405);

        // Admin supplier CRUD routes remain strictly blocked for Procurement
        $this->actingAs($this->procurement)
            ->get(route('suppliers.create'))
            ->assertRedirect(route('procurement.dashboard'));

        $this->actingAs($this->procurement)
            ->post(route('suppliers.store'), [
                'supplier_name' => 'Admin Route Bypass Supplier',
            ])
            ->assertRedirect(route('procurement.dashboard'));

        $this->actingAs($this->procurement)
            ->put(route('suppliers.update', $this->supplier->id), [
                'supplier_name' => 'Admin Route Tampered',
            ])
            ->assertRedirect(route('procurement.dashboard'));

        $this->assertDatabaseMissing('suppliers', ['supplier_name' => 'Unauthorized Supplier']);
        $this->assertDatabaseMissing('suppliers', ['supplier_name' => 'Admin Route Bypass Supplier']);
        $this->assertDatabaseHas('suppliers', ['id' => $this->supplier->id, 'supplier_name' => 'Peak Nutrition Supply']);
    }

    public function test_procurement_officer_cannot_archive_or_restore_suppliers(): void
    {
        // Admin archive/delete endpoint must redirect away and leave supplier intact
        $this->actingAs($this->procurement)
            ->delete(route('suppliers.destroy', $this->supplier->id))
            ->assertRedirect(route('procurement.dashboard'));

        $this->assertDatabaseHas('suppliers', [
            'id'         => $this->supplier->id,
            'deleted_at' => null,
        ]);

        // Even if an Admin archives a supplier, Procurement Officer cannot restore it
        $this->supplier->delete();
        $this->actingAs($this->procurement)
            ->patch(route('suppliers.restore', $this->supplier->id))
            ->assertRedirect(route('procurement.dashboard'));

        $this->assertSoftDeleted('suppliers', ['id' => $this->supplier->id]);

        // Direct DELETE to /procurement/suppliers/{id} is not allowed (405 Method Not Allowed)
        $this->actingAs($this->procurement)
            ->delete('/procurement/suppliers/' . $this->supplier->id)
            ->assertStatus(405);
    }

    public function test_procurement_officer_can_view_and_export_inventory_reports(): void
    {
        $this->actingAs($this->procurement)
            ->get(route('procurement.reports.index'))
            ->assertOk()
            ->assertSee('Procurement &amp; Inventory Reports', false)
            ->assertSee('Gold Standard Whey');

        $exportResponse = $this->actingAs($this->procurement)
            ->get(route('procurement.reports.export'));

        $exportResponse->assertOk();
        $this->assertStringContainsString('text/csv', (string) $exportResponse->headers->get('content-type'));
        $csvContent = $exportResponse->streamedContent();
        $this->assertStringContainsString('Gold Standard Whey', $csvContent);
        $this->assertStringContainsString('Peak Nutrition Supply', $csvContent);
    }

    public function test_procurement_officer_can_update_own_profile_and_password(): void
    {
        $this->actingAs($this->procurement)
            ->get(route('procurement.account.index'))
            ->assertOk()
            ->assertDontSee('name="position"', false);

        $this->actingAs($this->procurement)
            ->put(route('procurement.account.update'), [
                'name'  => 'Elena P. Reyes',
                'email' => 'elena.reyes@example.com',
            ])
            ->assertRedirect(route('procurement.account.index'));

        $this->procurement->refresh();
        $this->assertEquals('Elena P. Reyes', $this->procurement->name);
        $this->assertEquals('elena.reyes@example.com', $this->procurement->email);

        $this->actingAs($this->procurement)
            ->put(route('procurement.account.password.update'), [
                'current_password'      => 'password123',
                'password'              => 'newsecret123',
                'password_confirmation' => 'newsecret123',
            ])
            ->assertRedirect(route('procurement.account.index'));

        $this->procurement->refresh();
        $this->assertTrue(Hash::check('newsecret123', $this->procurement->password));
    }

    public function test_procurement_officer_cannot_perform_stock_movements_or_modify_products(): void
    {
        $initialStock = $this->product->stock_quantity;

        // Admin stock movement routes blocked
        $this->actingAs($this->procurement)->get('/inventory')->assertRedirect(route('procurement.dashboard'));
        $this->actingAs($this->procurement)->post('/inventory/stock-in', [
            'product_id' => $this->product->id,
            'quantity'   => 10,
            'remarks'    => 'Unauthorized',
        ])->assertRedirect(route('procurement.dashboard'));
        $this->actingAs($this->procurement)->post('/inventory/stock-out', [
            'product_id' => $this->product->id,
            'quantity'   => 2,
            'remarks'    => 'Unauthorized',
        ])->assertRedirect(route('procurement.dashboard'));
        $this->actingAs($this->procurement)->post('/inventory/adjust', [
            'product_id'   => $this->product->id,
            'new_quantity' => 50,
            'reason'       => 'System Entry Correction',
            'remarks'      => 'Unauthorized',
        ])->assertRedirect(route('procurement.dashboard'));

        // Staff stock movement routes blocked
        $this->actingAs($this->procurement)->get('/staff/inventory')->assertRedirect(route('procurement.dashboard'));
        $this->actingAs($this->procurement)->post('/staff/inventory/stock-in', [
            'product_id' => $this->product->id,
            'quantity'   => 10,
            'remarks'    => 'Unauthorized',
        ])->assertRedirect(route('procurement.dashboard'));
        $this->actingAs($this->procurement)->post('/staff/inventory/stock-out', [
            'product_id' => $this->product->id,
            'quantity'   => 2,
            'reason'     => 'Other',
            'remarks'    => 'Unauthorized',
        ])->assertRedirect(route('procurement.dashboard'));
        $this->actingAs($this->procurement)->post('/staff/inventory/adjust', [
            'product_id'   => $this->product->id,
            'new_quantity' => 50,
            'reason'       => 'System Entry Correction',
            'remarks'      => 'Unauthorized',
        ])->assertRedirect(route('procurement.dashboard'));

        // Product CRUD routes blocked
        $this->actingAs($this->procurement)->get('/products/create')->assertRedirect(route('procurement.dashboard'));
        $this->actingAs($this->procurement)->post('/products', [
            'product_name' => 'Unauthorized Product',
        ])->assertRedirect(route('procurement.dashboard'));
        $this->actingAs($this->procurement)->put('/products/' . $this->product->id, [
            'product_name' => 'Hacked Name',
        ])->assertRedirect(route('procurement.dashboard'));
        $this->actingAs($this->procurement)->delete('/products/' . $this->product->id)
            ->assertRedirect(route('procurement.dashboard'));

        $this->product->refresh();
        $this->assertEquals($initialStock, $this->product->stock_quantity);
        $this->assertEquals('Gold Standard Whey', $this->product->product_name);
    }

    public function test_procurement_officer_cannot_access_admin_or_staff_restricted_routes(): void
    {
        // Admin-only routes
        $this->actingAs($this->procurement)->get('/dashboard')->assertRedirect(route('procurement.dashboard'));
        $this->actingAs($this->procurement)->get('/admin/dashboard')->assertRedirect(route('procurement.dashboard'));
        $this->actingAs($this->procurement)->get('/categories')->assertRedirect(route('procurement.dashboard'));
        $this->actingAs($this->procurement)->post('/categories', ['name' => 'Blocked'])->assertRedirect(route('procurement.dashboard'));
        $this->actingAs($this->procurement)->get('/admin/staff')->assertRedirect(route('procurement.dashboard'));
        $this->actingAs($this->procurement)->post('/admin/staff', ['name' => 'Blocked'])->assertStatus(405);
        $this->actingAs($this->procurement)->get('/settings')->assertRedirect(route('procurement.dashboard'));
        $this->actingAs($this->procurement)->put('/settings/gym', ['gym_name' => 'Hacked'])->assertRedirect(route('procurement.dashboard'));
        $this->actingAs($this->procurement)->post('/admin/authorization-codes')->assertRedirect(route('procurement.dashboard'));

        // Staff-only routes
        $this->actingAs($this->procurement)->get('/staff/dashboard')->assertRedirect(route('procurement.dashboard'));
        $this->actingAs($this->procurement)->get('/staff/products')->assertRedirect(route('procurement.dashboard'));
        $this->actingAs($this->procurement)->get('/staff/suppliers')->assertRedirect(route('procurement.dashboard'));
        $this->actingAs($this->procurement)->get('/staff/account')->assertRedirect(route('procurement.dashboard'));
    }

    public function test_admin_and_staff_cannot_access_procurement_routes(): void
    {
        $this->actingAs($this->admin)
            ->get('/procurement/dashboard')
            ->assertRedirect(route('admin.dashboard'));

        $this->actingAs($this->admin)
            ->get('/procurement/suppliers')
            ->assertRedirect(route('admin.dashboard'));

        $this->actingAs($this->staff)
            ->get('/procurement/dashboard')
            ->assertRedirect(route('staff.dashboard'));

        $this->actingAs($this->staff)
            ->get('/procurement/reports')
            ->assertRedirect(route('staff.dashboard'));
    }

    public function test_admin_can_create_edit_toggle_and_reset_procurement_officer_accounts_and_public_register_blocks_procurement(): void
    {
        // Public /register must reject account_type=procurement
        $this->post('/register', [
            'account_type'          => 'procurement',
            'first_name'            => 'Public',
            'last_name'             => 'Attempt',
            'email'                 => 'public_proc@example.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect('/login');

        $created = User::where('email', 'public_proc@example.com')->firstOrFail();
        $this->assertEquals('procurement', $created->role);
        $this->assertEquals('inactive', $created->status);

        // Inactive Procurement account cannot access protected pages
        $this->actingAs($created)
            ->get(route('procurement.dashboard'))
            ->assertRedirect('/login');

        // Admin activates the Procurement Officer account
        $this->actingAs($this->admin)
            ->patch(route('admin.staff.toggle-status', $created))
            ->assertRedirect(route('admin.staff.index'));
        $this->assertEquals('active', $created->fresh()->status);

        // Admin edit view omits Job Position / Title input
        $this->actingAs($this->admin)
            ->get(route('admin.staff.edit', $created))
            ->assertOk()
            ->assertDontSee('name="position"', false);

        $this->actingAs($this->admin)
            ->put(route('admin.staff.update', $created), [
                'name'   => 'Marco D. Buyer',
                'email'  => 'marco.proc@example.com',
                'role'   => 'procurement',
                'status' => 'active',
            ])
            ->assertRedirect(route('admin.staff.index'));

        $created->refresh();
        $this->assertEquals('Marco D. Buyer', $created->name);
        $this->assertEquals('procurement', $created->role);

        // Admin toggles status (deactivate -> reactivate)
        $this->actingAs($this->admin)
            ->patch(route('admin.staff.toggle-status', $created))
            ->assertRedirect(route('admin.staff.index'));
        $this->assertEquals('inactive', $created->fresh()->status);

        $this->actingAs($this->admin)
            ->patch(route('admin.staff.toggle-status', $created))
            ->assertRedirect(route('admin.staff.index'));
        $this->assertEquals('active', $created->fresh()->status);

        // Admin resets password securely
        $this->actingAs($this->admin)
            ->put(route('admin.staff.reset-password', $created), [
                'password'              => 'resetpass123',
                'password_confirmation' => 'resetpass123',
            ])
            ->assertRedirect(route('admin.staff.index'));
        $this->assertTrue(Hash::check('resetpass123', $created->fresh()->password));
    }

    public function test_procurement_navigation_shows_only_authorized_links(): void
    {
        $html = $this->actingAs($this->procurement)
            ->get(route('procurement.dashboard'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('Procurement Menu', $html);
        $this->assertStringContainsString(route('procurement.dashboard'), $html);
        $this->assertStringContainsString(route('procurement.products.index'), $html);
        $this->assertStringContainsString(route('procurement.suppliers.index'), $html);
        $this->assertStringContainsString(route('procurement.reports.index'), $html);
        $this->assertStringContainsString(route('procurement.account.index'), $html);

        $this->assertStringNotContainsString(route('inventory.index'), $html);
        $this->assertStringNotContainsString(route('staff.inventory.index'), $html);
        $this->assertStringNotContainsString(route('categories.index'), $html);
        $this->assertStringNotContainsString(route('admin.staff.index'), $html);
        $this->assertStringNotContainsString(route('settings.index'), $html);

        // Verify all three roles display their clean workspace role labels
        $this->assertStringContainsString('Procurement Officer Workspace', $html);
        $this->assertStringContainsString('Procurement Officer', $html);

        $staffHtml = $this->actingAs($this->staff)
            ->get(route('staff.account.index'))
            ->assertOk()
            ->assertDontSee('name="position"', false)
            ->getContent();
        $this->assertStringContainsString('Staff Workspace', $staffHtml);

        $adminHtml = $this->actingAs($this->admin)
            ->get(route('admin.staff.index'))
            ->assertOk()
            ->assertDontSee('Position / Title')
            ->getContent();
        $this->assertStringContainsString('Administrator Workspace', $adminHtml);
    }
}
