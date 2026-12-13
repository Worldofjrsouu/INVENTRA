<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminAccountDeletionTest extends TestCase
{
    protected User $admin1;
    protected User $admin2;
    protected User $staff;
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
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('categories')) {
            Schema::create('categories', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->string('slug')->unique();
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

        $this->admin1 = User::create([
            'name'     => 'Admin One',
            'email'    => 'del_admin1@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'status' => 'active',
        ]);

        $this->admin2 = User::create([
            'name'     => 'Admin Two',
            'email'    => 'del_admin2@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'status' => 'active',
        ]);

        $this->staff = User::create([
            'name'     => 'Staff Member',
            'email'    => 'del_staff@example.com',
            'password' => Hash::make('password123'),
            'role' => 'staff',
            'status' => 'active',
        ]);

        $this->category = Category::firstOrCreate(['slug' => 'protein'], ['name' => 'Protein']);
        $this->supplier = Supplier::create(['supplier_name' => 'Preserved Supplier']);
        $this->product = Product::create([
            'product_name'        => 'Preserved Whey',
            'category_id'         => $this->category->id,
            'supplier_id'         => $this->supplier->id,
            'purchase_price'      => 1000,
            'stock_quantity'      => 10,
            'low_stock_threshold' => 5,
        ]);
    }

    protected function tearDown(): void
    {
        InventoryTransaction::query()->delete();
        Product::query()->delete();
        Supplier::query()->delete();
        User::whereIn('email', ['del_admin1@example.com', 'del_admin2@example.com', 'del_staff@example.com'])->delete();

        parent::tearDown();
    }

    public function test_admin_can_delete_own_account_when_other_active_admin_exists_and_history_is_preserved(): void
    {
        $tx = InventoryTransaction::create([
            'product_id'       => $this->product->id,
            'user_id'          => $this->admin1->id,
            'supplier_id'      => $this->supplier->id,
            'transaction_type' => 'stock_in',
            'quantity'         => 10,
            'remarks'          => 'Initial batch by Admin One',
        ]);

        $response = $this->actingAs($this->admin1)
            ->delete(route('settings.account.destroy'), [
                'delete_password' => 'password123',
                'confirm_delete'  => '1',
            ]);

        $response->assertRedirect('/login');
        $response->assertSessionHas('success');
        $this->assertGuest();

        $this->assertDatabaseMissing('users', ['id' => $this->admin1->id]);
        $this->assertDatabaseHas('users', ['id' => $this->admin2->id]);
        $this->assertDatabaseHas('products', ['id' => $this->product->id]);
        $this->assertDatabaseHas('suppliers', ['id' => $this->supplier->id]);
        $this->assertDatabaseHas('inventory_transactions', [
            'id'      => $tx->id,
            'user_id' => null,
            'remarks' => 'Initial batch by Admin One',
        ]);
    }

    public function test_admin_cannot_delete_account_with_incorrect_password(): void
    {
        $this->actingAs($this->admin1)
            ->delete(route('settings.account.destroy'), [
                'delete_password' => 'wrong-password',
                'confirm_delete'  => '1',
            ])
            ->assertSessionHasErrors(['delete_password']);

        $this->assertDatabaseHas('users', ['id' => $this->admin1->id]);
    }

    public function test_last_active_admin_cannot_delete_own_account(): void
    {
        // Make admin2 inactive so admin1 is the last active Admin
        $this->admin2->update(['status' => 'inactive']);

        $this->actingAs($this->admin1)
            ->delete(route('settings.account.destroy'), [
                'delete_password' => 'password123',
                'confirm_delete'  => '1',
            ])
            ->assertSessionHasErrors(['delete_account']);

        $this->assertDatabaseHas('users', ['id' => $this->admin1->id]);
    }

    public function test_staff_cannot_access_admin_account_deletion_route(): void
    {
        $this->actingAs($this->staff)
            ->delete(route('settings.account.destroy'), [
                'delete_password' => 'password123',
                'confirm_delete'  => '1',
            ])
            ->assertRedirect(route('staff.dashboard'));

        $this->assertDatabaseHas('users', ['id' => $this->staff->id]);
    }
}
