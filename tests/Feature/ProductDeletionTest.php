<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\InventoryTransaction;
use App\Models\Product;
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
            'stock_quantity' => 10,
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
}
