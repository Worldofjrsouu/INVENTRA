<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DuplicateProductProtectionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Category $category;
    private Supplier $supplierA;
    private Supplier $supplierB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin     = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $this->category  = Category::create(['name' => 'Protein', 'slug' => 'protein']);
        $this->supplierA = Supplier::create(['supplier_name' => 'Supplier Alpha']);
        $this->supplierB = Supplier::create(['supplier_name' => 'Supplier Beta']);
    }

    public function test_database_unique_constraint_prevents_concurrent_duplicate_active_products(): void
    {
        $first = Product::create([
            'product_name'        => 'Whey Protein 5lb Chocolate',
            'brand'               => 'Optimum Nutrition',
            'category_id'         => $this->category->id,
            'supplier_id'         => $this->supplierA->id,
            'purchase_price'      => 2400.00,
            'stock_quantity'      => 10,
            'low_stock_threshold' => 3,
        ]);

        $this->assertNotNull($first->active_identity_key);

        // Simulate a concurrent request bypassing pre-check with different casing/whitespace
        $this->expectException(QueryException::class);

        Product::create([
            'product_name'        => '  whey protein 5lb chocolate  ',
            'brand'               => 'optimum nutrition',
            'category_id'         => $this->category->id,
            'supplier_id'         => $this->supplierA->id,
            'purchase_price'      => 2400.00,
            'stock_quantity'      => 5,
            'low_stock_threshold' => 3,
        ]);
    }

    public function test_legitimate_variants_by_size_flavor_brand_or_supplier_are_permitted(): void
    {
        $base = Product::create([
            'product_name'        => 'Whey Protein 5lb Chocolate',
            'brand'               => 'Optimum Nutrition',
            'category_id'         => $this->category->id,
            'supplier_id'         => $this->supplierA->id,
            'purchase_price'      => 2400.00,
            'stock_quantity'      => 10,
            'low_stock_threshold' => 3,
        ]);

        // Different flavor/size variant
        $flavorVariant = Product::create([
            'product_name'        => 'Whey Protein 2lb Vanilla',
            'brand'               => 'Optimum Nutrition',
            'category_id'         => $this->category->id,
            'supplier_id'         => $this->supplierA->id,
            'purchase_price'      => 1250.00,
            'stock_quantity'      => 8,
            'low_stock_threshold' => 3,
        ]);

        // Same name, different brand
        $brandVariant = Product::create([
            'product_name'        => 'Whey Protein 5lb Chocolate',
            'brand'               => 'MuscleTech',
            'category_id'         => $this->category->id,
            'supplier_id'         => $this->supplierA->id,
            'purchase_price'      => 2200.00,
            'stock_quantity'      => 6,
            'low_stock_threshold' => 3,
        ]);

        // Same name & brand, different supplier
        $supplierVariant = Product::create([
            'product_name'        => 'Whey Protein 5lb Chocolate',
            'brand'               => 'Optimum Nutrition',
            'category_id'         => $this->category->id,
            'supplier_id'         => $this->supplierB->id,
            'purchase_price'      => 2350.00,
            'stock_quantity'      => 4,
            'low_stock_threshold' => 3,
        ]);

        $this->assertSame(4, Product::count());
        $this->assertNotSame($base->active_identity_key, $flavorVariant->active_identity_key);
        $this->assertNotSame($base->active_identity_key, $brandVariant->active_identity_key);
        $this->assertNotSame($base->active_identity_key, $supplierVariant->active_identity_key);
    }

    public function test_archived_duplicates_hold_null_identity_key_and_conflicting_restore_returns_validation_error(): void
    {
        $archived1 = Product::create([
            'product_name'        => 'Creatine Monohydrate',
            'brand'               => 'MuscleTech',
            'category_id'         => $this->category->id,
            'supplier_id'         => $this->supplierA->id,
            'purchase_price'      => 800.00,
            'stock_quantity'      => 0,
            'low_stock_threshold' => 5,
        ]);
        $archived1->delete();
        $this->assertNull($archived1->fresh()->active_identity_key);

        // Creating a canonical active product after archiving succeeds
        $canonical = Product::create([
            'product_name'        => 'Creatine Monohydrate',
            'brand'               => 'MuscleTech',
            'category_id'         => $this->category->id,
            'supplier_id'         => $this->supplierA->id,
            'purchase_price'      => 800.00,
            'stock_quantity'      => 5,
            'low_stock_threshold' => 5,
        ]);
        $this->assertNotNull($canonical->active_identity_key);

        // Restoring the archived duplicate while canonical is active must fail gracefully (not 500)
        $this->actingAs($this->admin)
            ->patch(route('products.restore', $archived1->id))
            ->assertRedirect(route('products.index', ['tab' => 'archived']))
            ->assertSessionHasErrors('product');

        $this->assertSoftDeleted('products', ['id' => $archived1->id]);
    }

    public function test_http_store_rejects_duplicate_product_with_friendly_validation_message(): void
    {
        Product::create([
            'product_name'        => 'BCAA Powder',
            'brand'               => 'Xtend',
            'category_id'         => $this->category->id,
            'supplier_id'         => $this->supplierA->id,
            'purchase_price'      => 1000.00,
            'stock_quantity'      => 10,
            'low_stock_threshold' => 5,
        ]);

        $this->actingAs($this->admin)
            ->post(route('products.store'), [
                'product_name'        => 'bcaa powder',
                'brand'               => 'XTEND',
                'category_id'         => $this->category->id,
                'supplier_id'         => $this->supplierA->id,
                'purchase_price'      => 1000.00,
                'stock_quantity'      => 5,
                'low_stock_threshold' => 5,
            ])
            ->assertSessionHasErrors('product_name');

        $this->assertSame(1, Product::count());
    }
}
