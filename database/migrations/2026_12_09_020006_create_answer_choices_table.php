<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('answer_choices', function (Blueprint $table) {
            $table->char('tenant_id', 26)->charset('ascii')->collation('ascii_bin');
            $table->char('exam_id', 26)->charset('ascii')->collation('ascii_bin');
            $table->char('question_id', 26)->charset('ascii')->collation('ascii_bin');
            $table->char('answer_id', 26)->charset('ascii')->collation('ascii_bin');
            $table->char('option_id', 26)->charset('ascii')->collation('ascii_bin');

            $table->primary(['tenant_id', 'answer_id', 'option_id']);
            $table->index(['tenant_id', 'exam_id', 'question_id', 'option_id'], 'ix_ac_option_lookup');

            $table->foreign(['tenant_id', 'exam_id', 'question_id', 'answer_id'], 'fk_ac_answer')
                ->references(['tenant_id', 'exam_id', 'question_id', 'id'])
                ->on('answers')
                ->restrictOnDelete()
                ->restrictOnUpdate();

            $table->foreign(['tenant_id', 'exam_id', 'question_id', 'option_id'], 'fk_ac_option')
                ->references(['tenant_id', 'exam_id', 'question_id', 'id'])
                ->on('question_options')
                ->restrictOnDelete()
                ->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('answer_choices');
    }
};
