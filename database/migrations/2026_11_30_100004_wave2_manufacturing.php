<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('boms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained(); // barang jadi
            $table->string('name');
            $table->string('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('bom_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bom_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained(); // komponen
            $table->decimal('qty', 15, 4);
            $table->timestamps();

            $table->unique(['bom_id', 'product_id']);
        });

        Schema::create('work_orders', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique(); // WO-YYYYMM-0001
            $table->foreignId('bom_id')->constrained();
            $table->foreignId('warehouse_id')->constrained();
            $table->string('status', 20)->default('draft'); // draft|completed|cancelled
            $table->decimal('qty', 15, 2);
            $table->date('order_date');
            $table->decimal('total_cost', 15, 2)->default(0);
            $table->string('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'order_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_orders');
        Schema::dropIfExists('bom_items');
        Schema::dropIfExists('boms');
    }
};
