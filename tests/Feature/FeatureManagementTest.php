<?php

namespace Tests\Feature;

use App\Models\ModuleFeature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeatureManagementTest extends TestCase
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

    protected function superAdmin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('Super Admin');

        return $user;
    }

    public function test_feature_catalog_seeded(): void
    {
        $this->assertSame(14, ModuleFeature::count());
        $this->assertTrue(ModuleFeature::where('key', 'pengadaan')->first()->is_enabled);
    }

    public function test_disabling_module_hides_it_for_super_admin_too(): void
    {
        $this->actingAs($this->superAdmin());

        $this->get('/admin/purchase-orders')->assertOk();

        // Nonaktifkan Pengadaan
        \App\Support\FeatureManager::setEnabled('pengadaan', false);

        $this->get('/admin/purchase-orders')->assertForbidden();

        // Aktifkan lagi → akses kembali
        \App\Support\FeatureManager::setEnabled('pengadaan', true);
        $this->get('/admin/purchase-orders')->assertOk();
    }

    public function test_disabling_module_blocks_it_even_for_roles_with_permission(): void
    {
        $user = User::factory()->create();
        $user->assignRole('Purchasing'); // punya pengadaan.view
        $this->actingAs($user);

        \App\Support\FeatureManager::setEnabled('pengadaan', false);

        // Permission tetap ada, tapi fitur mati → tetap 403
        $this->assertTrue($user->can('pengadaan.view'));
        $this->get('/admin/purchase-orders')->assertForbidden();
    }

    public function test_pengaturan_module_cannot_be_disabled(): void
    {
        $page = new \App\Filament\Pages\SettingsPage();
        $page->toggleFeature('pengaturan');

        $this->assertTrue(ModuleFeature::where('key', 'pengaturan')->first()->is_enabled);
    }

    public function test_feature_cache_is_cleared_on_toggle(): void
    {
        $this->actingAs($this->superAdmin());

        $this->assertTrue(\App\Support\FeatureManager::isEnabled('crm'));

        \App\Support\FeatureManager::setEnabled('crm', false);
        $this->assertFalse(\App\Support\FeatureManager::isEnabled('crm'));

        \App\Support\FeatureManager::setEnabled('crm', true);
        $this->assertTrue(\App\Support\FeatureManager::isEnabled('crm'));
    }
}
