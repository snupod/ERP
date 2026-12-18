<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Approval berjenjang + status aktif user
        Schema::table('users', function (Blueprint $table) {
            $table->decimal('approval_limit', 15, 2)->nullable()->after('password');
            $table->boolean('is_active')->default(true)->after('approval_limit');
        });

        // Multi-UOM per produk
        Schema::create('product_uoms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained();
            $table->decimal('factor', 15, 4)->default(1); // 1 UOM ini = N unit dasar
            $table->timestamps();

            $table->unique(['product_id', 'unit_id']);
        });

        // UOM per baris dokumen (nullable = pakai unit dasar produk)
        Schema::table('purchase_order_items', function (Blueprint $table) {
            $table->foreignId('uom_id')->nullable()->after('product_id')->constrained('units')->nullOnDelete();
            $table->decimal('factor', 15, 4)->default(1)->after('uom_id');
        });

        Schema::table('sales_order_items', function (Blueprint $table) {
            $table->foreignId('uom_id')->nullable()->after('product_id')->constrained('units')->nullOnDelete();
            $table->decimal('factor', 15, 4)->default(1)->after('uom_id');
        });
    }

    public function down(): void
    {
        Schema::table('sales_order_items', function (Blueprint $table) {
            $table->dropForeign(['uom_id']);
            $table->dropColumn(['uom_id', 'factor']);
        });
        Schema::table('purchase_order_items', function (Blueprint $table) {
            $table->dropForeign(['uom_id']);
            $table->dropColumn(['uom_id', 'factor']);
        });
        Schema::dropIfExists('product_uoms');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['approval_limit', 'is_active']);
        });
    }
};
