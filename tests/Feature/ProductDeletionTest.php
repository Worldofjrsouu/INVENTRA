<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\SupplierDelivery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_permanently_delete_product_without_transaction_history(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $category = Category::create(['name' => 'Proteins', 'slug' => 'proteins']);
        $product = Product::create([
            'product_name' => 'Disposable Whey',
            'category_id' => $category->id,
            'purchase_price' => 1000,
            'stock_quantity' => 0,
            'low_stock_threshold' => 5,
        ]);

        $response = $this->actingAs($admin)->delete(route('products.destroy', $product));

        $response->assertRedirect(route('products.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_admin_archives_product_with_transaction_history_preserving_audit_trail(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $category = Category::create(['name' => 'Creatine', 'slug' => 'creatine']);
        $product = Product::create([
            'product_name' => 'Tracked Creatine',
            'category_id' => $category->id,
            'purchase_price' => 500,
            'stock_quantity' => 0,
            'low_stock_threshold' => 5,
        ]);

        $tx = InventoryTransaction::create([
            'product_id' => $product->id,
            'user_id' => $admin->id,
            'transaction_type' => 'stock_in',
            'quantity' => 10,
            'remarks' => 'Initial stock',
        ]);

        $response = $this->actingAs($admin)->delete(route('products.destroy', $product));

        $response->assertRedirect(route('products.index'));
        $response->assertSessionHas('success');
        $this->assertSoftDeleted('products', ['id' => $product->id]);
        $this->assertDatabaseHas('inventory_transactions', ['id' => $tx->id, 'product_id' => $product->id]);
    }

    public function test_staff_cannot_delete_product(): void
    {
        $staff = User::factory()->create(['role' => 'staff', 'status' => 'active']);
        $category = Category::create(['name' => 'Vitamins', 'slug' => 'vitamins']);
        $product = Product::create([
            'product_name' => 'Multivitamin',
            'category_id' => $category->id,
            'purchase_price' => 300,
            'stock_quantity' => 5,
            'low_stock_threshold' => 2,
        ]);

        $response = $this->actingAs($staff)->delete(route('products.destroy', $product));

        $response->assertRedirect(route('staff.dashboard'));
        $this->assertDatabaseHas('products', ['id' => $product->id, 'deleted_at' => null]);
    }

    public function test_admin_archives_product_referenced_by_pending_and_completed_deliveries(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $procurement = User::factory()->create(['role' => 'procurement', 'status' => 'active']);
        $category = Category::create(['name' => 'Amino Acids', 'slug' => 'amino-acids']);
        $supplier = Supplier::create(['supplier_name' => 'Apex Supply']);

        $pendingProduct = Product::create([
            'product_name'        => 'Pending Delivery BCAA',
            'category_id'         => $category->id,
            'supplier_id'         => $supplier->id,
            'purchase_price'      => 800,
            'stock_quantity'      => 0,
            'low_stock_threshold' => 5,
        ]);

        SupplierDelivery::create([
            'supplier_id'            => $supplier->id,
            'product_id'             => $pendingProduct->id,
            'expected_quantity'      => 10,
            'expected_delivery_date' => now()->addDays(2)->toDateString(),
            'status'                 => SupplierDelivery::STATUS_PENDING,
            'created_by'             => $procurement->id,
        ]);

        // Active/pending delivery blocks archival so scheduled stock is never stranded
        $this->actingAs($admin)->delete(route('products.destroy', $pendingProduct))
            ->assertRedirect(route('products.index'))
            ->assertSessionHasErrors('product');
        $this->assertDatabaseHas('products', ['id' => $pendingProduct->id, 'deleted_at' => null]);

        // Zero-stock product with only completed historical delivery can be safely archived
        $completedProduct = Product::create([
            'product_name'        => 'Completed Delivery BCAA',
            'category_id'         => $category->id,
            'supplier_id'         => $supplier->id,
            'purchase_price'      => 850,
            'stock_quantity'      => 0,
            'low_stock_threshold' => 5,
        ]);

        SupplierDelivery::create([
            'supplier_id'              => $supplier->id,
            'product_id'               => $completedProduct->id,
            'expected_quantity'        => 15,
            'actual_received_quantity' => 15,
            'expected_delivery_date'   => now()->toDateString(),
            'status'                   => SupplierDelivery::STATUS_RECEIVED,
            'created_by'               => $procurement->id,
            'received_by'              => $admin->id,
            'received_at'              => now(),
        ]);

        $this->actingAs($admin)->delete(route('products.destroy', $completedProduct))
            ->assertRedirect(route('products.index'))
            ->assertSessionHas('success');
        $this->assertSoftDeleted('products', ['id' => $completedProduct->id]);
    }

    public function test_historical_inventory_transaction_preserves_archived_product_relationship(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $category = Category::create(['name' => 'Pre-Workout', 'slug' => 'pre-workout']);
        $product = Product::create([
            'product_name'        => 'Archived Pre-Workout',
            'category_id'         => $category->id,
            'purchase_price'      => 900,
            'stock_quantity'      => 0,
            'low_stock_threshold' => 3,
        ]);

        $tx = InventoryTransaction::create([
            'product_id'       => $product->id,
            'user_id'          => $admin->id,
            'transaction_type' => 'stock_in',
            'quantity'         => 10,
            'remarks'          => 'Initial batch before archive',
        ]);

        $this->actingAs($admin)->delete(route('products.destroy', $product));
        $this->assertSoftDeleted('products', ['id' => $product->id]);

        $loadedTx = InventoryTransaction::with('product')->findOrFail($tx->id);
        $this->assertNotNull($loadedTx->product);
        $this->assertSame('Archived Pre-Workout', $loadedTx->product->product_name);
    }
}
