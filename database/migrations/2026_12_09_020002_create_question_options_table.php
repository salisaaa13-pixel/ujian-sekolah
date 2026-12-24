<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('question_options', function (Blueprint $table) {
            $table->char('id', 26)->charset('ascii')->collation('ascii_bin')->primary();
            $table->char('tenant_id', 26)->charset('ascii')->collation('ascii_bin');
            $table->char('exam_id', 26)->charset('ascii')->collation('ascii_bin');
            $table->char('question_id', 26)->charset('ascii')->collation('ascii_bin');

            $table->unsignedTinyInteger('position')->nullable();
            $table->text('option_text');
            $table->string('option_format', 16)->default('plain');
            $table->dateTime('deleted_at', 6)->nullable();
            $table->boolean('is_correct')->default(false);

            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->unique(['tenant_id', 'exam_id', 'question_id', 'id'], 'uq_question_options_ctx');
            $table->unique(['tenant_id', 'question_id', 'position'], 'uq_question_options_pos');

            $table->foreign(['tenant_id', 'exam_id', 'question_id'], 'fk_qo_question')
                ->references(['tenant_id', 'exam_id', 'id'])
                ->on('exam_questions')
                ->restrictOnDelete()
                ->restrictOnUpdate();
        });

        DB::statement("ALTER TABLE question_options ADD CONSTRAINT chk_qo_format CHECK (option_format IN ('plain', 'plain_math'))");
        DB::statement("ALTER TABLE question_options ADD CONSTRAINT chk_qo_pos_deleted CHECK ((deleted_at IS NULL AND position IS NOT NULL AND position BETWEEN 1 AND 6) OR (deleted_at IS NOT NULL AND position IS NULL))");
    }

    public function down(): void
    {
        Schema::dropIfExists('question_options');
    }
};
