<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseStatusAndArchiveIntegrityTest extends TestCase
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

        $this->admin = User::factory()->create([
            'name'     => 'Admin Tester',
            'email'    => 'admin.audit@example.com',
            'password' => Hash::make('password123'),
            'role'     => 'admin',
            'status'   => 'active',
        ]);

        $this->staff = User::factory()->create([
            'name'     => 'Staff Tester',
            'email'    => 'staff.audit@example.com',
            'password' => Hash::make('password123'),
            'role'     => 'staff',
            'status'   => 'active',
        ]);

        $this->procurement = User::factory()->create([
            'name'     => 'Procurement Tester',
            'email'    => 'proc.audit@example.com',
            'password' => Hash::make('password123'),
            'role'     => 'procurement',
            'status'   => 'active',
        ]);

        $this->category = Category::create([
            'name'        => 'Protein Audit',
            'slug'        => 'protein-audit',
            'description' => 'Audit category',
        ]);

        $this->supplier = Supplier::create([
            'supplier_name'  => 'Audit Nutrition Supply',
            'contact_person' => 'Jane Doe',
            'phone_number'   => '09171234567',
            'email'          => 'supplier.audit@example.com',
        ]);
    }

    public function test_admin_can_archive_and_restore_product_preserving_history(): void
    {
        $product = Product::create([
            'product_name'        => 'Isolate Whey Audit',
            'brand'               => 'Optimum',
            'category_id'         => $this->category->id,
            'supplier_id'         => $this->supplier->id,
            'purchase_price'      => 2100.00,
            'stock_quantity'      => 18,
            'low_stock_threshold' => 5,
        ]);

        $tx = InventoryTransaction::create([
            'product_id'       => $product->id,
            'user_id'          => $this->admin->id,
            'supplier_id'      => $this->supplier->id,
            'transaction_type' => 'stock_in',
            'quantity'         => 18,
            'remarks'          => 'Initial audit stock',
        ]);

        // Archiving product with history soft-deletes it
        $this->actingAs($this->admin)
            ->delete(route('products.destroy', $product))
            ->assertRedirect(route('products.index'));

        $this->assertSoftDeleted('products', ['id' => $product->id]);
        $this->assertDatabaseHas('inventory_transactions', ['id' => $tx->id, 'product_id' => $product->id]);

        // Hidden from active tab, visible on archived tab
        $this->actingAs($this->admin)
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee('0 Products Registered')
            ->assertSee('No products found.')
            ->assertSee('Archived Products (1)');

        // Fresh load without flash message confirms product is absent from active catalog
        $this->actingAs($this->admin)
            ->get(route('products.index'))
            ->assertOk()
            ->assertDontSee('Isolate Whey Audit');

        $this->actingAs($this->admin)
            ->get(route('products.index', ['tab' => 'archived']))
            ->assertOk()
            ->assertSee('Isolate Whey Audit')
            ->assertSee('Restore');

        // Non-admin cannot restore
        $this->actingAs($this->staff)
            ->patch(route('products.restore', $product->id))
            ->assertRedirect(route('staff.dashboard'));

        $this->actingAs($this->procurement)
            ->patch(route('products.restore', $product->id))
            ->assertRedirect(route('procurement.dashboard'));

        // Admin restores archived product (deleted_at returns to NULL, stock & history intact)
        $this->actingAs($this->admin)
            ->patch(route('products.restore', $product->id))
            ->assertRedirect(route('products.index'))
            ->assertSessionHas('success');

        $restored = Product::find($product->id);
        $this->assertNotNull($restored);
        $this->assertNull($restored->deleted_at);
        $this->assertSame(18, $restored->stock_quantity);
        $this->assertDatabaseHas('inventory_transactions', ['id' => $tx->id, 'product_id' => $product->id]);

        $this->actingAs($this->admin)
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee('Isolate Whey Audit');
    }

    public function test_category_cannot_be_deleted_when_archived_products_reference_it(): void
    {
        $product = Product::create([
            'product_name'        => 'Archived Category Guard Product',
            'brand'               => 'GuardBrand',
            'category_id'         => $this->category->id,
            'supplier_id'         => $this->supplier->id,
            'purchase_price'      => 1500.00,
            'stock_quantity'      => 10,
            'low_stock_threshold' => 3,
        ]);

        // Soft-delete the only product in this category
        $product->delete();
        $this->assertSoftDeleted('products', ['id' => $product->id]);

        // Attempting to delete the category must fail cleanly with a validation error
        $this->actingAs($this->admin)
            ->delete(route('categories.destroy', $this->category))
            ->assertRedirect(route('categories.index'))
            ->assertSessionHasErrors('category');

        $this->assertDatabaseHas('categories', ['id' => $this->category->id]);
    }

    public function test_archived_supplier_relationship_remains_accessible_on_product(): void
    {
        $product = Product::create([
            'product_name'        => 'Creatine Supplier Link',
            'brand'               => 'MuscleTech',
            'category_id'         => $this->category->id,
            'supplier_id'         => $this->supplier->id,
            'purchase_price'      => 950.00,
            'stock_quantity'      => 12,
            'low_stock_threshold' => 4,
        ]);

        // Archive the linked supplier via SupplierController::destroy
        $this->actingAs($this->admin)
            ->delete(route('suppliers.destroy', $this->supplier->id))
            ->assertRedirect(route('suppliers.index'));

        $this->assertSoftDeleted('suppliers', ['id' => $this->supplier->id]);

        // Product::supplier() must still resolve the archived supplier
        $freshProduct = Product::with('supplier')->findOrFail($product->id);
        $this->assertNotNull($freshProduct->supplier);
        $this->assertSame('Audit Nutrition Supply', $freshProduct->supplier->supplier_name);
        $this->assertTrue($freshProduct->supplier->trashed());

        // Products index displays the supplier name with (Archived) marker
        $this->actingAs($this->admin)
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee('Audit Nutrition Supply')
            ->assertSee('(Archived)');
    }

    public function test_user_deactivation_and_reactivation_persist_and_preserve_history(): void
    {
        $product = Product::create([
            'product_name'        => 'Staff History Product',
            'brand'               => 'Xtend',
            'category_id'         => $this->category->id,
            'supplier_id'         => $this->supplier->id,
            'purchase_price'      => 1100.00,
            'stock_quantity'      => 5,
            'low_stock_threshold' => 2,
        ]);

        $tx = InventoryTransaction::create([
            'product_id'       => $product->id,
            'user_id'          => $this->staff->id,
            'supplier_id'      => $this->supplier->id,
            'transaction_type' => 'stock_in',
            'quantity'         => 5,
            'remarks'          => 'Logged before deactivation',
        ]);

        // Deactivate staff user
        $this->actingAs($this->admin)
            ->patch(route('admin.staff.toggle-status', $this->staff))
            ->assertRedirect(route('admin.staff.index'));

        $this->assertDatabaseHas('users', [
            'id'     => $this->staff->id,
            'status' => 'inactive',
        ]);

        // Deactivated staff cannot log in
        $this->post(route('login.authenticate'), [
            'email'    => $this->staff->email,
            'password' => 'password123',
        ])->assertSessionHasErrors('email');

        // Historical transaction remains intact
        $this->assertDatabaseHas('inventory_transactions', [
            'id'      => $tx->id,
            'user_id' => $this->staff->id,
        ]);

        // Reactivate staff user
        $this->actingAs($this->admin)
            ->patch(route('admin.staff.toggle-status', $this->staff))
            ->assertRedirect(route('admin.staff.index'));

        $this->assertDatabaseHas('users', [
            'id'     => $this->staff->id,
            'status' => 'active',
        ]);

        // Reactivated staff can log in again
        $this->post(route('login.authenticate'), [
            'email'    => $this->staff->email,
            'password' => 'password123',
        ])->assertRedirect(route('staff.dashboard'));
    }

    public function test_first_admin_setup_preview_is_local_only_and_non_functional(): void
    {
        $initialUserCount = User::count();

        // Blocked outside local environment (testing/production)
        $this->get('/register/preview-first-admin')->assertNotFound();

        // Accessible only in local environment
        $this->app->detectEnvironment(fn () => 'local');

        $response = $this->get('/register/preview-first-admin');
        $response->assertOk()
            ->assertSee('DEMONSTRATION PREVIEW — NO ACCOUNT WILL BE CREATED.')
            ->assertSee('name="first_name"', false)
            ->assertSee('name="middle_name"', false)
            ->assertSee('name="last_name"', false)
            ->assertSee('name="name_suffix"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('Create Initial Admin Account')
            ->assertSee('disabled aria-disabled="true"', false)
            ->assertDontSee('action="' . route('register.store') . '"', false);

        // POST is not allowed on the preview route
        $this->post('/register/preview-first-admin', [
            'first_name' => 'Fake',
            'last_name'  => 'Admin',
            'email'      => 'fake.preview@example.com',
            'password'   => 'password123',
        ])->assertStatus(405);

        // Normal /register shows 3-role public Sign Up with Admin code requirement (never bypasses Admin code)
        $this->get('/register')
            ->assertOk()
            ->assertSee('Administrator')
            ->assertSee('admin_authorization_code');

        $this->assertSame($initialUserCount, User::count());
    }
}
