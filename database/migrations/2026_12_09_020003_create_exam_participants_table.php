<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_participants', function (Blueprint $table) {
            $table->char('id', 26)->charset('ascii')->collation('ascii_bin')->primary();
            $table->char('tenant_id', 26)->charset('ascii')->collation('ascii_bin');
            $table->char('exam_id', 26)->charset('ascii')->collation('ascii_bin');
            $table->char('student_id', 26)->charset('ascii')->collation('ascii_bin');

            $table->string('student_name_snapshot', 150);
            $table->string('student_code_snapshot', 50);
            $table->json('group_labels_snapshot');
            $table->dateTime('assigned_at', 6);

            $table->unique(['tenant_id', 'exam_id', 'id'], 'uq_ep_ctx');
            $table->unique(['tenant_id', 'exam_id', 'student_id'], 'uq_ep_exam_student');
            $table->index(['tenant_id', 'student_id', 'exam_id'], 'ix_ep_student_exam');

            $table->foreign(['tenant_id', 'exam_id'])->references(['tenant_id', 'id'])->on('exams')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign(['tenant_id', 'student_id'])->references(['tenant_id', 'id'])->on('users')->restrictOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_participants');
    }
};
