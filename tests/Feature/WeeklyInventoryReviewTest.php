<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\InventoryReview;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WeeklyInventoryReviewTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $staff;
    private User $procurement;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin       = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $this->staff       = User::factory()->create(['role' => 'staff', 'status' => 'active']);
        $this->procurement = User::factory()->create(['role' => 'procurement', 'status' => 'active']);
        $category          = Category::create(['name' => 'Protein', 'slug' => 'protein']);
        $supplier          = Supplier::create(['supplier_name' => 'Review Supply']);

        $this->product = Product::create([
            'product_name'        => 'Review Whey 5lb',
            'category_id'         => $category->id,
            'supplier_id'         => $supplier->id,
            'purchase_price'      => 1500.00,
            'stock_quantity'      => 12,
            'low_stock_threshold' => 5,
        ]);
    }

    public function test_zero_variance_review_marks_verified_without_creating_transaction(): void
    {
        $this->actingAs($this->staff)
            ->post(route('staff.inventory.reviews.store'), [
                'product_id'        => $this->product->id,
                'physical_quantity' => 12,
                'review_date'       => now()->toDateString(),
                'notes'             => 'All 12 tubs confirmed on shelf.',
            ])
            ->assertRedirect(route('staff.inventory.reviews.index'))
            ->assertSessionHas('success');

        $review = InventoryReview::firstOrFail();
        $this->assertSame(12, $review->system_quantity);
        $this->assertSame(12, $review->physical_quantity);
        $this->assertSame(0, $review->variance);
        $this->assertSame(InventoryReview::STATUS_VERIFIED, $review->status);
        $this->assertNull($review->inventory_transaction_id);
        $this->assertSame($this->staff->id, $review->reviewed_by);
        $this->assertSame(0, InventoryTransaction::count());
        $this->assertSame(12, $this->product->fresh()->stock_quantity);
    }

    public function test_nonzero_variance_review_reconciles_atomically_via_adjustment_transaction(): void
    {
        $this->actingAs($this->admin)
            ->post(route('inventory.reviews.store'), [
                'product_id'        => $this->product->id,
                'physical_quantity' => 9,
                'review_date'       => now()->toDateString(),
                'notes'             => '3 tubs missing during weekly check',
            ])
            ->assertRedirect(route('inventory.reviews.index'))
            ->assertSessionHas('success');

        $review = InventoryReview::firstOrFail();
        $tx     = InventoryTransaction::firstOrFail();

        $this->assertSame(12, $review->system_quantity);
        $this->assertSame(9, $review->physical_quantity);
        $this->assertSame(-3, $review->variance);
        $this->assertSame(InventoryReview::STATUS_ADJUSTED, $review->status);
        $this->assertSame($tx->id, $review->inventory_transaction_id);
        $this->assertSame(InventoryTransaction::TYPE_ADJUSTMENT, $tx->transaction_type);
        $this->assertSame(12, $tx->quantity_before);
        $this->assertSame(9, $tx->quantity_after);
        $this->assertSame(9, $this->product->fresh()->stock_quantity);
        $this->assertSame(9, (int) ProductBatch::where('product_id', $this->product->id)->sum('quantity_remaining'));
    }

    public function test_invalid_or_archived_product_review_is_rejected_without_persisting_review(): void
    {
        // Negative physical count rejected
        $this->actingAs($this->staff)
            ->post(route('staff.inventory.reviews.store'), [
                'product_id'        => $this->product->id,
                'physical_quantity' => -2,
            ])
            ->assertSessionHasErrors('physical_quantity');

        // Archived product rejected
        $archived = Product::create([
            'product_name'        => 'Archived Review Item',
            'category_id'         => $this->product->category_id,
            'supplier_id'         => $this->product->supplier_id,
            'purchase_price'      => 500.00,
            'stock_quantity'      => 0,
            'low_stock_threshold' => 2,
        ]);
        $archived->delete();

        $this->actingAs($this->admin)
            ->post(route('inventory.reviews.store'), [
                'product_id'        => $archived->id,
                'physical_quantity' => 5,
            ])
            ->assertSessionHasErrors('product_id');

        $this->assertSame(0, InventoryReview::count());
        $this->assertSame(0, InventoryTransaction::count());
    }

    public function test_procurement_officer_and_guests_cannot_access_or_submit_physical_inventory_reviews(): void
    {
        $this->get(route('inventory.reviews.index'))->assertRedirect(route('login'));
        $this->get(route('staff.inventory.reviews.index'))->assertRedirect(route('login'));

        $this->actingAs($this->procurement)->get(route('inventory.reviews.index'))->assertRedirect(route('procurement.dashboard'));
        $this->actingAs($this->procurement)->get(route('staff.inventory.reviews.index'))->assertRedirect(route('procurement.dashboard'));

        $this->actingAs($this->procurement)
            ->post(route('inventory.reviews.store'), [
                'product_id'        => $this->product->id,
                'physical_quantity' => 5,
            ])
            ->assertRedirect(route('procurement.dashboard'));

        $this->actingAs($this->procurement)
            ->post(route('staff.inventory.reviews.store'), [
                'product_id'        => $this->product->id,
                'physical_quantity' => 5,
            ])
            ->assertRedirect(route('procurement.dashboard'));

        $this->assertSame(0, InventoryReview::count());
        $this->assertSame(12, $this->product->fresh()->stock_quantity);
    }
}
