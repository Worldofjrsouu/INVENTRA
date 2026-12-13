<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class StaffInventoryOperationsTest extends TestCase
{
    protected User $staff;
    protected User $admin;
    protected Category $category;
    protected Supplier $supplier;
    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();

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
                $table->string('transaction_type', 20);
                $table->integer('quantity');
                $table->unsignedInteger('quantity_before')->nullable();
                $table->unsignedInteger('quantity_after')->nullable();
                $table->string('remarks')->nullable();
                $table->timestamps();
            });
        }

        $this->staff = User::firstOrCreate(
            ['email' => 'ops_staff@example.com'],
            [
                'name'     => 'Operations Staff',
                'password' => bcrypt('password123'),
                'role' => 'staff',
                'status' => 'active',
            ]
        );

        $this->admin = User::firstOrCreate(
            ['email' => 'ops_admin@example.com'],
            [
                'name'     => 'Operations Admin',
                'password' => bcrypt('password123'),
                'role' => 'admin',
                'status' => 'active',
            ]
        );

        $this->category = Category::firstOrCreate(['slug' => 'protein'], ['name' => 'Protein']);
        $this->supplier = Supplier::create(['supplier_name' => 'Titan Supplements']);

        $this->product = Product::create([
            'product_name'        => 'Whey Protein Isolate',
            'brand'               => 'Optimum',
            'category_id'         => $this->category->id,
            'supplier_id'         => $this->supplier->id,
            'purchase_price'      => 1500,
            'stock_quantity'      => 10,
            'low_stock_threshold' => 10,
        ]);
    }

    protected function tearDown(): void
    {
        InventoryTransaction::query()->delete();
        Product::query()->delete();
        Supplier::query()->delete();
        $this->staff->delete();
        $this->admin->delete();

        parent::tearDown();
    }

    public function test_staff_dashboard_and_inventory_render_operations_and_history(): void
    {
        $this->actingAs($this->staff)
            ->get(route('staff.dashboard'))
            ->assertOk()
            ->assertSee('Inventory Overview')
            ->assertSee('Whey Protein Isolate')
            ->assertSee('Low (10 left)')
            ->assertSee('Dispensed / Gym Use')
            ->assertDontSee('id="staffNotifBar"', false)
            ->assertDontSee('Purchased at Gym');

        $this->actingAs($this->staff)
            ->get(route('staff.inventory.index'))
            ->assertOk()
            ->assertSee('Inventory Operations')
            ->assertSee('Inventory History')
            ->assertSee('Whey Protein Isolate');
    }

    public function test_staff_can_record_stock_in_and_invalid_quantity_is_rejected(): void
    {
        $this->actingAs($this->staff)
            ->from(route('staff.inventory.index'))
            ->post(route('staff.inventory.stock-in'), [
                'product_id'  => $this->product->id,
                'quantity'    => 15,
                'supplier_id' => $this->supplier->id,
                'remarks'     => 'Received supplier batch #55',
            ])
            ->assertRedirect(route('staff.inventory.index'))
            ->assertSessionHas('success');

        $this->product->refresh();
        $this->assertEquals(25, $this->product->stock_quantity);

        $this->assertDatabaseHas('inventory_transactions', [
            'product_id'       => $this->product->id,
            'user_id'          => $this->staff->id,
            'transaction_type' => 'stock_in',
            'quantity'         => 15,
            'remarks'          => 'Received supplier batch #55',
        ]);

        // Zero or negative quantity rejected
        $this->actingAs($this->staff)
            ->post(route('staff.inventory.stock-in'), [
                'product_id' => $this->product->id,
                'quantity'   => 0,
                'remarks'    => 'Invalid',
            ])
            ->assertSessionHasErrors(['quantity']);
    }

    public function test_staff_can_record_stock_out_reasons_and_cannot_overdraft(): void
    {
        $this->actingAs($this->staff)
            ->from(route('staff.inventory.index'))
            ->post(route('staff.inventory.stock-out'), [
                'product_id' => $this->product->id,
                'quantity'   => 3,
                'reason'     => 'Dispensed / Gym Use',
                'remarks'    => 'Gym floor dispensing',
            ])
            ->assertRedirect(route('staff.inventory.index'))
            ->assertSessionHas('success');

        $this->product->refresh();
        $this->assertEquals(7, $this->product->stock_quantity);

        $this->assertDatabaseHas('inventory_transactions', [
            'product_id'       => $this->product->id,
            'user_id'          => $this->staff->id,
            'transaction_type' => 'stock_out',
            'quantity'         => 3,
            'remarks'          => '[Dispensed / Gym Use] Gym floor dispensing',
        ]);

        // Damaged / Expired / Missing also accepted; overdraft rejected
        $this->actingAs($this->staff)
            ->post(route('staff.inventory.stock-out'), [
                'product_id' => $this->product->id,
                'quantity'   => 20,
                'reason'     => 'Damaged / Spoiled',
                'remarks'    => 'Attempted negative stock',
            ])
            ->assertSessionHasErrors(['quantity']);

        $this->product->refresh();
        $this->assertEquals(7, $this->product->stock_quantity);
    }

    public function test_staff_can_record_stock_adjustment_and_negative_or_unchanged_is_rejected(): void
    {
        $this->actingAs($this->staff)
            ->from(route('staff.inventory.index'))
            ->post(route('staff.inventory.adjust'), [
                'product_id'   => $this->product->id,
                'new_quantity' => 6,
                'reason'       => 'Physical Count Discrepancy',
                'remarks'      => 'Shelf count showed 6 units',
            ])
            ->assertRedirect(route('staff.inventory.index'))
            ->assertSessionHas('success');

        $this->product->refresh();
        $this->assertEquals(6, $this->product->stock_quantity);

        $this->assertDatabaseHas('inventory_transactions', [
            'product_id'       => $this->product->id,
            'user_id'          => $this->staff->id,
            'transaction_type' => 'adjustment',
            'quantity'         => 4,
            'quantity_before'  => 10,
            'quantity_after'   => 6,
            'remarks'          => '[Adjustment: Physical Count Discrepancy] Shelf count showed 6 units (from 10 to 6)',
        ]);

        // Unchanged count rejected
        $this->actingAs($this->staff)
            ->post(route('staff.inventory.adjust'), [
                'product_id'   => $this->product->id,
                'new_quantity' => 6,
                'reason'       => 'Physical Count Discrepancy',
                'remarks'      => 'No change',
            ])
            ->assertSessionHasErrors(['new_quantity']);

        // Negative count rejected
        $this->actingAs($this->staff)
            ->post(route('staff.inventory.adjust'), [
                'product_id'   => $this->product->id,
                'new_quantity' => -1,
                'reason'       => 'Missing Stock Reconciliation',
                'remarks'      => 'Invalid negative',
            ])
            ->assertSessionHasErrors(['new_quantity']);
    }

    public function test_staff_remains_prohibited_from_admin_routes_and_admin_cannot_use_staff_ops(): void
    {
        $this->actingAs($this->staff)->get(route('products.create'))->assertRedirect(route('staff.dashboard'));
        $this->actingAs($this->staff)->get(route('products.edit', $this->product))->assertRedirect(route('staff.dashboard'));
        $this->actingAs($this->staff)->delete(route('products.destroy', $this->product))->assertRedirect(route('staff.dashboard'));
        $this->actingAs($this->staff)->get(route('suppliers.create'))->assertRedirect(route('staff.dashboard'));
        $this->actingAs($this->staff)->get(route('reports.index'))->assertRedirect(route('staff.dashboard'));
        $this->actingAs($this->staff)->get(route('admin.staff.index'))->assertRedirect(route('staff.dashboard'));
        $this->actingAs($this->staff)->get(route('settings.index'))->assertRedirect(route('staff.dashboard'));

        $this->actingAs($this->admin)
            ->post(route('staff.inventory.stock-in'), [
                'product_id' => $this->product->id,
                'quantity'   => 5,
                'remarks'    => 'Admin hitting staff route',
            ])
            ->assertRedirect(route('admin.dashboard'));
    }
}
