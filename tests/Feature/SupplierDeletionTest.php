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

class SupplierDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_permanently_delete_supplier_without_links(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $supplier = Supplier::create(['supplier_name' => 'Unused Supplier']);

        $response = $this->actingAs($admin)->delete(route('suppliers.destroy', $supplier->id));

        $response->assertRedirect(route('suppliers.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('suppliers', ['id' => $supplier->id]);
    }

    public function test_admin_archives_supplier_with_linked_product_and_can_restore_it(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $category = Category::create(['name' => 'Proteins', 'slug' => 'proteins']);
        $supplier = Supplier::create(['supplier_name' => 'Active Nutrition']);

        $product = Product::create([
            'product_name' => 'Whey Isolate',
            'category_id' => $category->id,
            'supplier_id' => $supplier->id,
            'purchase_price' => 1200,
            'stock_quantity' => 5,
            'low_stock_threshold' => 2,
        ]);

        // Archive
        $deleteResponse = $this->actingAs($admin)->delete(route('suppliers.destroy', $supplier->id));
        $deleteResponse->assertRedirect(route('suppliers.index'));
        $deleteResponse->assertSessionHas('success');
        $this->assertSoftDeleted('suppliers', ['id' => $supplier->id]);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'supplier_id' => $supplier->id]);

        // Excluded from active list, visible in archived tab
        $this->actingAs($admin)->get(route('suppliers.index'))
            ->assertOk()
            ->assertSee('0 Suppliers Registered')
            ->assertSee('No suppliers found.');

        $this->actingAs($admin)->get('/suppliers?tab=archived')
            ->assertOk()
            ->assertSee('Active Nutrition');

        // Restore
        $restoreResponse = $this->actingAs($admin)->patch(route('suppliers.restore', $supplier->id));
        $restoreResponse->assertRedirect(route('suppliers.index'));
        $restoreResponse->assertSessionHas('success');
        $this->assertDatabaseHas('suppliers', ['id' => $supplier->id, 'deleted_at' => null]);
    }

    public function test_staff_cannot_delete_or_restore_supplier(): void
    {
        $staff = User::factory()->create(['role' => 'staff', 'status' => 'active']);
        $supplier = Supplier::create(['supplier_name' => 'Protected Supplier']);

        $this->actingAs($staff)->delete(route('suppliers.destroy', $supplier->id))
            ->assertRedirect(route('staff.dashboard'));

        $this->actingAs($staff)->patch(route('suppliers.restore', $supplier->id))
            ->assertRedirect(route('staff.dashboard'));

        $this->assertDatabaseHas('suppliers', ['id' => $supplier->id, 'deleted_at' => null]);
    }

    public function test_admin_archives_supplier_referenced_by_pending_and_completed_deliveries(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $procurement = User::factory()->create(['role' => 'procurement', 'status' => 'active']);
        $category = Category::create(['name' => 'Electrolytes', 'slug' => 'electrolytes']);
        $product = Product::create([
            'product_name'        => 'Hydration Mix',
            'category_id'         => $category->id,
            'supplier_id'         => null,
            'purchase_price'      => 600,
            'stock_quantity'      => 0,
            'low_stock_threshold' => 5,
        ]);

        $pendingSupplier = Supplier::create(['supplier_name' => 'Pending Delivery Supplier']);
        SupplierDelivery::create([
            'supplier_id'            => $pendingSupplier->id,
            'product_id'             => $product->id,
            'expected_quantity'      => 12,
            'expected_delivery_date' => now()->addDays(3)->toDateString(),
            'status'                 => SupplierDelivery::STATUS_PENDING,
            'created_by'             => $procurement->id,
        ]);

        $this->actingAs($admin)->delete(route('suppliers.destroy', $pendingSupplier->id))
            ->assertRedirect(route('suppliers.index'))
            ->assertSessionHas('success');
        $this->assertSoftDeleted('suppliers', ['id' => $pendingSupplier->id]);

        $completedSupplier = Supplier::create(['supplier_name' => 'Completed Delivery Supplier']);
        SupplierDelivery::create([
            'supplier_id'              => $completedSupplier->id,
            'product_id'               => $product->id,
            'expected_quantity'        => 12,
            'actual_received_quantity' => 12,
            'expected_delivery_date'   => now()->toDateString(),
            'status'                   => SupplierDelivery::STATUS_RECEIVED,
            'created_by'               => $procurement->id,
            'received_by'              => $admin->id,
            'received_at'              => now(),
        ]);

        $this->actingAs($admin)->delete(route('suppliers.destroy', $completedSupplier->id))
            ->assertRedirect(route('suppliers.index'))
            ->assertSessionHas('success');
        $this->assertSoftDeleted('suppliers', ['id' => $completedSupplier->id]);
    }

    public function test_historical_inventory_transaction_preserves_archived_supplier_relationship(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $category = Category::create(['name' => 'Recovery', 'slug' => 'recovery']);
        $supplier = Supplier::create(['supplier_name' => 'Archived Logistics Co']);
        $product = Product::create([
            'product_name'        => 'Glutamine Powder',
            'category_id'         => $category->id,
            'supplier_id'         => $supplier->id,
            'purchase_price'      => 700,
            'stock_quantity'      => 10,
            'low_stock_threshold' => 4,
        ]);

        $tx = InventoryTransaction::create([
            'product_id'       => $product->id,
            'user_id'          => $admin->id,
            'supplier_id'      => $supplier->id,
            'transaction_type' => 'stock_in',
            'quantity'         => 10,
            'remarks'          => 'Supplier batch before archive',
        ]);

        $this->actingAs($admin)->delete(route('suppliers.destroy', $supplier->id));
        $this->assertSoftDeleted('suppliers', ['id' => $supplier->id]);

        $loadedTx = InventoryTransaction::with('supplier')->findOrFail($tx->id);
        $this->assertNotNull($loadedTx->supplier);
        $this->assertSame('Archived Logistics Co', $loadedTx->supplier->supplier_name);
    }
}
