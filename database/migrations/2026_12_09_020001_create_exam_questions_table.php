<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_questions', function (Blueprint $table) {
            $table->char('id', 26)->charset('ascii')->collation('ascii_bin')->primary();
            $table->char('tenant_id', 26)->charset('ascii')->collation('ascii_bin');
            $table->char('exam_id', 26)->charset('ascii')->collation('ascii_bin');

            $table->string('type', 24);
            $table->unsignedSmallInteger('position')->nullable();
            $table->mediumText('body_text');
            $table->string('body_format', 16)->default('plain');
            $table->dateTime('deleted_at', 6)->nullable();
            $table->unsignedSmallInteger('points');

            $table->text('rubric_text')->nullable();
            $table->string('rubric_format', 16)->default('plain');

            $table->string('response_mode', 8)->nullable();
            $table->json('answer_allowed_extensions')->nullable();
            $table->unsignedTinyInteger('answer_max_files')->nullable();
            $table->unsignedBigInteger('answer_max_file_bytes')->nullable();
            $table->unsignedBigInteger('answer_max_total_bytes')->nullable();

            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->unique(['tenant_id', 'exam_id', 'id'], 'uq_exam_questions_ctx');
            $table->unique(['tenant_id', 'exam_id', 'position'], 'uq_exam_questions_pos');

            $table->foreign(['tenant_id', 'exam_id'])->references(['tenant_id', 'id'])->on('exams')->restrictOnDelete()->restrictOnUpdate();
        });

        DB::statement("ALTER TABLE exam_questions ADD CONSTRAINT chk_eq_type CHECK (type IN ('single_choice', 'multiple_choice', 'true_false', 'essay'))");
        DB::statement("ALTER TABLE exam_questions ADD CONSTRAINT chk_eq_formats CHECK (body_format IN ('plain', 'plain_math') AND rubric_format IN ('plain', 'plain_math'))");
        DB::statement("ALTER TABLE exam_questions ADD CONSTRAINT chk_eq_points CHECK (points >= 1 AND points <= 100)");
        DB::statement("ALTER TABLE exam_questions ADD CONSTRAINT chk_eq_position_deleted CHECK ((deleted_at IS NULL AND position IS NOT NULL AND position >= 1 AND position <= 200) OR (deleted_at IS NOT NULL AND position IS NULL))");
        DB::statement("ALTER TABLE exam_questions ADD CONSTRAINT chk_eq_rubric_format CHECK (rubric_text IS NOT NULL OR rubric_format = 'plain')");
        DB::statement("ALTER TABLE exam_questions ADD CONSTRAINT chk_eq_essay_mode CHECK (
            (type <> 'essay' AND rubric_text IS NULL AND response_mode IS NULL AND answer_allowed_extensions IS NULL AND answer_max_files IS NULL AND answer_max_file_bytes IS NULL AND answer_max_total_bytes IS NULL)
            OR
            (type = 'essay' AND response_mode IN ('text', 'files', 'mixed') AND (
                (response_mode = 'text' AND answer_allowed_extensions IS NULL AND answer_max_files IS NULL AND answer_max_file_bytes IS NULL AND answer_max_total_bytes IS NULL)
                OR
                (response_mode IN ('files', 'mixed') AND answer_allowed_extensions IS NOT NULL AND answer_max_files BETWEEN 1 AND 5 AND answer_max_file_bytes > 0 AND answer_max_file_bytes <= 104857600 AND answer_max_total_bytes > 0 AND answer_max_total_bytes <= 104857600 AND answer_max_file_bytes <= answer_max_total_bytes)
            ))
        )");
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_questions');
    }
};
