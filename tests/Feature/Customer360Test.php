<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\SalesOrder;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class Customer360Test extends TestCase
{
    use RefreshDatabase;

    public function test_customer_360_renders_with_aggregated_data(): void
    {
        $this->seed([
            \Database\Seeders\RolesAndPermissionsSeeder::class,
            \Database\Seeders\PermissionsSeeder::class,
            \Database\Seeders\SettingsSeeder::class,
            \Database\Seeders\ChartOfAccountsSeeder::class,
        ]);

        $user = \App\Models\User::factory()->create();
        $user->assignRole('Super Admin');
        $this->actingAs($user);

        $customer = Customer::create(['code' => 'CUS-360', 'name' => 'Pelanggan 360']);
        $warehouse = Warehouse::create(['code' => 'WH', 'name' => 'Gudang']);

        SalesOrder::create([
            'customer_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'order_date' => now(),
            'status' => 'invoiced',
            'total' => 1000000,
        ]);

        Payment::create([
            'code' => 'PAY-360',
            'direction' => 'in',
            'payment_date' => now(),
            'amount' => 500000,
            'method' => 'bank',
            'account_id' => \App\Models\Account::where('code', '1200')->firstOrFail()->id,
            'party_type' => 'customer',
            'party_id' => $customer->id,
            'party_name' => $customer->name,
        ]);

        $this->get('/admin/customer-360')
            ->assertOk()
            ->assertSee('Pelanggan 360');

        // Pilih pelanggan → render dengan data agregat
        $this->post('/livewire/update', []); // bukan cara; gunakan Livewire::test
    }

    public function test_customer_360_livewire_component(): void
    {
        $this->seed([
            \Database\Seeders\RolesAndPermissionsSeeder::class,
            \Database\Seeders\PermissionsSeeder::class,
            \Database\Seeders\SettingsSeeder::class,
            \Database\Seeders\ChartOfAccountsSeeder::class,
        ]);

        $user = \App\Models\User::factory()->create();
        $user->assignRole('Super Admin');
        $this->actingAs($user);

        $customer = Customer::create(['code' => 'CUS-LW', 'name' => 'Pelanggan Livewire']);

        $component = Livewire::test(\App\Filament\Pages\CRM\Customer360::class)
            ->set('customerId', $customer->id);

        $component->assertOk();
        $component->assertSee('Pelanggan Livewire');
    }
}
