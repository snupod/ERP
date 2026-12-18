<?php

namespace App\Filament\Pages\CRM;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\SalesReturn;
use App\Models\Lead;
use App\Models\SalesOrder;
use App\Models\SupportTicket;
use App\Filament\Concerns\RestrictsNavigation;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class Customer360 extends Page
{
    use RestrictsNavigation;

    protected static ?string $modulePermission = 'crm.view';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserCircle;

    protected static string|UnitEnum|null $navigationGroup = 'CRM';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Pelanggan 360°';

    protected static ?string $slug = 'customer-360';

    protected string $view = 'filament.pages.customer-360';

    protected static ?string $title = 'Pelanggan 360°';

    public ?int $customerId = null;

    protected function getViewData(): array
    {
        $data = null;

        if ($this->customerId) {
            $customer = Customer::find($this->customerId);

            $data = [
                'customer' => $customer,
                'sales_orders' => SalesOrder::where('customer_id', $customer->id)->latest()->limit(10)->get(),
                'invoices' => Invoice::where('customer_id', $customer->id)->latest()->limit(10)->get(),
                'payments' => Payment::where('party_type', 'customer')->where('party_id', $customer->id)->latest()->limit(10)->get(),
                'returns' => SalesReturn::where('customer_id', $customer->id)->latest()->limit(5)->get(),
                'tickets' => SupportTicket::where('customer_id', $customer->id)->latest()->limit(5)->get(),
                'leads' => Lead::where('customer_id', $customer->id)->latest()->limit(5)->get(),
                'total_purchases' => (float) SalesOrder::where('customer_id', $customer->id)
                    ->whereIn('status', ['confirmed', 'delivered', 'invoiced'])->sum('total'),
                'outstanding' => (float) Invoice::where('customer_id', $customer->id)
                    ->whereIn('status', ['unpaid', 'partial'])->selectRaw('COALESCE(SUM(total - paid_amount), 0)')->value('total') ?? 0,
            ];
        }

        return array_merge(parent::getViewData(), [
            'customers' => Customer::where('is_active', true)->orderBy('name')->get(),
            'data' => $data,
        ]);
    }
}
