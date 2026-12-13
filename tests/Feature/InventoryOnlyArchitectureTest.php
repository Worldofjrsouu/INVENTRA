<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class InventoryOnlyArchitectureTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $staff;
    protected User $procurement;
    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name'     => 'InvOnly Admin',
            'email'    => 'invonly_admin@example.com',
            'password' => Hash::make('password123'),
            'role'     => 'admin',
            'status'   => 'active',
        ]);

        $this->staff = User::create([
            'name'     => 'InvOnly Staff',
            'email'    => 'invonly_staff@example.com',
            'password' => Hash::make('password123'),
            'role'     => 'staff',
            'status'   => 'active',
        ]);

        $this->procurement = User::create([
            'name'     => 'InvOnly Procurement',
            'email'    => 'invonly_proc@example.com',
            'password' => Hash::make('password123'),
            'role'     => 'procurement',
            'status'   => 'active',
        ]);

        $category = Category::create(['name' => 'Proteins', 'slug' => 'proteins']);
        $supplier = Supplier::create(['supplier_name' => 'Core Nutrition Supply']);

        $this->product = Product::create([
            'product_name'        => 'Whey Protein Isolate',
            'brand'               => 'Core',
            'category_id'         => $category->id,
            'supplier_id'         => $supplier->id,
            'stock_quantity'      => 10,
            'low_stock_threshold' => 5,
            'expiration_date'     => now()->addDays(30)->toDateString(),
        ]);
    }

    public function test_products_table_and_inventory_service_contain_no_monetary_price_or_valuation_fields(): void
    {
        $this->assertFalse(Schema::hasColumn('products', 'purchase_price'));
        $this->assertFalse(Schema::hasColumn('products', 'selling_price'));

        $metrics = app(InventoryService::class)->getMetrics();

        $this->assertArrayNotHasKey('totalCostValue', $metrics);
        $this->assertArrayNotHasKey('totalRetailValue', $metrics);
        $this->assertSame(1, $metrics['totalProducts']);
        $this->assertSame(10, $metrics['totalStockUnits']);
        $this->assertSame(1, $metrics['expiringSoonCount']);
    }

    public function test_monetary_price_and_valuation_fields_are_absent_across_all_role_pages(): void
    {
        // Admin pages
        $this->actingAs($this->admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Pending Replenishment')
            ->assertSee('Expiring Soon (60 Days)')
            ->assertDontSee('Estimated Stock Valuation')
            ->assertDontSee('Unit Cost:')
            ->assertDontSee('Purchase Price')
            ->assertDontSee('Selling Price')
            ->assertDontSee('Retail Value');

        $this->actingAs($this->admin)->get(route('products.index'))
            ->assertOk()
            ->assertDontSee('Purchase Price')
            ->assertDontSee('Selling Price')
            ->assertDontSee('Retail Value');

        $this->actingAs($this->admin)->get(route('products.show', $this->product))
            ->assertOk()
            ->assertSee('Whey Protein Isolate')
            ->assertDontSee('Purchase Price')
            ->assertDontSee('Selling Price');

        $this->actingAs($this->admin)->get(route('inventory.index'))
            ->assertOk()
            ->assertSee('Whey Protein Isolate')
            ->assertSee('Totals:')
            ->assertSee('10 units')
            ->assertDontSee('Stock Value')
            ->assertDontSee('Purchase Price')
            ->assertDontSee('₱');

        $this->actingAs($this->admin)->get(route('reports.index'))
            ->assertOk()
            ->assertSee('Active Suppliers')
            ->assertSee('Expiring Soon (60 Days)')
            ->assertDontSee('Estimated Stock Valuation')
            ->assertDontSee('Inventory Value')
            ->assertDontSee('Purchase Price')
            ->assertDontSee('Selling Price')
            ->assertDontSee('Retail Value');

        // Staff pages
        $this->actingAs($this->staff)->get(route('staff.inventory.index'))
            ->assertOk()
            ->assertSee('Whey Protein Isolate')
            ->assertDontSee('Purchase Price')
            ->assertDontSee('Selling Price')
            ->assertDontSee('Retail Value');

        $this->actingAs($this->staff)->get(route('staff.products.index'))
            ->assertOk()
            ->assertSee('Whey Protein Isolate')
            ->assertDontSee('Purchase Price')
            ->assertDontSee('Selling Price')
            ->assertDontSee('Retail Value');

        $this->actingAs($this->staff)->get(route('staff.products.show', $this->product))
            ->assertOk()
            ->assertSee('Whey Protein Isolate')
            ->assertDontSee('Purchase Price')
            ->assertDontSee('Selling Price')
            ->assertDontSee('Retail Value');

        // Procurement pages
        $this->actingAs($this->procurement)->get(route('procurement.products.index'))
            ->assertOk()
            ->assertSee('Whey Protein Isolate')
            ->assertDontSee('Purchase Price')
            ->assertDontSee('Selling Price')
            ->assertDontSee('Retail Value');

        $this->actingAs($this->procurement)->get(route('procurement.products.show', $this->product))
            ->assertOk()
            ->assertSee('Whey Protein Isolate')
            ->assertDontSee('Purchase Price')
            ->assertDontSee('Selling Price')
            ->assertDontSee('Retail Value');

        $this->actingAs($this->procurement)->get(route('procurement.reports.index'))
            ->assertOk()
            ->assertSee('Expiring Soon (60 Days)')
            ->assertDontSee('Inventory Cost Value')
            ->assertDontSee('Cost Value')
            ->assertDontSee('Purchase Price');
    }

    public function test_no_sales_or_pos_routes_are_registered(): void
    {
        $routes = collect(app('router')->getRoutes()->getRoutes())
            ->map(fn ($r) => $r->uri())
            ->filter(fn (string $uri) => (bool) preg_match('/\b(sales|pos|checkout|cart|orders|payments)\b/i', $uri))
            ->values()
            ->all();

        $this->assertSame([], $routes);
    }
}
