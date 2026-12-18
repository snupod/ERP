<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PermissionManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            \Database\Seeders\RolesAndPermissionsSeeder::class,
            \Database\Seeders\PermissionsSeeder::class,
            \Database\Seeders\SettingsSeeder::class,
        ]);
    }

    protected function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    // ===== Seeder & Gate =====

    public function test_seeder_assigns_module_permissions_to_roles(): void
    {
        $sales = Role::findByName('Sales');

        $this->assertTrue($sales->hasPermissionTo('penjualan.view'));
        $this->assertTrue($sales->hasPermissionTo('crm.view'));
        $this->assertFalse($sales->hasPermissionTo('pengadaan.view'));

        $admin = Role::findByName('Admin');
        $this->assertSame(14, $admin->permissions->count()); // semua modul
    }

    public function test_super_admin_passes_gate_without_explicit_permissions(): void
    {
        $super = $this->userWithRole('Super Admin');

        $this->assertTrue($super->can('pengadaan.view'));
        $this->assertTrue($super->can('pengaturan.view'));
    }

    // ===== Navigasi per role =====

    public function test_sales_role_sees_sales_module_but_not_purchasing(): void
    {
        $this->actingAs($this->userWithRole('Sales'));

        $this->get('/admin/sales-orders')->assertOk();
        $this->get('/admin/invoices')->assertOk();
        $this->get('/admin/purchase-orders')->assertForbidden();
        $this->get('/admin/supplier-bills')->assertForbidden();
        $this->get('/admin/roles')->assertForbidden();
    }

    public function test_purchasing_role_sees_purchasing_not_sales(): void
    {
        $this->actingAs($this->userWithRole('Purchasing'));

        $this->get('/admin/purchase-orders')->assertOk();
        $this->get('/admin/rfqs')->assertOk();
        $this->get('/admin/sales-orders')->assertForbidden();
    }

    public function test_admin_role_sees_everything(): void
    {
        $this->actingAs($this->userWithRole('Admin'));

        foreach (['/admin/sales-orders', '/admin/purchase-orders', '/admin/employees', '/admin/projects'] as $route) {
            $this->get($route)->assertOk();
        }
    }

    // ===== Role management via UI =====

    public function test_role_crud_via_livewire(): void
    {
        $this->actingAs($this->userWithRole('Super Admin'));

        // Buat role baru dengan permission tertentu (form memakai ID permission)
        Livewire::test(\App\Filament\Resources\Roles\Pages\CreateRole::class)
            ->fillForm([
                'name' => 'Supervisor',
                'permissions' => [
                    Permission::findByName('penjualan.view')->id,
                    Permission::findByName('crm.view')->id,
                ],
            ])
            ->call('create')
            ->assertHasNoErrors();

        $role = Role::findByName('Supervisor');
        $this->assertNotNull($role);
        $this->assertTrue($role->fresh()->hasPermissionTo('penjualan.view'));
        $this->assertTrue($role->fresh()->hasPermissionTo('crm.view'));
        $this->assertFalse($role->fresh()->hasPermissionTo('pengadaan.view'));

        // Ubah nama role via UI
        Livewire::test(\App\Filament\Resources\Roles\Pages\EditRole::class, ['record' => $role->id])
            ->fillForm([
                'name' => 'Supervisor Senior',
            ])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Supervisor Senior', $role->fresh()->name);

        // User dengan role baru mendapat akses sesuai permission
        $this->actingAs($this->userWithRole('Supervisor Senior'));
        $this->get('/admin/sales-orders')->assertOk();
        $this->get('/admin/purchase-orders')->assertForbidden();
    }

    // ===== Perubahan permission berpengaruh langsung =====

    public function test_revoking_permission_blocks_module_access(): void
    {
        $user = $this->userWithRole('Sales');
        $this->actingAs($user);
        $this->get('/admin/sales-orders')->assertOk();

        // Cabut permission penjualan dari role Sales
        $sales = Role::findByName('Sales');
        $sales->revokePermissionTo('penjualan.view');
        $user->refresh();

        $this->get('/admin/sales-orders')->assertForbidden();
    }
}
