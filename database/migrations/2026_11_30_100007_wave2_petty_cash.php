<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('petty_cash_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique(); // PET-YYYYMM-0001
            $table->string('type', 10); // in (top-up) | out (pengeluaran)
            $table->date('transaction_date');
            $table->decimal('amount', 15, 2);
            $table->foreignId('expense_account_id')->nullable()->constrained('accounts')->nullOnDelete(); // untuk out
            $table->string('description');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('journal_entry_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['type', 'transaction_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('petty_cash_transactions');
    }
};
