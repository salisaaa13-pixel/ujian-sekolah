<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exams', function (Blueprint $table) {
            $table->char('id', 26)->charset('ascii')->collation('ascii_bin')->primary();
            $table->char('tenant_id', 26)->charset('ascii')->collation('ascii_bin');
            $table->char('owner_user_id', 26)->charset('ascii')->collation('ascii_bin');

            $table->string('title', 200);
            $table->string('subject_label', 100)->default('');
            $table->text('instructions');
            $table->string('instructions_format', 16)->default('plain');

            $table->string('status', 16)->default('draft');
            $table->dateTime('opens_at', 6)->nullable();
            $table->dateTime('closes_at', 6)->nullable();
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->string('timezone', 64)->default('Asia/Jakarta');

            $table->json('draft_audience')->nullable();
            $table->unsignedInteger('lock_version')->default(0);
            $table->decimal('total_max_points', 9, 2)->default(0);

            $table->dateTime('published_at', 6)->nullable();
            $table->char('published_by_user_id', 26)->charset('ascii')->collation('ascii_bin')->nullable();

            $table->dateTime('cancelled_at', 6)->nullable();
            $table->char('cancelled_by_user_id', 26)->charset('ascii')->collation('ascii_bin')->nullable();
            $table->string('cancellation_reason', 1000)->nullable();

            $table->dateTime('archived_at', 6)->nullable();

            $table->dateTime('results_released_at', 6)->nullable();
            $table->char('results_released_by_user_id', 26)->charset('ascii')->collation('ascii_bin')->nullable();
            $table->unsignedInteger('results_version')->default(0);

            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->unique(['tenant_id', 'id']);
            $table->index(['tenant_id', 'owner_user_id', 'archived_at', 'opens_at'], 'ix_exams_owner_archive_opens');
            $table->index(['tenant_id', 'status', 'opens_at', 'closes_at'], 'ix_exams_status_window');

            $table->foreign('tenant_id')->references('id')->on('tenants')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign(['tenant_id', 'owner_user_id'])->references(['tenant_id', 'id'])->on('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign(['tenant_id', 'published_by_user_id'])->references(['tenant_id', 'id'])->on('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign(['tenant_id', 'cancelled_by_user_id'])->references(['tenant_id', 'id'])->on('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign(['tenant_id', 'results_released_by_user_id'])->references(['tenant_id', 'id'])->on('users')->restrictOnDelete()->restrictOnUpdate();
        });

        DB::statement("ALTER TABLE exams ADD CONSTRAINT chk_exams_status CHECK (status IN ('draft', 'published', 'cancelled'))");
        DB::statement("ALTER TABLE exams ADD CONSTRAINT chk_exams_instructions_format CHECK (instructions_format IN ('plain', 'plain_math'))");
        DB::statement("ALTER TABLE exams ADD CONSTRAINT chk_exams_window CHECK (opens_at IS NULL OR closes_at IS NULL OR opens_at < closes_at)");
        DB::statement("ALTER TABLE exams ADD CONSTRAINT chk_exams_duration CHECK (duration_minutes IS NULL OR (duration_minutes >= 5 AND duration_minutes <= 240))");
        DB::statement("ALTER TABLE exams ADD CONSTRAINT chk_exams_total_points CHECK (total_max_points >= 0 AND total_max_points <= 20000)");
        DB::statement("ALTER TABLE exams ADD CONSTRAINT chk_exams_published_fields CHECK (status = 'draft' OR (published_at IS NOT NULL AND published_by_user_id IS NOT NULL AND opens_at IS NOT NULL AND closes_at IS NOT NULL AND duration_minutes IS NOT NULL))");
        DB::statement("ALTER TABLE exams ADD CONSTRAINT chk_exams_cancelled_fields CHECK (status <> 'cancelled' OR (cancelled_at IS NOT NULL AND cancelled_by_user_id IS NOT NULL AND cancellation_reason IS NOT NULL AND cancellation_reason <> ''))");
        DB::statement("ALTER TABLE exams ADD CONSTRAINT chk_exams_results_release CHECK ((results_released_at IS NULL AND results_released_by_user_id IS NULL) OR (results_released_at IS NOT NULL AND results_released_by_user_id IS NOT NULL AND results_version >= 1))");
    }

    public function down(): void
    {
        Schema::dropIfExists('exams');
    }
};
