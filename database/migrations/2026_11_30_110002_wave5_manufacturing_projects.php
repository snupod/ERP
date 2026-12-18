<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Jadwal produksi
        Schema::table('work_orders', function (Blueprint $table) {
            $table->date('planned_start')->nullable()->after('order_date');
            $table->date('planned_end')->nullable()->after('planned_start');
        });

        // QC polymorphic (work order / penerimaan PO)
        Schema::create('qc_checks', function (Blueprint $table) {
            $table->id();
            $table->string('qcable_type');
            $table->unsignedBigInteger('qcable_id');
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('qty_checked', 15, 2)->default(0);
            $table->decimal('qty_passed', 15, 2)->default(0);
            $table->decimal('qty_failed', 15, 2)->default(0);
            $table->string('status', 20)->default('passed'); // passed|failed
            $table->string('notes')->nullable();
            $table->foreignId('inspector_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['qcable_type', 'qcable_id']);
        });

        // Mesin + maintenance
        Schema::create('machines', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->string('location')->nullable();
            $table->string('status', 20)->default('active'); // active|maintenance|broken
            $table->date('last_maintained_at')->nullable();
            $table->timestamps();
        });

        Schema::create('maintenance_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('machine_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20)->default('preventive'); // preventive|repair
            $table->date('log_date');
            $table->decimal('cost', 15, 2)->default(0);
            $table->date('next_due_date')->nullable();
            $table->string('description');
            $table->foreignId('journal_entry_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('log_date');
        });

        // Proyek
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique(); // PRJ-0001
            $table->string('name');
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('budget', 15, 2)->default(0);
            $table->string('status', 20)->default('planning'); // planning|active|done|cancelled
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('project_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->foreignId('assignee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->unsignedTinyInteger('progress')->default(0); // 0-100
            $table->date('due_date')->nullable();
            $table->string('status', 20)->default('todo'); // todo|in_progress|done
            $table->timestamps();
        });

        Schema::create('project_milestones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->decimal('value', 15, 2);
            $table->unsignedTinyInteger('percentage')->default(0);
            $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('invoiced_at')->nullable();
            $table->timestamps();
        });

        Schema::create('project_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('expense_account_id')->constrained('accounts');
            $table->decimal('amount', 15, 2);
            $table->date('expense_date');
            $table->string('description');
            $table->foreignId('paid_from_account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->foreignId('journal_entry_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_expenses');
        Schema::dropIfExists('project_milestones');
        Schema::dropIfExists('project_tasks');
        Schema::dropIfExists('projects');
        Schema::dropIfExists('maintenance_logs');
        Schema::dropIfExists('machines');
        Schema::dropIfExists('qc_checks');
        Schema::table('work_orders', function (Blueprint $table) {
            $table->dropColumn(['planned_start', 'planned_end']);
        });
    }
};
