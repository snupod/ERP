<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique(); // PAY-YYYYMM-0001
            $table->string('direction', 10); // in | out
            $table->date('payment_date');
            $table->decimal('amount', 15, 2);
            $table->string('method', 20)->default('bank'); // cash | bank
            $table->foreignId('account_id')->constrained(); // akun kas/bank
            $table->string('party_type', 20); // customer | supplier
            $table->unsignedBigInteger('party_id');
            $table->string('party_name'); // denormalisasi nama pihak
            $table->string('reference_type')->nullable(); // invoice | bill
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['direction', 'payment_date']);
            $table->index(['reference_type', 'reference_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
