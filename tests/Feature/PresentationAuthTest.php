<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminStaffSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PresentationAuthTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Build a minimal SQLite :memory: schema for auth tests.
        // Standard artisan migrate cannot be used because one migration
        // duplicates password_reset_tokens and another has an empty body
        // that omits the 'role' column â€” both break SQLite :memory: runs.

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

        // Provision test-only accounts via env/config-driven seeder (no hardcoded production credentials)
        config([
            'inventra.seed.admin_email'    => 'admin@gmail.com',
            'inventra.seed.admin_password' => 'admin12345',
            'inventra.seed.staff_email'    => 'staff@gmail.com',
            'inventra.seed.staff_password' => 'staff12345',
        ]);
        (new AdminStaffSeeder())->run();
    }

    public function test_admin_account_authenticates_and_redirects_to_admin_dashboard(): void
    {
        $response = $this->post('/login', [
            'email'    => 'admin@gmail.com',
            'password' => 'admin12345',
        ]);

        $response->assertRedirect('/admin/dashboard');
        $this->assertAuthenticated();
        $this->assertEquals('admin', auth()->user()->role);
    }

    public function test_admin_can_access_admin_dashboard_and_products(): void
    {
        $admin = User::where('email', 'admin@gmail.com')->first();

        $response = $this->actingAs($admin)->get('/admin/dashboard');
        $response->assertStatus(200);

        $response = $this->actingAs($admin)->get('/products');
        $response->assertStatus(200);
    }

    public function test_staff_account_authenticates_and_redirects_to_staff_dashboard(): void
    {
        $response = $this->post('/login', [
            'email'    => 'staff@gmail.com',
            'password' => 'staff12345',
        ]);

        $response->assertRedirect('/staff/dashboard');
        $this->assertAuthenticated();
        $this->assertEquals('staff', auth()->user()->role);
    }

    public function test_staff_can_access_staff_dashboard_but_forbidden_from_admin(): void
    {
        $staff = User::where('email', 'staff@gmail.com')->first();

        $response = $this->actingAs($staff)->get('/staff/dashboard');
        $response->assertStatus(200);

        // Staff attempting admin routes â€” AdminMiddleware redirects (302), not 403
        $response = $this->actingAs($staff)->get('/admin/dashboard');
        $response->assertRedirect(route('staff.dashboard'));

        $response = $this->actingAs($staff)->get('/products');
        $response->assertRedirect(route('staff.dashboard'));
    }

    public function test_admin_is_forbidden_from_staff_dashboard(): void
    {
        $admin = User::where('email', 'admin@gmail.com')->first();

        // Admin attempting staff routes â€” StaffMiddleware redirects (302), not 403
        $response = $this->actingAs($admin)->get('/staff/dashboard');
        $response->assertRedirect(route('admin.dashboard'));
    }
}
