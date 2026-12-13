<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\ReplenishmentRequest;
use App\Models\Supplier;
use App\Models\SupplierDelivery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DashboardActionQueuesTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $staff;
    protected User $procurement;
    protected Supplier $supplier;
    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create(['name' => 'Q Admin', 'email' => 'q_admin@example.com', 'password' => Hash::make('password123'), 'role' => 'admin', 'status' => 'active']);
        $this->staff = User::create(['name' => 'Q Staff', 'email' => 'q_staff@example.com', 'password' => Hash::make('password123'), 'role' => 'staff', 'status' => 'active']);
        $this->procurement = User::create(['name' => 'Q Proc', 'email' => 'q_proc@example.com', 'password' => Hash::make('password123'), 'role' => 'procurement', 'status' => 'active']);

        $category = Category::create(['name' => 'Proteins', 'slug' => 'proteins']);
        $this->supplier = Supplier::create(['supplier_name' => 'Queue Supplier']);
        $this->product = Product::create([
            'product_name'        => 'Queue Whey',
            'category_id'         => $category->id,
            'supplier_id'         => $this->supplier->id,
            'purchase_price'      => 1000,
            'stock_quantity'      => 2,
            'low_stock_threshold' => 10,
        ]);
    }

    protected function delivery(array $attrs): SupplierDelivery
    {
        return SupplierDelivery::create(array_merge([
            'supplier_id'            => $this->supplier->id,
            'product_id'             => $this->product->id,
            'expected_quantity'      => 10,
            'expected_delivery_date' => now()->toDateString(),
            'status'                 => SupplierDelivery::STATUS_PENDING,
            'created_by'             => $this->procurement->id,
        ], $attrs));
    }

    protected function request(array $attrs): ReplenishmentRequest
    {
        return ReplenishmentRequest::create(array_merge([
            'product_id'   => $this->product->id,
            'requested_by' => $this->staff->id,
            'quantity'     => 10,
            'priority'     => 'normal',
            'reason'       => 'Test',
            'status'       => 'pending',
        ], $attrs));
    }

    protected function seedScenario(): void
    {
        $this->request(['status' => 'pending']);
        $this->request(['status' => 'pending']);

        $reqA = $this->request(['status' => 'approved', 'quantity' => 50, 'reviewed_by' => $this->admin->id, 'reviewed_at' => now()]);
        $reqB = $this->request(['status' => 'approved', 'quantity' => 10, 'reviewed_by' => $this->admin->id, 'reviewed_at' => now()]);

        $this->delivery(['status' => 'pending', 'expected_delivery_date' => now()->subDays(5)->toDateString()]);
        $this->delivery(['status' => 'in_transit', 'expected_delivery_date' => now()->subDays(2)->toDateString()]);
        $this->delivery(['status' => 'delayed', 'expected_delivery_date' => now()->subDay()->toDateString()]);
        $this->delivery(['status' => 'pending', 'expected_delivery_date' => now()->addDays(3)->toDateString(), 'replenishment_request_id' => $reqB->id, 'expected_quantity' => 10]);
        $this->delivery(['status' => 'pending', 'expected_delivery_date' => now()->toDateString()]);
        $this->delivery(['status' => 'received', 'expected_delivery_date' => now()->subDays(10)->toDateString(), 'actual_received_quantity' => 10]);
        $this->delivery([
            'status'                   => 'partially_received',
            'expected_delivery_date'   => now()->subDays(4)->toDateString(),
            'expected_quantity'        => 30,
            'actual_received_quantity' => 20,
            'replenishment_request_id' => $reqA->id,
            'discrepancy_status'       => 'open',
        ]);
    }

    protected function queueCount($response, string $label): int
    {
        foreach ($response->viewData('actionQueue')['items'] as $item) {
            if ($item['label'] === $label) {
                return $item['count'];
            }
        }
        $this->fail("Queue item {$label} not found");
    }

    public function test_overdue_detection_rules_and_day_calculation(): void
    {
        $this->seedScenario();

        // pending(-5), in_transit(-2), delayed(-1) are overdue; future, today, received, partially_received are not
        $this->assertSame(3, SupplierDelivery::overdue()->count());

        $five = SupplierDelivery::whereDate('expected_delivery_date', now()->subDays(5)->toDateString())->first();
        $this->assertTrue($five->isOverdue());
        $this->assertSame(5, $five->daysOverdue());

        $today = SupplierDelivery::whereDate('expected_delivery_date', now()->toDateString())->first();
        $this->assertFalse($today->isOverdue());
        $this->assertSame(0, $today->daysOverdue());

        $future = SupplierDelivery::whereDate('expected_delivery_date', now()->addDays(3)->toDateString())->first();
        $this->assertFalse($future->isOverdue());

        $partial = SupplierDelivery::where('status', 'partially_received')->first();
        $this->assertFalse($partial->isOverdue());

        // Statuses are never auto-changed
        $this->assertSame('pending', $five->fresh()->status);
    }

    public function test_admin_dashboard_queue_counts(): void
    {
        $this->seedScenario();

        $response = $this->actingAs($this->admin)->get(route('dashboard'))->assertOk()->assertSee('Admin Action Queue');

        $this->assertSame(2, $this->queueCount($response, 'Pending Approvals'));
        $this->assertSame(1, $this->queueCount($response, 'Open Discrepancies'));
        $this->assertSame(3, $this->queueCount($response, 'Overdue Deliveries'));
        $this->assertSame(1, $this->queueCount($response, 'Partially Fulfilled'));
    }

    public function test_staff_dashboard_queue_counts_and_no_admin_actions(): void
    {
        $this->seedScenario();

        $response = $this->actingAs($this->staff)->get(route('staff.dashboard'))
            ->assertOk()
            ->assertSee('Staff Action Queue')
            ->assertDontSee('Pending Approvals')
            ->assertDontSee('Awaiting Coordination');

        $this->assertSame(5, $this->queueCount($response, 'Awaiting Verification'));
        $this->assertSame(3, $this->queueCount($response, 'Overdue Deliveries'));
        $this->assertSame(1, $this->queueCount($response, 'Partially Received'));
        $this->assertSame(1, $this->queueCount($response, 'Low / Out of Stock'));
    }

    public function test_procurement_dashboard_queue_counts_and_no_admin_actions(): void
    {
        $this->seedScenario();

        $response = $this->actingAs($this->procurement)->get(route('procurement.dashboard'))
            ->assertOk()
            ->assertSee('Procurement Action Queue')
            ->assertDontSee('Pending Approvals');

        $this->assertSame(0, $this->queueCount($response, 'Pending Proposal Review'));
        $this->assertSame(1, $this->queueCount($response, 'Awaiting Coordination'));
        $this->assertSame(4, $this->queueCount($response, 'Awaiting Supplier Updates'));
        $this->assertSame(3, $this->queueCount($response, 'Overdue Deliveries'));
        $this->assertSame(1, $this->queueCount($response, 'Open Discrepancies'));
        $this->assertSame(1, $this->queueCount($response, 'Partially Fulfilled'));

        // Creating a Staff-submitted pending_procurement request increments Procurement's Pending Proposal Review queue
        // without inflating Admin's Pending Approvals queue.
        $this->request(['status' => ReplenishmentRequest::STATUS_PENDING_PROCUREMENT]);

        $procAfter = $this->actingAs($this->procurement)->get(route('procurement.dashboard'))->assertOk();
        $this->assertSame(1, $this->queueCount($procAfter, 'Pending Proposal Review'));

        $adminAfter = $this->actingAs($this->admin)->get(route('dashboard'))->assertOk();
        $this->assertSame(2, $this->queueCount($adminAfter, 'Pending Approvals'));
    }

    public function test_cross_role_dashboard_access_is_still_blocked(): void
    {
        $this->actingAs($this->staff)->get(route('dashboard'))->assertRedirect(route('staff.dashboard'));
        $this->actingAs($this->procurement)->get(route('dashboard'))->assertRedirect(route('procurement.dashboard'));
        $this->actingAs($this->admin)->get(route('staff.dashboard'))->assertRedirect(route('admin.dashboard'));
    }

    public function test_empty_queues_show_zero_counts_and_empty_state(): void
    {
        foreach ([
            [$this->admin, route('dashboard')],
            [$this->staff, route('staff.dashboard')],
            [$this->procurement, route('procurement.dashboard')],
        ] as [$user, $url]) {
            $response = $this->actingAs($user)->get($url)->assertOk()->assertSee('Nothing pending');
            $this->assertSame(0, $this->queueCount($response, 'Overdue Deliveries'));
        }
    }

    public function test_overdue_filter_on_delivery_pages_for_all_roles(): void
    {
        $this->seedScenario();
        $this->delivery(['supplier_reference' => 'OD-REF', 'status' => 'delayed', 'expected_delivery_date' => now()->subDays(7)->toDateString()]);
        $this->delivery(['supplier_reference' => 'FUT-REF', 'status' => 'pending', 'expected_delivery_date' => now()->addDays(9)->toDateString()]);

        foreach ([
            [$this->admin, route('admin.deliveries.index', ['status' => 'overdue'])],
            [$this->procurement, route('procurement.deliveries.index', ['status' => 'overdue'])],
            [$this->staff, route('staff.deliveries.index', ['status' => 'overdue'])],
        ] as [$user, $url]) {
            $this->actingAs($user)->get($url)->assertOk()
                ->assertSee('OD-REF')
                ->assertSee('Overdue by 7 day(s)')
                ->assertDontSee('FUT-REF');
        }
    }

    public function test_admin_transaction_history_is_paginated_and_preserves_filters(): void
    {
        for ($i = 1; $i <= 18; $i++) {
            InventoryTransaction::create([
                'product_id'       => $this->product->id,
                'user_id'          => $this->admin->id,
                'supplier_id'      => $this->supplier->id,
                'transaction_type' => 'stock_in',
                'quantity'         => $i,
                'remarks'          => "Batch {$i}",
            ]);
        }
        InventoryTransaction::create([
            'product_id' => $this->product->id, 'user_id' => $this->admin->id,
            'transaction_type' => 'stock_out', 'quantity' => 1, 'remarks' => 'Out one',
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('inventory.index', ['tx_type' => 'stock_in']))
            ->assertOk()
            ->assertSee('of 18 transaction(s)')
            ->assertSee('history_page=2', false)
            ->assertSee('tx_type=stock_in', false);

        $paginator = $response->viewData('recentTransactions');
        $this->assertSame(15, $paginator->perPage());
        $this->assertSame(18, $paginator->total());
        $this->assertCount(15, $paginator->items());
        $this->assertTrue($paginator->first()->relationLoaded('product'));
        $this->assertTrue($paginator->first()->relationLoaded('user'));
        $this->assertTrue($paginator->first()->relationLoaded('supplier'));

        // Page 2 retains the filter and returns the remaining rows
        $page2 = $this->actingAs($this->admin)
            ->get(route('inventory.index', ['tx_type' => 'stock_in', 'history_page' => 2]))
            ->assertOk();
        $this->assertCount(3, $page2->viewData('recentTransactions')->items());

        // Search filter
        $this->actingAs($this->admin)
            ->get(route('inventory.index', ['tx_search' => 'Out one']))
            ->assertOk()
            ->assertSee('of 1 transaction(s)');

        // Staff history remains paginated and role-restricted
        $this->actingAs($this->staff)->get(route('inventory.index'))->assertRedirect(route('staff.dashboard'));
        $staffPage = $this->actingAs($this->staff)->get(route('staff.inventory.index'))->assertOk();
        $this->assertTrue($staffPage->viewData('transactions')->hasPages());
    }

    public function test_staff_partially_received_queue_link_returns_exclusively_partially_received_deliveries(): void
    {
        $partial = $this->delivery([
            'supplier_reference'       => 'REF-PARTIAL-ONLY',
            'status'                   => SupplierDelivery::STATUS_PARTIALLY_RECEIVED,
            'expected_quantity'        => 20,
            'actual_received_quantity' => 12,
        ]);
        $this->delivery([
            'supplier_reference'       => 'REF-FULL-RECV',
            'status'                   => SupplierDelivery::STATUS_RECEIVED,
            'expected_quantity'        => 10,
            'actual_received_quantity' => 10,
        ]);
        $this->delivery([
            'supplier_reference' => 'REF-PENDING-ONLY',
            'status'             => SupplierDelivery::STATUS_PENDING,
            'expected_quantity'  => 10,
        ]);

        $dash = $this->actingAs($this->staff)->get(route('staff.dashboard'))->assertOk();
        $queueItem = collect($dash->viewData('actionQueue')['items'])->firstWhere('label', 'Partially Received');

        $this->assertNotNull($queueItem);
        $this->assertSame(1, $queueItem['count']);
        $this->assertStringContainsString('status=partially_received', $queueItem['url']);

        $filtered = $this->actingAs($this->staff)->get($queueItem['url'])->assertOk()
            ->assertSee('REF-PARTIAL-ONLY')
            ->assertDontSee('REF-FULL-RECV')
            ->assertDontSee('REF-PENDING-ONLY');

        $ids = collect($filtered->viewData('deliveries')->items())->pluck('id')->all();
        $this->assertSame([$partial->id], $ids);
    }

    public function test_admin_partially_fulfilled_queue_link_returns_exclusively_partially_fulfilled_requests(): void
    {
        // 1. Genuinely partially fulfilled (20 of 50 received)
        $reqPartial = $this->request([
            'status'      => 'approved',
            'quantity'    => 50,
            'reviewed_by' => $this->admin->id,
            'reviewed_at' => now(),
        ]);
        $this->delivery([
            'replenishment_request_id' => $reqPartial->id,
            'status'                   => SupplierDelivery::STATUS_PARTIALLY_RECEIVED,
            'expected_quantity'        => 30,
            'actual_received_quantity' => 20,
        ]);

        // 2. Approved with NO fulfillment yet (0 received)
        $this->request([
            'status'      => 'approved',
            'quantity'    => 25,
            'reviewed_by' => $this->admin->id,
            'reviewed_at' => now(),
        ]);

        // 3. Approved and FULLY fulfilled (10 of 10 received)
        $reqFull = $this->request([
            'status'      => 'approved',
            'quantity'    => 10,
            'reviewed_by' => $this->admin->id,
            'reviewed_at' => now(),
        ]);
        $this->delivery([
            'replenishment_request_id' => $reqFull->id,
            'status'                   => SupplierDelivery::STATUS_RECEIVED,
            'expected_quantity'        => 10,
            'actual_received_quantity' => 10,
        ]);

        // 4. Pending & 5. Rejected requests
        $this->request(['status' => 'pending', 'quantity' => 15]);
        $this->request(['status' => 'rejected', 'quantity' => 15, 'reviewed_by' => $this->admin->id, 'reviewed_at' => now(), 'decision_notes' => 'No']);

        $dash = $this->actingAs($this->admin)->get(route('dashboard'))->assertOk();
        $queueItem = collect($dash->viewData('actionQueue')['items'])->firstWhere('label', 'Partially Fulfilled');

        $this->assertNotNull($queueItem);
        $this->assertSame(1, $queueItem['count']);
        $this->assertStringContainsString('fulfillment=partially_fulfilled', $queueItem['url']);

        $filtered = $this->actingAs($this->admin)->get($queueItem['url'])->assertOk();
        $ids = collect($filtered->viewData('requests')->items())->pluck('id')->all();
        $this->assertSame([$reqPartial->id], $ids);
    }
}
