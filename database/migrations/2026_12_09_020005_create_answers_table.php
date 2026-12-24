<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('answers', function (Blueprint $table) {
            $table->char('id', 26)->charset('ascii')->collation('ascii_bin')->primary();
            $table->char('tenant_id', 26)->charset('ascii')->collation('ascii_bin');
            $table->char('exam_id', 26)->charset('ascii')->collation('ascii_bin');
            $table->char('attempt_id', 26)->charset('ascii')->collation('ascii_bin');
            $table->char('question_id', 26)->charset('ascii')->collation('ascii_bin');

            $table->text('answer_text')->nullable();
            $table->string('answer_format', 16)->default('plain');
            $table->boolean('is_flagged')->default(false);
            $table->unsignedInteger('version')->default(0);
            $table->char('last_mutation_id', 36)->charset('ascii')->collation('ascii_bin')->nullable();

            $table->decimal('max_points', 9, 2);
            $table->decimal('awarded_points', 9, 2)->nullable();
            $table->string('grade_source', 16)->nullable();

            $table->text('grading_comment')->nullable();
            $table->string('grading_comment_format', 16)->default('plain');
            $table->unsignedInteger('grading_version')->default(0);
            $table->char('graded_by_user_id', 26)->charset('ascii')->collation('ascii_bin')->nullable();
            $table->dateTime('graded_at', 6)->nullable();

            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->unique(['tenant_id', 'attempt_id', 'question_id'], 'uq_answers_attempt_question');
            $table->unique(['tenant_id', 'exam_id', 'question_id', 'id'], 'uq_answers_ctx');
            $table->index(['tenant_id', 'exam_id', 'awarded_points', 'question_id'], 'ix_answers_grading_queue');

            $table->foreign(['tenant_id', 'exam_id', 'attempt_id'], 'fk_answers_attempt')
                ->references(['tenant_id', 'exam_id', 'id'])
                ->on('attempts')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreign(['tenant_id', 'exam_id', 'question_id'], 'fk_answers_question')
                ->references(['tenant_id', 'exam_id', 'id'])
                ->on('exam_questions')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreign(['tenant_id', 'graded_by_user_id'], 'fk_answers_grader')
                ->references(['tenant_id', 'id'])
                ->on('users')
                ->restrictOnDelete()
                ->restrictOnUpdate();
        });

        DB::statement("ALTER TABLE answers ADD CONSTRAINT chk_answers_formats CHECK (answer_format IN ('plain', 'plain_math') AND grading_comment_format IN ('plain', 'plain_math'))");
        DB::statement("ALTER TABLE answers ADD CONSTRAINT chk_answers_comment_format CHECK (grading_comment IS NOT NULL OR grading_comment_format = 'plain')");
        DB::statement("ALTER TABLE answers ADD CONSTRAINT chk_answers_max_points CHECK (max_points >= 1 AND max_points <= 100)");
        DB::statement("ALTER TABLE answers ADD CONSTRAINT chk_answers_awarded CHECK (awarded_points IS NULL OR (awarded_points >= 0 AND awarded_points <= max_points))");
        DB::statement("ALTER TABLE answers ADD CONSTRAINT chk_answers_grade_source CHECK (grade_source IS NULL OR grade_source IN ('auto', 'manual'))");
        DB::statement("ALTER TABLE answers ADD CONSTRAINT chk_answers_grade_fields CHECK (
            (awarded_points IS NULL AND grade_source IS NULL AND graded_at IS NULL AND graded_by_user_id IS NULL)
            OR
            (awarded_points IS NOT NULL AND grade_source = 'auto' AND graded_at IS NULL AND graded_by_user_id IS NULL)
            OR
            (awarded_points IS NOT NULL AND grade_source = 'manual' AND graded_at IS NOT NULL AND graded_by_user_id IS NOT NULL)
        )");
    }

    public function down(): void
    {
        Schema::dropIfExists('answers');
    }
};
