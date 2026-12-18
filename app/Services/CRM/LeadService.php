<?php

namespace App\Services\CRM;

use App\Enums\LeadStatus;
use App\Models\Customer;
use App\Models\Lead;
use Illuminate\Support\Facades\DB;

class LeadService
{
    /**
     * Konversi lead menjadi pelanggan (status → won).
     */
    public function convertToCustomer(Lead $lead): Customer
    {
        if ($lead->customer_id) {
            return $lead->customer;
        }

        return DB::transaction(function () use ($lead) {
            $customer = Customer::create([
                'code' => 'CUS-' . strtoupper(substr(uniqid(), -8)),
                'name' => $lead->company ?: $lead->name,
                'email' => $lead->email,
                'phone' => $lead->phone,
                'is_active' => true,
                'notes' => 'Dari lead: ' . $lead->name,
            ]);

            $lead->update([
                'status' => LeadStatus::Won,
                'customer_id' => $customer->id,
            ]);

            $lead->activities()->create([
                'type' => 'note',
                'summary' => 'Lead dikonversi menjadi pelanggan ' . $customer->code,
                'activity_date' => now(),
                'created_by' => auth()->id(),
            ]);

            return $customer;
        });
    }
}
