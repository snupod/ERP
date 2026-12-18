<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ===== Procurement: PR + RFQ =====
        Schema::create('purchase_requests', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique(); // PRR-YYYYMM-0001
            $table->string('status', 20)->default('draft'); // draft|submitted|approved|converted|cancelled
            $table->date('request_date');
            $table->date('needed_date')->nullable();
            $table->string('reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('purchase_request_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained();
            $table->decimal('qty', 15, 2);
            $table->string('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('rfqs', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique(); // RFQ-YYYYMM-0001
            $table->foreignId('purchase_request_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('supplier_id')->constrained();
            $table->string('status', 20)->default('sent'); // sent|quoted|won|lost|cancelled
            $table->date('quotation_date')->nullable();
            $table->string('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['purchase_request_id', 'status']);
        });

        Schema::create('rfq_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rfq_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained();
            $table->decimal('qty', 15, 2);
            $table->decimal('quoted_price', 15, 2)->default(0); // harga penawaran pemasok
            $table->timestamps();
        });

        // ===== WMS =====
        Schema::create('warehouse_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $table->string('code', 30); // WH01-A-01
            $table->string('zone', 30)->nullable();
            $table->string('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['warehouse_id', 'code']);
        });

        Schema::create('location_stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_location_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->decimal('qty', 15, 2)->default(0);
            $table->timestamps();

            $table->unique(['warehouse_location_id', 'product_id']);
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->foreignId('warehouse_location_id')->nullable()->after('warehouse_id')->constrained()->nullOnDelete();
        });

        Schema::create('pickings', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique(); // PCK-YYYYMM-0001
            $table->foreignId('sales_order_id')->constrained();
            $table->foreignId('warehouse_id')->constrained();
            $table->string('status', 20)->default('draft'); // draft|picked|packed|shipped|cancelled
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('picking_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('picking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained();
            $table->foreignId('warehouse_location_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('qty', 15, 2);
            $table->decimal('picked_qty', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('delivery_notes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique(); // DN-YYYYMM-0001
            $table->foreignId('sales_order_id')->constrained();
            $table->foreignId('picking_id')->nullable()->constrained()->nullOnDelete();
            $table->string('courier')->nullable();
            $table->string('tracking_number')->nullable();
            $table->date('shipped_at');
            $table->string('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // ===== SCM =====
        Schema::table('suppliers', function (Blueprint $table) {
            $table->unsignedInteger('lead_time_days')->default(0)->after('city');
        });

        Schema::table('settings', function (Blueprint $table) {
            // placeholder agar seeder settings tambahan konsisten (key/value tetap)
        });
    }

    public function down(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            $table->dropColumn('lead_time_days');
        });
        Schema::dropIfExists('delivery_notes');
        Schema::dropIfExists('picking_items');
        Schema::dropIfExists('pickings');
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropForeign(['warehouse_location_id']);
            $table->dropColumn('warehouse_location_id');
        });
        Schema::dropIfExists('location_stocks');
        Schema::dropIfExists('warehouse_locations');
        Schema::dropIfExists('rfq_items');
        Schema::dropIfExists('rfqs');
        Schema::dropIfExists('purchase_request_items');
        Schema::dropIfExists('purchase_requests');
    }
};
