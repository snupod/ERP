<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ===== Rekrutmen =====
        Schema::create('job_vacancies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('position_id')->constrained();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('status', 20)->default('open'); // open|closed
            $table->timestamps();
        });

        Schema::create('job_applicants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_vacancy_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('cv_path')->nullable();
            $table->string('status', 20)->default('applied'); // applied|interview|offered|hired|rejected
            $table->date('applied_at');
            $table->foreignId('employee_id')->nullable()->constrained()->nullOnDelete(); // hasil hire
            $table->timestamps();

            $table->index('status');
        });

        Schema::create('applicant_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_applicant_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20)->default('note'); // screening|interview|offer|note
            $table->string('summary');
            $table->date('activity_date');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // ===== Kinerja =====
        Schema::create('performance_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->string('period', 7); // YYYY-MM
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('quality_score');      // 1-10
            $table->unsignedTinyInteger('discipline_score');   // 1-10
            $table->unsignedTinyInteger('teamwork_score');     // 1-10
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['employee_id', 'period']);
        });

        // ===== Shift & tugas lapangan =====
        Schema::create('work_shifts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->time('start_time');
            $table->time('end_time');
            $table->timestamps();
        });

        Schema::create('employee_shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->foreignId('work_shift_id')->constrained();
            $table->timestamps();

            $table->unique(['employee_id', 'date']);
        });

        Schema::create('work_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->date('due_date')->nullable();
            $table->string('status', 20)->default('pending'); // pending|in_progress|done
            $table->timestamps();

            $table->index(['employee_id', 'status']);
        });

        // ===== Tiket purnajual =====
        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique(); // TKT-YYYYMM-0001
            $table->foreignId('customer_id')->constrained();
            $table->string('subject');
            $table->string('priority', 20)->default('normal'); // low|normal|high|urgent
            $table->string('status', 20)->default('open'); // open|in_progress|resolved
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'priority']);
        });

        Schema::create('ticket_replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('support_ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('author_name');
            $table->text('message');
            $table->timestamps();
        });

        // ===== Saluran penjualan + kampanye =====
        Schema::create('sales_channels', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type', 20)->default('own'); // own|marketplace|reseller
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('sales_orders', function (Blueprint $table) {
            $table->foreignId('channel_id')->nullable()->after('customer_id')->constrained('sales_channels')->nullOnDelete();
        });

        Schema::create('marketing_campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique(); // CMP-0001
            $table->string('name');
            $table->string('channel', 50)->nullable(); // instagram, google ads, dll
            $table->decimal('budget', 15, 2)->default(0);
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('status', 20)->default('draft'); // draft|running|done|cancelled
            $table->string('notes')->nullable();
            $table->timestamps();
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->foreignId('campaign_id')->nullable()->after('source')->constrained('marketing_campaigns')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropForeign(['campaign_id']);
            $table->dropColumn('campaign_id');
        });
        Schema::table('sales_orders', function (Blueprint $table) {
            $table->dropForeign(['channel_id']);
            $table->dropColumn('channel_id');
        });
        Schema::dropIfExists('marketing_campaigns');
        Schema::dropIfExists('sales_channels');
        Schema::dropIfExists('ticket_replies');
        Schema::dropIfExists('support_tickets');
        Schema::dropIfExists('work_assignments');
        Schema::dropIfExists('employee_shifts');
        Schema::dropIfExists('work_shifts');
        Schema::dropIfExists('performance_reviews');
        Schema::dropIfExists('applicant_activities');
        Schema::dropIfExists('job_applicants');
        Schema::dropIfExists('job_vacancies');
    }
};
