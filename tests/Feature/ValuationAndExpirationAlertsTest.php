<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\GymSetting;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ValuationAndExpirationAlertsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $procurement;
    private Category $category;
    private Supplier $supplier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin       = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $this->procurement = User::factory()->create(['role' => 'procurement', 'status' => 'active']);
        $this->category    = Category::create(['name' => 'Proteins', 'slug' => 'proteins']);
        $this->supplier    = Supplier::create(['supplier_name' => 'ShelfLife Supply']);
    }

    public function test_expiration_metrics_enforce_consistent_boundaries_and_exclude_zero_stock_across_all_dashboards(): void
    {
        // Configure alert window to 30 days
        GymSetting::create([
            'gym_name'              => 'INVENTRA Gym',
            'expiration_alert_days' => 30,
            'updated_by'            => $this->admin->id,
        ]);

        // 1. Expired (yesterday) with stock -> counts ONLY as expired, NOT expiringSoon
        $expiredInStock = Product::create([
            'product_name'        => 'Expired In-Stock Whey',
            'category_id'         => $this->category->id,
            'supplier_id'         => $this->supplier->id,
            'purchase_price'      => 1000.00,
            'stock_quantity'      => 5,
            'low_stock_threshold' => 2,
            'expiration_date'     => Carbon::today()->subDay()->toDateString(),
        ]);

        // 2. Expiring today (boundary start) with stock -> counts ONLY as expiringSoon
        $expiringToday = Product::create([
            'product_name'        => 'Expiring Today BCAA',
            'category_id'         => $this->category->id,
            'supplier_id'         => $this->supplier->id,
            'purchase_price'      => 500.00,
            'stock_quantity'      => 4,
            'low_stock_threshold' => 2,
            'expiration_date'     => Carbon::today()->toDateString(),
        ]);

        // 3. Expiring at exact cutoff (+30 days) with stock -> counts as expiringSoon
        $expiringAtCutoff = Product::create([
            'product_name'        => 'Expiring Day 30 Creatine',
            'category_id'         => $this->category->id,
            'supplier_id'         => $this->supplier->id,
            'purchase_price'      => 800.00,
            'stock_quantity'      => 3,
            'low_stock_threshold' => 2,
            'expiration_date'     => Carbon::today()->addDays(30)->toDateString(),
        ]);

        // 4. Expiring day 31 (just outside configured 30-day window) with stock -> NEITHER
        Product::create([
            'product_name'        => 'Safe Day 31 Pre-Workout',
            'category_id'         => $this->category->id,
            'supplier_id'         => $this->supplier->id,
            'purchase_price'      => 900.00,
            'stock_quantity'      => 6,
            'low_stock_threshold' => 2,
            'expiration_date'     => Carbon::today()->addDays(31)->toDateString(),
        ]);

        // 5. Zero-stock expiring in 5 days -> MUST BE EXCLUDED from both counts
        Product::create([
            'product_name'        => 'Zero-Stock Soon Item',
            'category_id'         => $this->category->id,
            'supplier_id'         => $this->supplier->id,
            'purchase_price'      => 700.00,
            'stock_quantity'      => 0,
            'low_stock_threshold' => 2,
            'expiration_date'     => Carbon::today()->addDays(5)->toDateString(),
        ]);

        // 6. Zero-stock already expired -> MUST BE EXCLUDED from expired count
        Product::create([
            'product_name'        => 'Zero-Stock Expired Item',
            'category_id'         => $this->category->id,
            'supplier_id'         => $this->supplier->id,
            'purchase_price'      => 700.00,
            'stock_quantity'      => 0,
            'low_stock_threshold' => 2,
            'expiration_date'     => Carbon::today()->subDays(10)->toDateString(),
        ]);

        // Centralized InventoryService metrics
        $metrics = app(InventoryService::class)->getMetrics();
        $this->assertArrayNotHasKey('totalRetailValue', $metrics);
        $this->assertSame(30, $metrics['expirationAlertDays']);
        $this->assertSame(1, $metrics['expiredCount']);
        $this->assertSame(2, $metrics['expiringSoonCount']);
        // Acquisition cost = (5*1000) + (4*500) + (3*800) + (6*900) = 5000 + 2000 + 2400 + 5400 = 14800
        $this->assertEquals(14800.00, $metrics['totalCostValue']);

        // Admin Dashboard matches centralized metrics (excludes zero-stock!)
        $adminDash = $this->actingAs($this->admin)->get(route('dashboard'));
        $adminDash->assertOk()
            ->assertViewHas('expiredCount', 1)
            ->assertViewHas('expiringSoonCount', 2)
            ->assertViewHas('expirationAlertDays', 30)
            ->assertSee('Expiring Soon (30 Days)')
            ->assertDontSee('Retail Value (On-Hand)');

        // Procurement Dashboard expiringSoonList excludes already-expired items AND zero-stock items!
        $procDash = $this->actingAs($this->procurement)->get(route('procurement.dashboard'));
        $procDash->assertOk()
            ->assertViewHas('expiredCount', 1)
            ->assertViewHas('expiringSoonCount', 2)
            ->assertViewHas('expirationAlertDays', 30);

        $procExpiringIds = $procDash->viewData('expiringSoonList')->pluck('id')->all();
        $this->assertContains($expiringToday->id, $procExpiringIds);
        $this->assertContains($expiringAtCutoff->id, $procExpiringIds);
        $this->assertNotContains($expiredInStock->id, $procExpiringIds);
        $this->assertCount(2, $procExpiringIds);

        // Reports UI removes Retail Value and uses configured 30-day window
        $reports = $this->actingAs($this->admin)->get(route('reports.index'));
        $reports->assertOk()
            ->assertViewMissing('totalRetailValue')
            ->assertViewHas('expiringSoonCount', 2)
            ->assertViewHas('expirationAlertDays', 30)
            ->assertSee('Expiring Soon (30 Days)')
            ->assertDontSee('Retail Value (On-Hand)')
            ->assertDontSee('Estimated sell-through value');
    }

    public function test_admin_can_configure_expiration_alert_days_and_invalid_values_are_rejected(): void
    {
        // Reject 0 and 366
        $this->actingAs($this->admin)
            ->put(route('settings.gym.update'), [
                'gym_name'              => 'INVENTRA Gym',
                'expiration_alert_days' => 0,
            ])
            ->assertSessionHasErrors('expiration_alert_days');

        $this->actingAs($this->admin)
            ->put(route('settings.gym.update'), [
                'gym_name'              => 'INVENTRA Gym',
                'expiration_alert_days' => 366,
            ])
            ->assertSessionHasErrors('expiration_alert_days');

        // Default is 60 when not configured
        $this->assertSame(60, GymSetting::expirationAlertDays());

        // Valid update to 45 days persists and is reflected by GymSetting::expirationAlertDays()
        $this->actingAs($this->admin)
            ->put(route('settings.gym.update'), [
                'gym_name'              => 'INVENTRA Gym',
                'expiration_alert_days' => 45,
            ])
            ->assertRedirect(route('settings.index'))
            ->assertSessionHas('success');

        $this->assertSame(45, GymSetting::expirationAlertDays());
        $this->assertDatabaseHas('gym_settings', ['expiration_alert_days' => 45]);
    }
}
