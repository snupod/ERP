<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function admin(): User
    {
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);

        $user = User::factory()->create();
        $user->assignRole('Super Admin');

        return $user;
    }

    public function test_login_page_renders(): void
    {
        $this->get('/admin/login')->assertOk();
    }

    public function test_dashboard_requires_auth(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_all_resource_index_pages_render(): void
    {
        $this->actingAs($this->admin());

        $routes = [
            '/admin',
            '/admin/units',
            '/admin/product-categories',
            '/admin/products',
            '/admin/products/create',
            '/admin/customers',
            '/admin/customers/create',
            '/admin/suppliers',
            '/admin/suppliers/create',
            '/admin/warehouses',
            '/admin/accounts',
            '/admin/departments',
            '/admin/positions',
            '/admin/employees',
            '/admin/stock-balances',
            '/admin/stock-movements',
            '/admin/stock-opnames',
            '/admin/stock-opnames/create',
            '/admin/purchase-orders',
            '/admin/purchase-orders/create',
            '/admin/supplier-bills',
            '/admin/sales-orders',
            '/admin/sales-orders/create',
            '/admin/invoices',
            '/admin/payments',
            '/admin/journal-entries',
            '/admin/general-ledger',
            '/admin/trial-balance',
            '/admin/profit-loss',
            '/admin/balance-sheet',
            '/admin/attendance-records',
            '/admin/leave-requests',
            '/admin/leave-requests/create',
            '/admin/leave-types',
            '/admin/my-attendance',
            '/admin/purchase-returns',
            '/admin/purchase-returns/create',
            '/admin/sales-returns',
            '/admin/sales-returns/create',
            '/admin/boms',
            '/admin/work-orders',
            '/admin/fixed-assets',
            '/admin/leads',
            '/admin/petty-cash-transactions',
            '/admin/payrolls',
            '/admin/users',
            '/admin/roles',
            '/admin/roles/create',
            '/admin/settings',
            '/admin/activity-log',
            '/admin/purchase-requests',
            '/admin/purchase-requests/create',
            '/admin/rfqs',
            '/admin/warehouse-locations',
            '/admin/pickings',
            '/admin/delivery-notes',
            '/admin/location-stock-map',
            '/admin/reorder-suggestions',
            '/admin/work-orders',
            '/admin/machines',
            '/admin/projects',
            '/admin/qc-checks',
            '/admin/job-vacancies',
            '/admin/job-applicants',
            '/admin/work-shifts',
            '/admin/work-assignments',
            '/admin/support-tickets',
            '/admin/support-tickets/create',
            '/admin/sales-channels',
            '/admin/marketing-campaigns',
            '/admin/customer-360',
        ];

        foreach ($routes as $route) {
            $this->get($route)->assertOk();
        }
    }
}
