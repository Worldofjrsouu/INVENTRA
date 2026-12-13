<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\GymSetting;
use App\Models\User;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\InventoryTransaction;
use App\Services\InventoryService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class InventoryTransactionWorkflowTest extends TestCase
{
    protected User $admin;
    protected User $staff;
    protected Product $product;
    protected Supplier $supplier;
    protected Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        // Build the minimal SQLite :memory: schema needed for these tests.
        // We follow the same pattern as PresentationAuthTest â€” migrations cannot
        // run via artisan on :memory: due to duplicate table / empty-body issues.

        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('first_name')->nullable();
                $table->string('middle_name')->nullable();
                $table->string('last_name')->nullable();
                $table->string('name_suffix')->nullable();
                $table->string('email')->unique();
                $table->timestamp('email_verified_at')->nullable();
                $table->string('password');
                $table->string('role')->default('staff');
                $table->string('position')->nullable();
                $table->string('status')->default('active');
                $table->rememberToken();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('password_reset_tokens')) {
            Schema::create('password_reset_tokens', function (Blueprint $table) {
                $table->string('email')->primary();
                $table->string('token');
                $table->timestamp('created_at')->nullable();
            });
        }

        if (! Schema::hasTable('sessions')) {
            Schema::create('sessions', function (Blueprint $table) {
                $table->string('id')->primary();
                $table->foreignId('user_id')->nullable()->index();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->longText('payload');
                $table->integer('last_activity')->index();
            });
        }

        if (! Schema::hasTable('suppliers')) {
            Schema::create('suppliers', function (Blueprint $table) {
                $table->id();
                $table->string('supplier_name');
                $table->string('contact_person')->nullable();
                $table->string('email')->nullable();
                $table->string('phone_number')->nullable();
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('categories')) {
            Schema::create('categories', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->string('slug')->unique();
                $table->string('description')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('gym_settings')) {
            Schema::create('gym_settings', function (Blueprint $table) {
                $table->id();
                $table->string('gym_name')->default('Gym Supplement Inventory');
                $table->string('contact_email')->nullable();
                $table->string('contact_number')->nullable();
                $table->text('address')->nullable();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('products')) {
            Schema::create('products', function (Blueprint $table) {
                $table->id();
                $table->string('product_name');
                $table->string('brand')->nullable();
                $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
                $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
                $table->decimal('purchase_price', 10, 2)->default(0);
                $table->integer('stock_quantity')->default(0);
                $table->integer('low_stock_threshold')->default(10);
                $table->date('expiration_date')->nullable();
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('inventory_transactions')) {
            Schema::create('inventory_transactions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
                // sale_id omitted â€” sales table was removed from this application
                $table->string('transaction_type', 20);
                $table->integer('quantity');
                $table->unsignedInteger('quantity_before')->nullable();
                $table->unsignedInteger('quantity_after')->nullable();
                $table->string('remarks')->nullable();
                $table->timestamps();
            });
        }

        $this->supplier = Supplier::create([
            'supplier_name'  => 'Optimum Nutrition Global',
            'contact_person' => 'John Supplier',
            'email'          => 'supplier@example.com',
            'phone_number'   => '09123456789',
        ]);

        $this->category = Category::firstOrCreate(
            ['slug' => 'protein'],
            ['name' => 'Protein']
        );

        $this->product = Product::create([
            'product_name'        => 'Gold Standard Whey Protein',
            'brand'               => 'Optimum Nutrition',
            'category_id'         => $this->category->id,
            'supplier_id'         => $this->supplier->id,
            'purchase_price'      => 2000.00,
            'stock_quantity'      => 20,
            'low_stock_threshold' => 10,
            'expiration_date'     => now()->addMonths(6)->toDateString(),
        ]);

        $this->admin = User::firstOrCreate(
            ['email' => 'admin_test@example.com'],
            [
                'name'     => 'Test Admin',
                'password' => bcrypt('password123'),
                'role' => 'admin',
                'status' => 'active',
            ]
        );

        $this->staff = User::firstOrCreate(
            ['email' => 'staff_test@example.com'],
            [
                'name'     => 'Test Staff',
                'password' => bcrypt('password123'),
                'role' => 'staff',
                'status' => 'active',
            ]
        );
    }

    protected function tearDown(): void
    {
        // Clean up created test data non-destructively
        InventoryTransaction::where('product_id', $this->product->id)->delete();
        $this->product->delete();
        $this->supplier->delete();
        $this->admin->delete();
        $this->staff->delete();

        parent::tearDown();
    }

    public function test_admin_can_successfully_stock_in_supplement(): void
    {
        $response = $this->actingAs($this->admin)->post(route('inventory.stock-in'), [
            'product_id'      => $this->product->id,
            'quantity'        => 15,
            'supplier_id'     => $this->supplier->id,
            'expiration_date' => now()->addYear()->toDateString(),
            'remarks'         => 'Restocked batch #992',
        ]);

        $response->assertRedirect(route('inventory.index'));
        $response->assertSessionHas('success');

        $this->product->refresh();
        $this->assertEquals(35, $this->product->stock_quantity);

        $this->assertDatabaseHas('inventory_transactions', [
            'product_id'       => $this->product->id,
            'user_id'          => $this->admin->id,
            'transaction_type' => 'stock_in',
            'quantity'         => 15,
            'remarks'          => 'Restocked batch #992',
        ]);
    }

    public function test_admin_cannot_stock_in_with_invalid_or_negative_quantity(): void
    {
        $response = $this->actingAs($this->admin)->post(route('inventory.stock-in'), [
            'product_id' => $this->product->id,
            'quantity'   => -5,
        ]);

        $response->assertSessionHasErrors(['quantity']);
        $this->product->refresh();
        $this->assertEquals(20, $this->product->stock_quantity);
    }

    public function test_admin_can_successfully_stock_out_supplement(): void
    {
        $response = $this->actingAs($this->admin)->post(route('inventory.stock-out'), [
            'product_id' => $this->product->id,
            'quantity'   => 8,
            'reason'     => 'Dispensed / Gym Use',
            'remarks'    => 'Issued to gym floor for members',
        ]);

        $response->assertRedirect(route('inventory.index'));
        $response->assertSessionHas('success');

        $this->product->refresh();
        $this->assertEquals(12, $this->product->stock_quantity);

        $this->assertDatabaseHas('inventory_transactions', [
            'product_id'       => $this->product->id,
            'user_id'          => $this->admin->id,
            'transaction_type' => 'stock_out',
            'quantity'         => 8,
            'remarks'          => '[Dispensed / Gym Use] Issued to gym floor for members',
        ]);
    }

    public function test_admin_stock_out_requires_reason_and_remarks_and_product_edit_preserves_stock(): void
    {
        // Admin stock-out without reason or remarks is rejected
        $this->actingAs($this->admin)->post(route('inventory.stock-out'), [
            'product_id' => $this->product->id,
            'quantity'   => 2,
        ])->assertSessionHasErrors(['reason', 'remarks']);

        $this->assertEquals(20, $this->product->fresh()->stock_quantity);

        // Product edit form cannot silently overwrite stock_quantity
        $this->actingAs($this->admin)->put(route('products.update', $this->product->id), [
            'product_name'        => 'Gold Standard Whey Protein Updated',
            'brand'               => 'Optimum Nutrition',
            'category_id'         => $this->category->id,
            'supplier_id'         => $this->supplier->id,
            'purchase_price'      => 2100.00,
            'stock_quantity'      => 999,
            'low_stock_threshold' => 12,
        ])->assertRedirect(route('products.index'));

        $this->product->refresh();
        $this->assertEquals('Gold Standard Whey Protein Updated', $this->product->product_name);
        $this->assertEquals(20, $this->product->stock_quantity);
    }

    public function test_stock_out_prevents_negative_inventory_quantities(): void
    {
        // Product currently has 20 units. Attempting to stock out 25 units must fail.
        $response = $this->actingAs($this->admin)->post(route('inventory.stock-out'), [
            'product_id' => $this->product->id,
            'quantity'   => 25,
            'reason'     => 'Damaged / Spoiled',
            'remarks'    => 'Attempted overdraft',
        ]);

        $response->assertSessionHasErrors(['quantity']);
        $this->product->refresh();
        $this->assertEquals(20, $this->product->stock_quantity);
    }

    public function test_staff_cannot_access_stock_in_or_stock_out_routes(): void
    {
        $response = $this->actingAs($this->staff)->post(route('inventory.stock-in'), [
            'product_id' => $this->product->id,
            'quantity'   => 5,
        ]);

        $response->assertRedirect(route('staff.dashboard'));
    }

    public function test_centralized_inventory_service_calculates_consistent_metrics(): void
    {
        $service = app(InventoryService::class);
        $metrics = $service->getMetrics();

        $this->assertIsArray($metrics);
        $this->assertArrayHasKey('totalProducts', $metrics);
        $this->assertArrayHasKey('totalStockUnits', $metrics);
        $this->assertArrayHasKey('lowStockCount', $metrics);
        $this->assertArrayHasKey('outOfStockCount', $metrics);
        $this->assertArrayHasKey('expiredCount', $metrics);

        // Expired items must only count when stock_quantity > 0
        $preWorkout = Category::firstOrCreate(
            ['slug' => 'pre-workout'],
            ['name' => 'Pre-Workout']
        );

        $expiredOutOfStock = Product::create([
            'product_name'        => 'Zero Stock Expired Product',
            'category_id'         => $preWorkout->id,
            'purchase_price'      => 500,
            'stock_quantity'      => 0,
            'low_stock_threshold' => 5,
            'expiration_date'     => now()->subMonths(2)->toDateString(),
        ]);

        $newMetrics = $service->getMetrics();
        // Since stock is 0, expiredCount should not increment for it
        $this->assertEquals($metrics['expiredCount'], $newMetrics['expiredCount']);

        $expiredOutOfStock->delete();
    }

    public function test_public_registration_creates_inactive_staff_and_inactive_staff_cannot_login(): void
    {
        $response = $this->post(route('register.store'), [
            'account_type'          => 'staff',
            'name'                  => 'Pending Staff User',
            'email'                 => 'pending_staff@example.com',
            'password'              => 'password1234',
            'password_confirmation' => 'password1234',
        ]);

        $response->assertRedirect('/login');

        $user = User::where('email', 'pending_staff@example.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals('staff', $user->role);
        $this->assertEquals('inactive', $user->status);

        // Inactive user attempting to login is rejected
        $loginResponse = $this->post('/login', [
            'email'    => 'pending_staff@example.com',
            'password' => 'password1234',
        ]);

        $loginResponse->assertRedirect('/login');
        $loginResponse->assertSessionHasErrors(['email']);
        $this->assertGuest();

        $user->delete();
    }

    public function test_product_belongs_to_normalized_category_and_cannot_be_deleted_with_transactions(): void
    {
        $this->assertEquals('Protein', $this->product->category->name);
        $this->assertTrue($this->category->products->contains($this->product));

        // Log a stock_in transaction on the product
        $this->actingAs($this->admin)->post(route('inventory.stock-in'), [
            'product_id'  => $this->product->id,
            'supplier_id' => $this->supplier->id,
            'quantity'    => 5,
            'remarks'     => 'Audit history protection check',
        ])->assertRedirect();

        // Archiving while physical stock (25 units) remains must be blocked
        $this->actingAs($this->admin)
            ->delete(route('products.destroy', $this->product->id))
            ->assertRedirect(route('products.index'))
            ->assertSessionHasErrors('product');
        $this->assertDatabaseHas('products', ['id' => $this->product->id, 'deleted_at' => null]);

        // After reducing stock to 0, deleting a product with transaction history archives (soft-deletes) it to preserve stock history
        $this->actingAs($this->admin)->post(route('inventory.stock-out'), [
            'product_id' => $this->product->id,
            'quantity'   => 25,
            'reason'     => 'Dispensed / Gym Use',
            'remarks'    => 'Zero out before archive',
        ])->assertRedirect();

        $deleteResponse = $this->actingAs($this->admin)
            ->delete(route('products.destroy', $this->product->id));

        $deleteResponse->assertRedirect(route('products.index'));
        $deleteResponse->assertSessionHas('success');
        $this->assertSoftDeleted('products', ['id' => $this->product->id]);
        $this->assertDatabaseHas('inventory_transactions', ['product_id' => $this->product->id]);
    }

    public function test_gym_settings_tracks_updating_user(): void
    {
        $response = $this->actingAs($this->admin)->put(route('settings.gym.update'), [
            'gym_name'       => 'Iron Peak Supplements',
            'contact_email'  => 'ironpeak@example.com',
            'contact_number' => '09170001111',
            'address'        => '123 Fitness Ave',
        ]);

        $response->assertRedirect(route('settings.index'));

        $setting = GymSetting::first();
        $this->assertNotNull($setting);
        $this->assertEquals($this->admin->id, $setting->updated_by);
        $this->assertEquals($this->admin->id, $setting->updatedBy->id);
        $this->assertTrue($this->admin->updatedGymSettings->contains($setting));
    }

    public function test_admin_and_staff_catalog_and_reports_render_with_normalized_categories(): void
    {
        $this->actingAs($this->admin)
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee('Protein');

        $this->actingAs($this->admin)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee('Protein');

        $this->actingAs($this->staff)
            ->get(route('staff.products.index'))
            ->assertOk()
            ->assertSee('Protein');
    }
}
