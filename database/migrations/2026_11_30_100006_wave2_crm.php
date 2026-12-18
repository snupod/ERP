<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('company')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('source', 50)->nullable(); // referensi, website, event, dll
            $table->string('status', 20)->default('new'); // new|contacted|quoted|won|lost
            $table->decimal('estimated_value', 15, 2)->default(0);
            $table->string('notes')->nullable();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete(); // hasil konversi
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('status');
        });

        Schema::create('lead_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20)->default('note'); // call|meeting|whatsapp|note|quote
            $table->string('summary');
            $table->date('activity_date');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('activity_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_activities');
        Schema::dropIfExists('leads');
    }
};
