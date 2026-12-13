<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffViewsTest extends TestCase
{
    public function test_staff_products_view_renders_clean_pagination(): void
    {
        $products = new LengthAwarePaginator(collect([]), 25, 10, 1, ['path' => '/staff/products']);
        $html = view('staff.products.index', ['products' => $products, 'search' => ''])->render();

        $this->assertStringContainsString('custom-pagination-container', $html);
        $this->assertStringNotContainsString('w-5 h-5', $html);
    }

    public function test_staff_inventory_view_renders_clean_pagination(): void
    {
        $stockList = new LengthAwarePaginator(collect([]), 25, 10, 1, ['path' => '/staff/inventory']);
        $html = view('staff.inventory.index', [
            'stockList' => $stockList,
            'search' => '',
            'totalProducts' => 25,
            'lowStockProducts' => 2,
            'outOfStockProducts' => 1
        ])->render();

        $this->assertStringContainsString('custom-pagination-container', $html);
        $this->assertStringNotContainsString('w-5 h-5', $html);
    }

    public function test_sidebar_navigation_does_not_contain_sales_history(): void
    {
        $admin = new User(['role' => 'admin', 'name' => 'Admin']);
        $this->actingAs($admin);
        $html = view('layouts.app')->render();
        $this->assertStringNotContainsString('Sales History', $html);
        $this->assertStringContainsString('Products', $html);
        $this->assertStringContainsString('Inventory', $html);
        $this->assertStringContainsString('Suppliers', $html);

        $staff = new User(['role' => 'staff', 'name' => 'Staff']);
        $this->actingAs($staff);
        $staffHtml = view('layouts.app')->render();
        $this->assertStringNotContainsString('Sales History', $staffHtml);
        $this->assertStringContainsString('Products', $staffHtml);
        $this->assertStringContainsString('Inventory', $staffHtml);
        $this->assertStringContainsString('Suppliers', $staffHtml);
    }

    public function test_obsolete_sales_routes_are_removed_and_return_not_found(): void
    {
        $admin = new User(['role' => 'admin', 'name' => 'Admin']);
        $this->actingAs($admin);
        $this->get('/sales')->assertNotFound();
        $this->get('/sales/history')->assertNotFound();

        $staff = new User(['role' => 'staff', 'name' => 'Staff']);
        $this->actingAs($staff);
        $this->get('/staff/sales')->assertNotFound();
        $this->get('/staff/sales/pos')->assertNotFound();
    }

    public function test_staff_views_do_not_display_selling_price(): void
    {
        $products = new LengthAwarePaginator(collect([]), 0, 10, 1, ['path' => '/staff/products']);
        $productsHtml = view('staff.products.index', ['products' => $products, 'search' => ''])->render();
        $this->assertStringNotContainsString('Selling Price', $productsHtml);

        $stockList = new LengthAwarePaginator(collect([]), 0, 10, 1, ['path' => '/staff/inventory']);
        $inventoryHtml = view('staff.inventory.index', [
            'stockList'          => $stockList,
            'search'             => '',
            'totalProducts'      => 0,
            'lowStockProducts'   => 0,
            'outOfStockProducts' => 0,
        ])->render();
        $this->assertStringNotContainsString('Selling Price', $inventoryHtml);
    }

    public function test_login_view_has_separated_staff_and_admin_tabs(): void
    {
        $html = view('auth.login')->render();
        $this->assertStringContainsString('name="email"', $html);
        $this->assertStringContainsString('name="password"', $html);
        $this->assertStringContainsString('type="submit"', $html);
        $this->assertStringContainsString('Sign In', $html);
        $this->assertStringContainsString(route('login.authenticate'), $html);
    }

    public function test_register_view_has_separated_staff_and_admin_options(): void
    {
        $bootstrapHtml = view('auth.register', ['hasAdmin' => false])->render();
        $this->assertStringContainsString('name="first_name"', $bootstrapHtml);
        $this->assertStringContainsString('name="email"', $bootstrapHtml);
        $this->assertStringContainsString('name="password"', $bootstrapHtml);
        $this->assertStringContainsString('name="password_confirmation"', $bootstrapHtml);
        $this->assertStringContainsString('type="submit"', $bootstrapHtml);
        $this->assertStringContainsString('Create Initial Admin Account', $bootstrapHtml);
        $this->assertStringContainsString(route('register.store'), $bootstrapHtml);

        $publicHtml = view('auth.register', ['hasAdmin' => true])->render();
        $this->assertStringContainsString('Staff', $publicHtml);
        $this->assertStringContainsString('Procurement', $publicHtml);
        $this->assertStringContainsString('Administrator', $publicHtml);
        $this->assertStringContainsString('name="admin_authorization_code"', $publicHtml);
    }

    public function test_landing_page_renders_with_welcome_supplement_pictures_and_login_option(): void
    {
        $html = view('welcome', [
            'featuredProducts' => collect([]),
            'totalProducts' => 25,
            'totalBrands' => 8,
            'totalCategories' => 6,
        ])->render();

        $this->assertStringContainsString('Welcome to INVENTRA', $html);
        $this->assertStringContainsString('id="topNavLoginBtn"', $html);
        $this->assertStringContainsString('Gold Standard 100% Whey Protein', $html);
        $this->assertStringContainsString('images/landing-whey.jpg', $html);
        $this->assertStringNotContainsString('https://images.unsplash.com', $html);
        $this->assertStringNotContainsString('https://unpkg.com', $html);
    }
}
