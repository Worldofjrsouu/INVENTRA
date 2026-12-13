<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryAdjustmentIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $staff;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $this->staff = User::factory()->create(['role' => 'staff', 'status' => 'active']);
        $category    = Category::create(['name' => 'Creatine', 'slug' => 'creatine']);
        $supplier    = Supplier::create(['supplier_name' => 'Core Supply']);

        $this->product = Product::create([
            'product_name'        => 'Micronized Creatine',
            'brand'               => 'Core',
            'category_id'         => $category->id,
            'supplier_id'         => $supplier->id,
            'purchase_price'      => 800.00,
            'stock_quantity'      => 20,
            'low_stock_threshold' => 5,
        ]);
    }

    public function test_adjustments_record_distinct_type_before_after_and_signed_delta(): void
    {
        // Downward adjustment via Admin endpoint (20 -> 15)
        $this->actingAs($this->admin)
            ->post(route('inventory.adjust'), [
                'product_id'   => $this->product->id,
                'new_quantity' => 15,
                'reason'       => 'Physical Count Discrepancy',
                'remarks'      => 'Shelf recount showed 15',
            ])
            ->assertRedirect(route('inventory.index'))
            ->assertSessionHas('success');

        $downTx = InventoryTransaction::latest('id')->firstOrFail();
        $this->assertSame(InventoryTransaction::TYPE_ADJUSTMENT, $downTx->transaction_type);
        $this->assertSame(5, $downTx->quantity);
        $this->assertSame(20, $downTx->quantity_before);
        $this->assertSame(15, $downTx->quantity_after);
        $this->assertSame(-5, $downTx->signedDelta());
        $this->assertStringContainsString('(from 20 to 15)', (string) $downTx->remarks);

        // Upward adjustment via Staff endpoint (15 -> 23)
        $this->actingAs($this->staff)
            ->from(route('staff.inventory.index'))
            ->post(route('staff.inventory.adjust'), [
                'product_id'   => $this->product->id,
                'new_quantity' => 23,
                'reason'       => 'System Entry Correction',
                'remarks'      => 'Found 8 misplaced units',
            ])
            ->assertRedirect(route('staff.inventory.index'))
            ->assertSessionHas('success');

        $upTx = InventoryTransaction::latest('id')->firstOrFail();
        $this->assertSame(InventoryTransaction::TYPE_ADJUSTMENT, $upTx->transaction_type);
        $this->assertSame(8, $upTx->quantity);
        $this->assertSame(15, $upTx->quantity_before);
        $this->assertSame(23, $upTx->quantity_after);
        $this->assertSame(8, $upTx->signedDelta());
        $this->assertStringContainsString('(from 15 to 23)', (string) $upTx->remarks);
    }

    public function test_concurrent_stock_change_before_lock_uses_authoritative_locked_quantity_in_audit_remarks(): void
    {
        /** @var InventoryService $service */
        $service = app(InventoryService::class);

        // Controller holds a stale Product instance (stock_quantity = 20)
        $staleProduct = Product::findOrFail($this->product->id);
        $this->assertSame(20, $staleProduct->stock_quantity);

        // Concurrent stock-out commits before the adjustment acquires the row lock (20 -> 14)
        $service->recordStockOut($this->product->id, 6, $this->staff->id, 'Concurrent gym dispensing');
        $this->assertSame(14, $this->product->fresh()->stock_quantity);

        // Now adjustment runs with the stale Product model targeting 10 units
        $tx = $service->adjustStock(
            product: $staleProduct,
            newQuantity: 10,
            userId: $this->admin->id,
            remarks: 'Cycle count confirmed 10',
            reason: 'Physical Count Discrepancy'
        );

        $this->assertNotNull($tx);
        $this->assertSame(InventoryTransaction::TYPE_ADJUSTMENT, $tx->transaction_type);
        $this->assertSame(14, $tx->quantity_before);
        $this->assertSame(10, $tx->quantity_after);
        $this->assertSame(4, $tx->quantity);
        $this->assertSame(-4, $tx->signedDelta());
        $this->assertStringContainsString('(from 14 to 10)', (string) $tx->remarks);
        $this->assertStringNotContainsString('(from 20 to 10)', (string) $tx->remarks);
    }

    public function test_reports_and_inventory_history_filter_distinguish_adjustments_from_stock_in_and_out(): void
    {
        /** @var InventoryService $service */
        $service = app(InventoryService::class);

        $service->recordStockIn($this->product->id, 5, $this->admin->id, null, 'Regular restock');
        $service->recordStockOut($this->product->id, 2, $this->staff->id, 'Regular issue');
        $service->adjustStock($this->product->fresh(), 20, $this->admin->id, 'Variance fix', 'Physical Count Discrepancy');

        // Reports summary counts must NOT conflate adjustments with stock_in or stock_out
        $reportRes = $this->actingAs($this->admin)->get(route('reports.index'));
        $reportRes->assertOk();
        $this->assertSame(1, $reportRes->viewData('stockInCount'));
        $this->assertSame(5, $reportRes->viewData('stockInTotalUnits'));
        $this->assertSame(1, $reportRes->viewData('stockOutCount'));
        $this->assertSame(2, $reportRes->viewData('stockOutTotalUnits'));
        $this->assertSame(1, $reportRes->viewData('adjustmentCount'));

        // Admin & Staff adjustment filter
        $this->actingAs($this->admin)
            ->get(route('inventory.index', ['tx_type' => 'adjustment']))
            ->assertOk()
            ->assertSee('Variance fix')
            ->assertDontSee('Regular restock');

        $this->actingAs($this->staff)
            ->get(route('staff.inventory.index', ['history_type' => 'adjustment']))
            ->assertOk()
            ->assertSee('Variance fix')
            ->assertDontSee('Regular restock');
    }
}
