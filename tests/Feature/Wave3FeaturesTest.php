<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\DatabaseNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Tests\TestCase;

class Wave3FeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            \Database\Seeders\RolesAndPermissionsSeeder::class,
            \Database\Seeders\SettingsSeeder::class,
            \Database\Seeders\ChartOfAccountsSeeder::class,
        ]);
    }

    public function test_inactive_user_cannot_access_panel(): void
    {
        $user = User::create([
            'name' => 'Karyawan Nonaktif',
            'email' => 'off@frp.local',
            'password' => 'password',
            'is_active' => false,
        ]);
        $user->assignRole('Admin');

        $this->assertFalse($user->canAccessPanel(\Filament\Panel::make()->id('admin')));

        $user->is_active = true;
        $this->assertTrue($user->canAccessPanel(\Filament\Panel::make()->id('admin')));
    }

    public function test_settings_persist(): void
    {
        Setting::set('company_name', 'PT Maju ERP');
        Setting::set('default_tax_rate', '12');

        $this->assertSame('PT Maju ERP', Setting::get('company_name'));
        $this->assertSame('12', Setting::get('default_tax_rate'));
    }

    public function test_reminder_command_notifies_due_documents(): void
    {
        NotificationFacade::fake();

        $customer = \App\Models\Customer::create(['code' => 'CUS-1', 'name' => 'Pelanggan']);
        $supplier = \App\Models\Supplier::create(['code' => 'SUP-1', 'name' => 'Pemasok']);

        // Invoice lewat tempo
        Invoice::create([
            'code' => 'INV-TEST-0001',
            'customer_id' => $customer->id,
            'status' => InvoiceStatus::Unpaid->value,
            'invoice_date' => now()->subDays(40),
            'due_date' => now()->subDays(10),
            'subtotal' => 100000,
            'total' => 100000,
        ]);

        // Tagihan jatuh tempo H-3
        \App\Models\SupplierBill::create([
            'code' => 'BILL-TEST-0001',
            'supplier_id' => $supplier->id,
            'status' => \App\Enums\BillStatus::Unpaid->value,
            'bill_date' => now()->subDays(27),
            'due_date' => now()->addDays(3),
            'total' => 500000,
        ]);

        $this->artisan('erp:reminders')->assertSuccessful();

        foreach (User::role('Keuangan')->get() as $financeUser) {
            NotificationFacade::assertSentTo(
                $financeUser,
                DatabaseNotification::class,
            );
        }
    }

    public function test_login_and_failed_login_are_logged(): void
    {
        $user = User::create(['name' => 'Tester', 'email' => 't2@frp.local', 'password' => 'password']);
        $user->assignRole('Admin');

        auth()->login($user);
        $this->assertDatabaseHas('document_activities', [
            'document_type' => 'Auth',
            'event' => 'login',
            'user_id' => $user->id,
        ]);

        auth()->logout();
        $this->assertDatabaseHas('document_activities', [
            'document_type' => 'Auth',
            'event' => 'logout',
            'user_id' => $user->id,
        ]);

        // Percobaan login gagal — Filament login berbasis Livewire,
        // jadi listener diuji dengan dispatch event Failed langsung.
        event(new \Illuminate\Auth\Events\Failed(
            request(),
            null,
            ['email' => 't2@frp.local'],
        ));
        $this->assertDatabaseHas('document_activities', [
            'document_type' => 'Auth',
            'event' => 'login_failed',
        ]);
    }
}
