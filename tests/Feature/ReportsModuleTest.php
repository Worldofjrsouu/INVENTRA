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

class ReportsModuleTest extends TestCase
{
    protected User $admin;
    protected User $staff;
    protected Category $protein;
    protected Category $creatine;
    protected Supplier $supplier;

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

        $this->admin = User::firstOrCreate(
            ['email' => 'reports_admin@example.com'],
            [
                'name'     => 'Reports Admin',
                'password' => bcrypt('password123'),
                'role' => 'admin',
                'status' => 'active',
            ]
        );

        $this->staff = User::firstOrCreate(
            ['email' => 'reports_staff@example.com'],
            [
                'name'     => 'Reports Staff',
                'password' => bcrypt('password123'),
                'role' => 'staff',
                'status' => 'active',
            ]
        );

        $this->protein = Category::firstOrCreate(['slug' => 'protein'], ['name' => 'Protein']);
        $this->creatine = Category::firstOrCreate(['slug' => 'creatine'], ['name' => 'Creatine']);
        $this->supplier = Supplier::create(['supplier_name' => 'Apex Nutrition Supply']);
    }

    protected function tearDown(): void
    {
        InventoryTransaction::query()->delete();
        Product::query()->delete();
        Supplier::query()->delete();
        $this->admin->delete();
        $this->staff->delete();

        parent::tearDown();
    }

    public function test_reports_page_paginates_at_15_and_preserves_category_and_search_filters(): void
    {
        for ($i = 1; $i <= 18; $i++) {
            Product::create([
                'product_name'        => sprintf('Whey Isolate %02d', $i),
                'brand'               => 'Optimum Brand',
                'category_id'         => $this->protein->id,
                'supplier_id'         => $this->supplier->id,
                'purchase_price'      => 1000,
                'stock_quantity'      => 20,
                'low_stock_threshold' => 5,
                'expiration_date'     => now()->addMonths(4)->toDateString(),
            ]);
        }

        Product::create([
            'product_name'        => 'Micronized Creatine',
            'brand'               => 'MuscleTech',
            'category_id'         => $this->creatine->id,
            'supplier_id'         => $this->supplier->id,
            'purchase_price'      => 500,
            'stock_quantity'      => 12,
            'low_stock_threshold' => 5,
            'expiration_date'     => now()->addMonths(6)->toDateString(),
        ]);

        $response = $this->actingAs($this->admin)->get(route('reports.index', [
            'category' => 'Protein',
            'search'   => 'Whey',
            'page'     => 2,
        ]));

        $response->assertOk()
            ->assertSee('Whey Isolate 16')
            ->assertSee('Optimum Brand')
            ->assertSee('Apex Nutrition Supply')
            ->assertSee('Clear Filters')
            ->assertSee('clearSearchField()')
            ->assertDontSee('Micronized Creatine');
    }

    public function test_reports_page_displays_useful_defaults_without_filters(): void
    {
        Product::create([
            'product_name'        => 'Default Visible Whey',
            'brand'               => 'BrandX',
            'category_id'         => $this->protein->id,
            'supplier_id'         => $this->supplier->id,
            'purchase_price'      => 1000,
            'stock_quantity'      => 20,
            'low_stock_threshold' => 5,
        ]);

        $response = $this->actingAs($this->admin)->get(route('reports.index'));

        $response->assertOk()
            ->assertSee('Default Visible Whey')
            ->assertSee('All Time (Latest 25)')
            ->assertSee('onchange="this.form.submit()"', false);
    }

    public function test_reports_displays_expired_badge_for_expired_in_stock_products(): void
    {
        Product::create([
            'product_name'        => 'Expired BCAA Batch',
            'brand'               => 'TestBrand',
            'category_id'         => $this->creatine->id,
            'supplier_id'         => $this->supplier->id,
            'purchase_price'      => 400,
            'stock_quantity'      => 6,
            'low_stock_threshold' => 5,
            'expiration_date'     => now()->subDays(3)->toDateString(),
        ]);

        $response = $this->actingAs($this->admin)->get(route('reports.index'));

        $response->assertOk()
            ->assertSee('Expired BCAA Batch')
            ->assertSee('Expired');
    }

    public function test_reports_csv_export_respects_filters_and_handles_special_characters(): void
    {
        Product::create([
            'product_name'        => 'Whey, "Gold" Edition',
            'brand'               => 'Brand & Co.',
            'category_id'         => $this->protein->id,
            'supplier_id'         => $this->supplier->id,
            'purchase_price'      => 1200,
            'stock_quantity'      => 10,
            'low_stock_threshold' => 5,
        ]);

        Product::create([
            'product_name'        => 'Creatine Unfiltered',
            'brand'               => 'OtherBrand',
            'category_id'         => $this->creatine->id,
            'supplier_id'         => $this->supplier->id,
            'purchase_price'      => 500,
            'stock_quantity'      => 10,
            'low_stock_threshold' => 5,
        ]);

        $response = $this->actingAs($this->admin)->get(route('reports.export', [
            'category' => 'Protein',
            'search'   => 'Gold',
        ]));

        $response->assertOk();
        $content = $response->streamedContent();

        $this->assertStringContainsString('"Whey, ""Gold"" Edition"', $content);
        $this->assertStringContainsString('Brand & Co.', $content);
        $this->assertStringNotContainsString('Creatine Unfiltered', $content);
    }

    public function test_reports_csv_export_headers_and_data_rows_have_exact_column_alignment(): void
    {
        $expiry = now()->addMonths(3)->toDateString();

        Product::create([
            'product_name'        => 'Aligned Whey Protein',
            'brand'               => 'Optimum',
            'category_id'         => $this->protein->id,
            'supplier_id'         => $this->supplier->id,
            'purchase_price'      => 1500.50,
            'stock_quantity'      => 20,
            'low_stock_threshold' => 5,
            'expiration_date'     => $expiry,
        ]);

        $response = $this->actingAs($this->admin)->get(route('reports.export'));
        $response->assertOk();

        $raw = ltrim($response->streamedContent(), "\xEF\xBB\xBF");
        $lines = array_values(array_filter(preg_split("/\r\n|\n|\r/", trim($raw))));

        $this->assertGreaterThanOrEqual(2, count($lines));

        $headers = str_getcsv($lines[0]);
        $this->assertCount(10, $headers);
        $this->assertNotContains('Selling Price', $headers);
        $this->assertSame('Expiration Date', $headers[8]);
        $this->assertSame('Stock Status', $headers[9]);

        for ($i = 1; $i < count($lines); $i++) {
            $row = str_getcsv($lines[$i]);
            $this->assertCount(count($headers), $row);
            $this->assertStringStartsWith($expiry, $row[8]);
            $this->assertSame('In Stock', $row[9]);
        }
    }

    public function test_reports_stock_movements_summary_supports_presets_and_validates_custom_dates(): void
    {
        $product = Product::create([
            'product_name'        => 'Tracked Whey',
            'category_id'         => $this->protein->id,
            'supplier_id'         => $this->supplier->id,
            'purchase_price'      => 1000,
            'stock_quantity'      => 15,
            'low_stock_threshold' => 5,
        ]);

        InventoryTransaction::create([
            'product_id'       => $product->id,
            'user_id'          => $this->admin->id,
            'supplier_id'      => $this->supplier->id,
            'transaction_type' => 'stock_in',
            'quantity'         => 20,
            'remarks'          => 'Today batch',
        ]);

        $oldTx = InventoryTransaction::create([
            'product_id'       => $product->id,
            'user_id'          => $this->admin->id,
            'supplier_id'      => $this->supplier->id,
            'transaction_type' => 'stock_out',
            'quantity'         => 5,
            'remarks'          => 'Older dispatch',
        ]);
        // Backdate older transaction to 10 days ago
        $oldTx->timestamps = false;
        $oldTx->created_at = now()->subDays(10);
        $oldTx->save();

        // Today preset: only today's +20 stock_in
        $this->actingAs($this->admin)
            ->get(route('reports.index', ['date_preset' => 'today']))
            ->assertOk()
            ->assertSee('+20 units')
            ->assertSee('-0 units')
            ->assertSee('Today batch')
            ->assertDontSee('Older dispatch');

        // Last 7 days preset: excludes 10-day-old dispatch
        $this->actingAs($this->admin)
            ->get(route('reports.index', ['date_preset' => 'last_7_days']))
            ->assertOk()
            ->assertSee('+20 units')
            ->assertSee('-0 units');

        // Last 30 days preset: includes both
        $this->actingAs($this->admin)
            ->get(route('reports.index', ['date_preset' => 'last_30_days']))
            ->assertOk()
            ->assertSee('+20 units')
            ->assertSee('-5 units')
            ->assertSee('Reports Admin')
            ->assertSee('Older dispatch');

        // Custom range preset
        $today = now()->toDateString();
        $this->actingAs($this->admin)
            ->get(route('reports.index', [
                'date_preset' => 'custom',
                'start_date'  => $today,
                'end_date'    => $today,
            ]))
            ->assertOk()
            ->assertSee('+20 units')
            ->assertSee('-0 units');

        // Invalid custom date range: end_date before start_date
        $this->actingAs($this->admin)
            ->get(route('reports.index', [
                'date_preset' => 'custom',
                'start_date'  => now()->toDateString(),
                'end_date'    => now()->subDays(5)->toDateString(),
            ]))
            ->assertSessionHasErrors(['end_date']);

        // Invalid preset value
        $this->actingAs($this->admin)
            ->get(route('reports.index', ['date_preset' => 'invalid_preset']))
            ->assertSessionHasErrors(['date_preset']);
    }

    public function test_staff_cannot_access_reports_export(): void
    {
        $response = $this->actingAs($this->staff)->get(route('reports.export'));
        $response->assertRedirect(route('staff.dashboard'));
    }

    public function test_category_filter_recalculates_all_report_sections_and_all_categories_restores_totals(): void
    {
        $otherSupplier = Supplier::create(['supplier_name' => 'Beta Labs']);

        // Protein products: 1 in-stock (20 units), 1 low-stock & expired (4 units), 1 out-of-stock (0 units)
        // Total Protein: 3 products, 24 units, cost = 20*100 + 4*50 + 0*80 = 2200, retail = 20*150 + 4*90 + 0*120 = 3360
        Product::create([
            'product_name'        => 'Protein Alpha',
            'category_id'         => $this->protein->id,
            'supplier_id'         => $this->supplier->id,
            'purchase_price'      => 100,
            'stock_quantity'      => 20,
            'low_stock_threshold' => 5,
            'expiration_date'     => now()->addMonths(6)->toDateString(),
        ]);

        Product::create([
            'product_name'        => 'Protein Expired Low',
            'category_id'         => $this->protein->id,
            'supplier_id'         => $this->supplier->id,
            'purchase_price'      => 50,
            'stock_quantity'      => 4,
            'low_stock_threshold' => 5,
            'expiration_date'     => now()->subDays(2)->toDateString(),
        ]);

        Product::create([
            'product_name'        => 'Protein Out',
            'category_id'         => $this->protein->id,
            'supplier_id'         => $this->supplier->id,
            'purchase_price'      => 80,
            'stock_quantity'      => 0,
            'low_stock_threshold' => 5,
        ]);

        // Creatine products: 1 in-stock & expiring soon (10 units)
        // Creatine totals: 1 product, 10 units, cost = 2000, retail = 3000
        Product::create([
            'product_name'        => 'Creatine Beta',
            'category_id'         => $this->creatine->id,
            'supplier_id'         => $otherSupplier->id,
            'purchase_price'      => 200,
            'stock_quantity'      => 10,
            'low_stock_threshold' => 5,
            'expiration_date'     => now()->addDays(15)->toDateString(),
        ]);

        // 1. Filtered by Protein
        $proteinResponse = $this->actingAs($this->admin)->get(route('reports.index', [
            'category' => 'Protein',
        ]));

        $proteinResponse->assertOk()
            ->assertViewHas('totalProducts', 3)
            ->assertViewHas('totalStockUnits', 24)
            ->assertViewHas('totalInventoryCost', 2200.0)
            ->assertViewMissing('totalRetailValue')
            ->assertDontSee('Retail Value (On-Hand)')
            ->assertViewHas('inStockCount', 1)
            ->assertViewHas('lowStockCount', 1)
            ->assertViewHas('outOfStockCount', 1)
            ->assertViewHas('expiredCount', 1)
            ->assertSee('Protein Alpha')
            ->assertSee('Protein Expired Low')
            ->assertSee('Protein Out')
            ->assertDontSee('Creatine Beta')
            ->assertDontSee('Beta Labs');

        $this->assertCount(1, $proteinResponse->viewData('categoryBreakdown'));
        $this->assertCount(1, $proteinResponse->viewData('supplierBreakdown'));
        $this->assertCount(2, $proteinResponse->viewData('replenishmentList'));
        $this->assertCount(1, $proteinResponse->viewData('shelfLifeAlerts'));

        // 2. Restored to All Categories
        $allResponse = $this->actingAs($this->admin)->get(route('reports.index', [
            'category' => 'all',
        ]));

        $allResponse->assertOk()
            ->assertViewHas('totalProducts', 4)
            ->assertViewHas('totalStockUnits', 34)
            ->assertViewHas('totalInventoryCost', 4200.0)
            ->assertViewMissing('totalRetailValue')
            ->assertDontSee('Retail Value (On-Hand)')
            ->assertViewHas('inStockCount', 2)
            ->assertViewHas('lowStockCount', 1)
            ->assertViewHas('outOfStockCount', 1)
            ->assertViewHas('expiredCount', 1)
            ->assertSee('Protein Alpha')
            ->assertSee('Creatine Beta')
            ->assertSee('Beta Labs');

        $this->assertCount(2, $allResponse->viewData('categoryBreakdown'));
        $this->assertCount(2, $allResponse->viewData('supplierBreakdown'));
        $this->assertCount(2, $allResponse->viewData('replenishmentList'));
        $this->assertCount(2, $allResponse->viewData('shelfLifeAlerts'));
    }
}
