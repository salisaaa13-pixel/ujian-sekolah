<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attempts', function (Blueprint $table) {
            $table->char('id', 26)->charset('ascii')->collation('ascii_bin')->primary();
            $table->char('tenant_id', 26)->charset('ascii')->collation('ascii_bin');
            $table->char('exam_id', 26)->charset('ascii')->collation('ascii_bin');
            $table->char('participant_id', 26)->charset('ascii')->collation('ascii_bin');

            $table->string('status', 16)->default('in_progress');
            $table->dateTime('started_at', 6);
            $table->dateTime('expires_at', 6);
            $table->dateTime('submitted_at', 6)->nullable();
            $table->dateTime('effective_end_at', 6)->nullable();
            $table->string('end_reason', 16)->nullable();
            $table->string('grading_status', 16)->default('pending');

            $table->decimal('max_points', 9, 2);
            $table->decimal('objective_points', 9, 2)->nullable();
            $table->decimal('essay_points', 9, 2)->nullable();
            $table->decimal('total_points', 9, 2)->nullable();
            $table->decimal('normalized_score', 5, 2)->nullable();

            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->unique(['tenant_id', 'exam_id', 'id'], 'uq_attempts_ctx');
            $table->unique(['tenant_id', 'participant_id'], 'uq_attempts_participant');
            $table->index(['status', 'expires_at', 'id'], 'ix_attempts_scheduler');
            $table->index(['tenant_id', 'exam_id', 'grading_status', 'status'], 'ix_attempts_monitoring');

            $table->foreign(['tenant_id', 'exam_id', 'participant_id'], 'fk_attempts_participant')
                ->references(['tenant_id', 'exam_id', 'id'])
                ->on('exam_participants')
                ->restrictOnDelete()
                ->restrictOnUpdate();
        });

        DB::statement("ALTER TABLE attempts ADD CONSTRAINT chk_attempts_status CHECK (status IN ('in_progress', 'submitted'))");
        DB::statement("ALTER TABLE attempts ADD CONSTRAINT chk_attempts_grading_status CHECK (grading_status IN ('pending', 'complete'))");
        DB::statement("ALTER TABLE attempts ADD CONSTRAINT chk_attempts_end_reason CHECK (end_reason IS NULL OR end_reason IN ('submitted', 'timeout'))");
        DB::statement("ALTER TABLE attempts ADD CONSTRAINT chk_attempts_window CHECK (started_at < expires_at)");
        DB::statement("ALTER TABLE attempts ADD CONSTRAINT chk_attempts_max_points CHECK (max_points > 0)");
        DB::statement("ALTER TABLE attempts ADD CONSTRAINT chk_attempts_points_range CHECK (
            (objective_points IS NULL OR (objective_points >= 0 AND objective_points <= max_points))
            AND (essay_points IS NULL OR (essay_points >= 0 AND essay_points <= max_points))
            AND (total_points IS NULL OR (total_points >= 0 AND total_points <= max_points))
            AND (normalized_score IS NULL OR (normalized_score >= 0 AND normalized_score <= 100))
        )");
        DB::statement("ALTER TABLE attempts ADD CONSTRAINT chk_attempts_state_fields CHECK (
            (status = 'in_progress' AND submitted_at IS NULL AND effective_end_at IS NULL AND end_reason IS NULL AND objective_points IS NULL AND essay_points IS NULL AND total_points IS NULL AND normalized_score IS NULL AND grading_status = 'pending')
            OR
            (status = 'submitted' AND submitted_at IS NOT NULL AND effective_end_at IS NOT NULL AND end_reason IS NOT NULL AND objective_points IS NOT NULL)
        )");
        DB::statement("ALTER TABLE attempts ADD CONSTRAINT chk_attempts_complete_fields CHECK (
            (grading_status = 'pending' AND total_points IS NULL AND normalized_score IS NULL)
            OR
            (grading_status = 'complete' AND status = 'submitted' AND objective_points IS NOT NULL AND essay_points IS NOT NULL AND total_points IS NOT NULL AND normalized_score IS NOT NULL)
        )");
    }

    public function down(): void
    {
        Schema::dropIfExists('attempts');
    }
};
