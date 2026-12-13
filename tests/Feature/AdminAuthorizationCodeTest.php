<?php

namespace Tests\Feature;

use App\Models\AdminAuthorizationCode;
use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminAuthorizationCodeTest extends TestCase
{
    protected User $admin;
    protected User $staff;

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

        if (! Schema::hasTable('admin_authorization_codes')) {
            Schema::create('admin_authorization_codes', function (Blueprint $table) {
                $table->id();
                $table->string('code_hash', 64)->unique();
                $table->string('code_prefix', 16);
                $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
                $table->foreignId('used_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('expires_at');
                $table->timestamp('used_at')->nullable();
                $table->timestamp('revoked_at')->nullable();
                $table->timestamps();
            });
        }

        $this->admin = User::firstOrCreate(
            ['email' => 'authcode_admin@example.com'],
            [
                'name'     => 'Primary Admin',
                'password' => bcrypt('password123'),
                'role' => 'admin',
                'status' => 'active',
            ]
        );

        $this->staff = User::firstOrCreate(
            ['email' => 'authcode_staff@example.com'],
            [
                'name'     => 'Regular Staff',
                'password' => bcrypt('password123'),
                'role' => 'staff',
                'status' => 'active',
            ]
        );
    }

    protected function tearDown(): void
    {
        AdminAuthorizationCode::query()->delete();
        User::whereIn('email', [
            'new_admin@example.com',
            'attacker@example.com',
            'staff_reg@example.com',
        ])->delete();
        $this->admin->delete();
        $this->staff->delete();

        parent::tearDown();
    }

    public function test_admin_can_generate_single_use_code_and_register_new_admin_once(): void
    {
        $genResponse = $this->actingAs($this->admin)->post(route('admin.auth-codes.store'));
        $genResponse->assertRedirect(route('dashboard'));
        $genResponse->assertSessionHas('generated_admin_code');

        $plainCode = session('generated_admin_code');
        $this->assertStringStartsWith('ADM-', $plainCode);

        // Code is stored hashed, never plaintext
        $record = AdminAuthorizationCode::first();
        $this->assertNotNull($record);
        $this->assertNotEquals($plainCode, $record->code_hash);
        $this->assertEquals(AdminAuthorizationCode::hashCode($plainCode), $record->code_hash);
        $this->assertTrue($record->isActive());

        // Register new Admin using valid single-use code
        $regResponse = $this->post(route('register.store'), [
            'account_type'             => 'admin',
            'name'                     => 'New Admin',
            'email'                    => 'new_admin@example.com',
            'admin_authorization_code' => $plainCode,
            'password'                 => 'password1234',
            'password_confirmation'    => 'password1234',
        ]);

        $regResponse->assertRedirect('/login');
        $regResponse->assertSessionHas('success');

        $newAdmin = User::where('email', 'new_admin@example.com')->first();
        $this->assertNotNull($newAdmin);
        $this->assertEquals('admin', $newAdmin->role);
        $this->assertEquals('active', $newAdmin->status);

        $record->refresh();
        $this->assertNotNull($record->used_at);
        $this->assertEquals($newAdmin->id, $record->used_by);

        // Reusing the same code must fail
        $reuseResponse = $this->post(route('register.store'), [
            'account_type'             => 'admin',
            'name'                     => 'Attacker',
            'email'                    => 'attacker@example.com',
            'admin_authorization_code' => $plainCode,
            'password'                 => 'password1234',
            'password_confirmation'    => 'password1234',
        ]);

        $reuseResponse->assertSessionHasErrors(['admin_authorization_code']);
        $this->assertDatabaseMissing('users', ['email' => 'attacker@example.com']);
    }

    public function test_expired_or_revoked_or_invalid_code_cannot_create_admin(): void
    {
        // Expired code
        AdminAuthorizationCode::create([
            'code_hash'   => AdminAuthorizationCode::hashCode('ADM-EXPR-0001'),
            'code_prefix' => 'ADM-EXPR-****',
            'created_by'  => $this->admin->id,
            'expires_at'  => now()->subMinute(),
        ]);

        $this->post(route('register.store'), [
            'account_type'             => 'admin',
            'name'                     => 'Attacker',
            'email'                    => 'attacker@example.com',
            'admin_authorization_code' => 'ADM-EXPR-0001',
            'password'                 => 'password1234',
            'password_confirmation'    => 'password1234',
        ])->assertSessionHasErrors(['admin_authorization_code']);

        // Revoked code
        $revoked = AdminAuthorizationCode::create([
            'code_hash'   => AdminAuthorizationCode::hashCode('ADM-REVK-0002'),
            'code_prefix' => 'ADM-REVK-****',
            'created_by'  => $this->admin->id,
            'expires_at'  => now()->addMinutes(15),
        ]);

        $this->actingAs($this->admin)
            ->patch(route('admin.auth-codes.revoke', $revoked))
            ->assertRedirect(route('dashboard'));

        $this->post(route('register.store'), [
            'account_type'             => 'admin',
            'name'                     => 'Attacker',
            'email'                    => 'attacker@example.com',
            'admin_authorization_code' => 'ADM-REVK-0002',
            'password'                 => 'password1234',
            'password_confirmation'    => 'password1234',
        ])->assertSessionHasErrors(['admin_authorization_code']);

        $this->assertDatabaseMissing('users', ['email' => 'attacker@example.com']);
    }

    public function test_staff_and_guests_cannot_generate_or_revoke_admin_codes(): void
    {
        $code = AdminAuthorizationCode::create([
            'code_hash'   => AdminAuthorizationCode::hashCode('ADM-TEST-9999'),
            'code_prefix' => 'ADM-TEST-****',
            'created_by'  => $this->admin->id,
            'expires_at'  => now()->addMinutes(15),
        ]);

        $this->post(route('admin.auth-codes.store'))->assertRedirect('/login');
        $this->patch(route('admin.auth-codes.revoke', $code))->assertRedirect('/login');

        $this->actingAs($this->staff)
            ->post(route('admin.auth-codes.store'))
            ->assertRedirect(route('staff.dashboard'));

        $this->actingAs($this->staff)
            ->patch(route('admin.auth-codes.revoke', $code))
            ->assertRedirect(route('staff.dashboard'));

        $this->assertTrue($code->fresh()->isActive());
    }

    public function test_login_and_register_views_include_password_toggles_and_no_login_role_selector(): void
    {
        $loginHtml = view('auth.login', ['hasAdmin' => true])->render();
        $this->assertStringContainsString('togglePasswordVisibility', $loginHtml);
        $this->assertStringNotContainsString('name="role"', $loginHtml);

        $bootstrapRegisterHtml = view('auth.register', ['hasAdmin' => false])->render();
        $this->assertStringContainsString('togglePasswordVisibility', $bootstrapRegisterHtml);
        $this->assertStringContainsString('First Admin Setup:', $bootstrapRegisterHtml);

        $publicRegisterHtml = view('auth.register', ['hasAdmin' => true])->render();
        $this->assertStringContainsString('Staff', $publicRegisterHtml);
        $this->assertStringContainsString('Procurement', $publicRegisterHtml);
        $this->assertStringContainsString('Administrator', $publicRegisterHtml);
        $this->assertStringContainsString('admin_authorization_code', $publicRegisterHtml);
    }

    public function test_first_admin_setup_works_without_code_when_no_admin_exists_and_blocks_subsequent_bypass(): void
    {
        // Remove all admins so the database has zero Admin accounts
        User::where('role', 'admin')->delete();
        $this->assertEquals(0, User::where('role', 'admin')->count());

        // GET /register exposes First Admin Setup state when zero Admins exist
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('First Admin Setup:');

        // First Admin registration succeeds without an authorization code
        $firstResponse = $this->post(route('register.store'), [
            'account_type'          => 'admin',
            'name'                  => 'Initial Admin',
            'email'                 => 'new_admin@example.com',
            'password'              => 'password1234',
            'password_confirmation' => 'password1234',
        ]);

        $firstResponse->assertRedirect('/login');
        $firstResponse->assertSessionHas('success', 'Initial Administrator account created successfully. You may now sign in.');

        $firstAdmin = User::where('email', 'new_admin@example.com')->first();
        $this->assertNotNull($firstAdmin);
        $this->assertEquals('admin', $firstAdmin->role);
        $this->assertEquals('active', $firstAdmin->status);
        $this->assertEquals(1, User::where('role', 'admin')->count());

        // GET /register now shows public 3-role Sign Up with Admin authorization code required
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Staff')
            ->assertSee('Procurement')
            ->assertSee('Administrator')
            ->assertSee('admin_authorization_code');

        // Duplicate / simultaneous first-Admin attempt without code is blocked
        $duplicateResponse = $this->post(route('register.store'), [
            'account_type'          => 'admin',
            'name'                  => 'Second Admin Bypass',
            'email'                 => 'attacker@example.com',
            'password'              => 'password1234',
            'password_confirmation' => 'password1234',
        ]);

        $duplicateResponse->assertSessionHasErrors(['admin_authorization_code']);
        $this->assertEquals(1, User::where('role', 'admin')->count());
        $this->assertDatabaseMissing('users', ['email' => 'attacker@example.com']);

        // Public Staff self-registration succeeds and creates an inactive account pending Admin activation
        $this->post(route('register.store'), [
            'account_type'          => 'staff',
            'name'                  => 'New Staff',
            'email'                 => 'staff_reg@example.com',
            'password'              => 'password1234',
            'password_confirmation' => 'password1234',
        ])->assertRedirect('/login');

        $this->assertDatabaseHas('users', [
            'email'  => 'staff_reg@example.com',
            'role'   => 'staff',
            'status' => 'inactive',
        ]);

        // Subsequent Admin registration succeeds when using a code generated by the first Admin
        $this->actingAs($firstAdmin)->post(route('admin.auth-codes.store'))->assertRedirect(route('dashboard'));
        $code = session('generated_admin_code');

        $this->post(route('register.store'), [
            'account_type'             => 'admin',
            'name'                     => 'Authorized Second Admin',
            'email'                    => 'attacker@example.com',
            'admin_authorization_code' => $code,
            'password'                 => 'password1234',
            'password_confirmation'    => 'password1234',
        ])->assertRedirect('/login');

        $this->assertDatabaseHas('users', [
            'email'  => 'attacker@example.com',
            'role' => 'admin',
            'status' => 'active',
        ]);
    }
}
