<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\GymSetting;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\ReplenishmentRequest;
use App\Models\Supplier;
use App\Models\SupplierDelivery;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BatchExpirationAndFefoTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $staff;
    private User $procurement;
    private Category $category;
    private Supplier $supplier;
    private InventoryService $inventoryService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin            = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $this->staff            = User::factory()->create(['role' => 'staff', 'status' => 'active']);
        $this->procurement      = User::factory()->create(['role' => 'procurement', 'status' => 'active']);
        $this->category         = Category::create(['name' => 'Proteins', 'slug' => 'proteins']);
        $this->supplier         = Supplier::create(['supplier_name' => 'Batch Supply Co.']);
        $this->inventoryService = app(InventoryService::class);
    }

    public function test_multiple_stock_receipts_preserve_separate_expiration_dates_and_mixed_metrics(): void
    {
        GymSetting::create([
            'gym_name'              => 'INVENTRA Gym',
            'expiration_alert_days' => 60,
            'updated_by'            => $this->admin->id,
        ]);

        $product = Product::create([
            'product_name'        => 'Whey Isolate Batch Test',
            'brand'               => 'Optimum',
            'category_id'         => $this->category->id,
            'supplier_id'         => $this->supplier->id,
            'purchase_price'      => 1000.00,
            'stock_quantity'      => 0,
            'low_stock_threshold' => 5,
        ]);

        $expSoon = Carbon::today()->addDays(15)->toDateString();
        $expFar  = Carbon::today()->addMonths(12)->toDateString();

        // Batch 1: 20 units expiring in 15 days
        $this->inventoryService->recordStockIn($product->id, 20, $this->staff->id, $this->supplier->id, 'Batch 1', $expSoon, 'LOT-A');

        // Batch 2: 30 units expiring in 12 months (must NOT overwrite Batch 1's expiration!)
        $this->inventoryService->recordStockIn($product->id, 30, $this->staff->id, $this->supplier->id, 'Batch 2', $expFar, 'LOT-B');

        $product->refresh();
        $this->assertSame(50, $product->stock_quantity);
        // Legacy product expiration_date stays synced to earliest active batch expiry (15 days)
        $this->assertSame($expSoon, $product->expiration_date->toDateString());
        $this->assertSame(2, ProductBatch::where('product_id', $product->id)->count());

        // Expiration metrics classify ONLY the 20 expiring units (not all 50!)
        $metrics = $this->inventoryService->getMetrics();
        $this->assertSame(1, $metrics['expiringSoonCount']);
        $this->assertSame(20, $metrics['expiringSoonUnits']);
        $this->assertSame(0, $metrics['expiredCount']);
        $this->assertSame(0, $metrics['expiredUnits']);
        $this->assertSame(50, (int) ProductBatch::where('product_id', $product->id)->sum('quantity_remaining'));
    }

    public function test_fefo_stock_out_consumes_earliest_expiration_spans_batches_and_leaves_undated_last(): void
    {
        $product = Product::create([
            'product_name'        => 'FEFO Creatine',
            'category_id'         => $this->category->id,
            'supplier_id'         => $this->supplier->id,
            'purchase_price'      => 800.00,
            'stock_quantity'      => 0,
            'low_stock_threshold' => 5,
        ]);

        $dateEarly = Carbon::today()->addDays(20)->toDateString();
        $dateLate  = Carbon::today()->addDays(120)->toDateString();

        // Receive undated first, then late, then early (out-of-order receipt!)
        $this->inventoryService->recordStockIn($product->id, 10, $this->staff->id, $this->supplier->id, 'Undated lot', null, 'LOT-UNDATED');
        $this->inventoryService->recordStockIn($product->id, 10, $this->staff->id, $this->supplier->id, 'Late lot', $dateLate, 'LOT-LATE');
        $this->inventoryService->recordStockIn($product->id, 10, $this->staff->id, $this->supplier->id, 'Early lot', $dateEarly, 'LOT-EARLY');

        // Stock-out 15 units -> must consume all 10 of LOT-EARLY + 5 of LOT-LATE; LOT-UNDATED remains untouched (10)
        $this->inventoryService->recordStockOut($product->id, 15, $this->staff->id, '[Dispensed / Gym Use] Member use');

        $this->assertSame(0, (int) ProductBatch::where('batch_code', 'LOT-EARLY')->value('quantity_remaining'));
        $this->assertSame(5, (int) ProductBatch::where('batch_code', 'LOT-LATE')->value('quantity_remaining'));
        $this->assertSame(10, (int) ProductBatch::where('batch_code', 'LOT-UNDATED')->value('quantity_remaining'));

        $product->refresh();
        $this->assertSame(15, $product->stock_quantity);
        // Nearest active expiry now advances to $dateLate!
        $this->assertSame($dateLate, $product->expiration_date->toDateString());

        // Stock-out another 8 units -> drains remaining 5 of LOT-LATE + 3 of LOT-UNDATED
        $this->inventoryService->recordStockOut($product->id, 8, $this->staff->id, '[Dispensed / Gym Use] Member use 2');
        $this->assertSame(0, (int) ProductBatch::where('batch_code', 'LOT-LATE')->value('quantity_remaining'));
        $this->assertSame(7, (int) ProductBatch::where('batch_code', 'LOT-UNDATED')->value('quantity_remaining'));

        $product->refresh();
        $this->assertSame(7, $product->stock_quantity);
        // No active dated batch remains -> product expiration_date is null
        $this->assertNull($product->expiration_date);
    }

    public function test_expired_stock_removal_prioritizes_expired_batches_and_clears_expired_metric(): void
    {
        $product = Product::create([
            'product_name'        => 'BCAA Shelf Test',
            'category_id'         => $this->category->id,
            'supplier_id'         => $this->supplier->id,
            'purchase_price'      => 900.00,
            'stock_quantity'      => 0,
            'low_stock_threshold' => 5,
        ]);

        $expiredDate = Carbon::today()->subDays(5)->toDateString();
        $freshDate   = Carbon::today()->addDays(90)->toDateString();

        $this->inventoryService->recordStockIn($product->id, 6, $this->staff->id, $this->supplier->id, 'Expired batch', $expiredDate, 'LOT-EXP');
        $this->inventoryService->recordStockIn($product->id, 14, $this->staff->id, $this->supplier->id, 'Fresh batch', $freshDate, 'LOT-FRESH');

        $beforeMetrics = $this->inventoryService->getMetrics();
        $this->assertSame(1, $beforeMetrics['expiredCount']);
        $this->assertSame(6, $beforeMetrics['expiredUnits']);

        // Remove 6 units with Expired Stock reason
        $this->inventoryService->recordStockOut($product->id, 6, $this->staff->id, '[Expired Stock] Disposed expired lot');

        $this->assertSame(0, (int) ProductBatch::where('batch_code', 'LOT-EXP')->value('quantity_remaining'));
        $this->assertSame(14, (int) ProductBatch::where('batch_code', 'LOT-FRESH')->value('quantity_remaining'));

        $afterMetrics = $this->inventoryService->getMetrics();
        $this->assertSame(0, $afterMetrics['expiredCount']);
        $this->assertSame(0, $afterMetrics['expiredUnits']);
        $this->assertSame($freshDate, $product->fresh()->expiration_date->toDateString());
    }

    public function test_delivery_receipt_and_adjustments_keep_batches_and_aggregate_stock_synchronized(): void
    {
        $product = Product::create([
            'product_name'        => 'Delivery Sync Protein',
            'category_id'         => $this->category->id,
            'supplier_id'         => $this->supplier->id,
            'purchase_price'      => 1200.00,
            'stock_quantity'      => 0,
            'low_stock_threshold' => 5,
        ]);

        $req = ReplenishmentRequest::create([
            'product_id'   => $product->id,
            'requested_by' => $this->staff->id,
            'quantity'     => 20,
            'priority'     => ReplenishmentRequest::PRIORITY_HIGH,
            'reason'       => 'Restock',
            'status'       => ReplenishmentRequest::STATUS_APPROVED,
            'reviewed_by'  => $this->admin->id,
            'reviewed_at'  => now(),
        ]);

        $delivery = SupplierDelivery::create([
            'supplier_id'              => $this->supplier->id,
            'product_id'               => $product->id,
            'replenishment_request_id' => $req->id,
            'expected_quantity'        => 20,
            'expected_delivery_date'   => now()->toDateString(),
            'supplier_reference'       => 'DR-BATCH-77',
            'status'                   => SupplierDelivery::STATUS_IN_TRANSIT,
            'created_by'               => $this->procurement->id,
        ]);

        $expDelivery = Carbon::today()->addDays(45)->toDateString();
        $confirmed = $this->inventoryService->confirmSupplierDeliveryReceipt(
            deliveryId: $delivery->id,
            actualQuantity: 20,
            staffUserId: $this->staff->id,
            expirationDate: $expDelivery
        );

        $this->assertDatabaseHas('product_batches', [
            'product_id'               => $product->id,
            'supplier_delivery_id'     => $confirmed->id,
            'inventory_transaction_id' => $confirmed->inventory_transaction_id,
            'batch_code'               => 'DR-BATCH-77',
            'quantity_received'        => 20,
            'quantity_remaining'       => 20,
        ]);

        // Downward adjustment (20 -> 16) consumes 4 from DR-BATCH-77
        $this->inventoryService->adjustStock($product->fresh(), 16, $this->admin->id, 'Recount down', 'Physical Count Discrepancy');
        $this->assertSame(16, (int) ProductBatch::where('batch_code', 'DR-BATCH-77')->value('quantity_remaining'));
        $this->assertSame(16, $product->fresh()->stock_quantity);

        // Upward adjustment (16 -> 19) creates ADJUSTMENT reconciliation batch of 3
        $this->inventoryService->adjustStock($product->fresh(), 19, $this->admin->id, 'Found 3 units', 'System Entry Correction');
        $this->assertDatabaseHas('product_batches', [
            'product_id'         => $product->id,
            'batch_code'         => ProductBatch::CODE_ADJUSTMENT,
            'quantity_received'  => 3,
            'quantity_remaining' => 3,
        ]);

        $this->assertSame(19, $product->fresh()->stock_quantity);
        $this->assertSame(19, (int) ProductBatch::where('product_id', $product->id)->sum('quantity_remaining'));
    }
}
