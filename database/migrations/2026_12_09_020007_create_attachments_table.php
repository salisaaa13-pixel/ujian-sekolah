<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attachments', function (Blueprint $table) {
            $table->char('id', 26)->charset('ascii')->collation('ascii_bin')->primary();
            $table->char('tenant_id', 26)->charset('ascii')->collation('ascii_bin');
            $table->char('exam_id', 26)->charset('ascii')->collation('ascii_bin');
            $table->char('question_id', 26)->charset('ascii')->collation('ascii_bin');

            $table->string('target_type', 16);
            $table->char('option_id', 26)->charset('ascii')->collation('ascii_bin')->nullable();
            $table->char('answer_id', 26)->charset('ascii')->collation('ascii_bin')->nullable();

            $table->char('uploaded_by_user_id', 26)->charset('ascii')->collation('ascii_bin');
            $table->char('upload_request_id', 36)->charset('ascii')->collation('ascii_bin');

            $table->string('original_name', 255);
            $table->string('label', 300);
            $table->string('category', 16);
            $table->string('extension', 16);

            $table->unsignedBigInteger('declared_size_bytes');
            $table->unsignedBigInteger('source_size_bytes')->nullable();
            $table->unsignedBigInteger('stored_size_bytes')->nullable();

            $table->string('detected_mime', 128)->nullable();
            $table->char('sha256', 64)->charset('ascii')->collation('ascii_bin')->nullable();
            $table->unsignedInteger('pixel_width')->nullable();
            $table->unsignedInteger('pixel_height')->nullable();

            $table->string('temporary_directory', 512)->nullable();
            $table->string('storage_path', 512)->nullable();

            $table->string('state', 16)->default('reserved');
            $table->boolean('is_attached')->default(false);
            $table->unsignedTinyInteger('position')->nullable();

            $table->dateTime('reservation_expires_at', 6);
            $table->dateTime('staged_expires_at', 6)->nullable();
            $table->dateTime('ready_at', 6)->nullable();
            $table->dateTime('attached_at', 6)->nullable();
            $table->dateTime('detached_at', 6)->nullable();
            $table->dateTime('deleted_at', 6)->nullable();

            $table->string('scan_result', 16)->nullable();
            $table->dateTime('scanned_at', 6)->nullable();
            $table->string('scanner_engine_version', 64)->nullable();
            $table->string('scanner_signature_version', 64)->nullable();
            $table->string('failure_code', 64)->nullable();

            $table->unsignedBigInteger('quota_reserved_bytes')->default(0);
            $table->unsignedBigInteger('quota_used_bytes')->default(0);

            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->unique(['tenant_id', 'id'], 'uq_att_tenant_id');
            $table->unique(['tenant_id', 'uploaded_by_user_id', 'upload_request_id'], 'uq_att_upload_req');

            $table->index(['tenant_id', 'exam_id', 'question_id', 'target_type', 'is_attached', 'position'], 'ix_att_material_active');
            $table->index(['tenant_id', 'answer_id', 'state', 'is_attached'], 'ix_att_answer_files');
            $table->index(['state', 'reservation_expires_at', 'id'], 'ix_att_cleanup_reserved');
            $table->index(['state', 'is_attached', 'staged_expires_at', 'id'], 'ix_att_cleanup_staged');
            $table->index(['tenant_id', 'uploaded_by_user_id', 'state'], 'ix_att_uploader_state');

            $table->foreign(['tenant_id', 'exam_id', 'question_id'], 'fk_att_question')
                ->references(['tenant_id', 'exam_id', 'id'])
                ->on('exam_questions')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreign(['tenant_id', 'exam_id', 'question_id', 'option_id'], 'fk_att_option')
                ->references(['tenant_id', 'exam_id', 'question_id', 'id'])
                ->on('question_options')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreign(['tenant_id', 'exam_id', 'question_id', 'answer_id'], 'fk_att_answer')
                ->references(['tenant_id', 'exam_id', 'question_id', 'id'])
                ->on('answers')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreign(['tenant_id', 'uploaded_by_user_id'], 'fk_att_uploader')
                ->references(['tenant_id', 'id'])
                ->on('users')
                ->restrictOnDelete()
                ->restrictOnUpdate();
        });

        DB::statement("ALTER TABLE attachments ADD CONSTRAINT chk_att_target CHECK (
            (target_type = 'question' AND option_id IS NULL AND answer_id IS NULL)
            OR (target_type = 'option' AND option_id IS NOT NULL AND answer_id IS NULL)
            OR (target_type = 'answer' AND answer_id IS NOT NULL AND option_id IS NULL)
        )");
        DB::statement("ALTER TABLE attachments ADD CONSTRAINT chk_att_enums CHECK (
            category IN ('image', 'audio', 'video', 'document', 'archive')
            AND state IN ('reserved', 'ready', 'rejected', 'deleting', 'deleted')
            AND (scan_result IS NULL OR scan_result IN ('clean', 'blocked', 'error'))
        )");
        DB::statement("ALTER TABLE attachments ADD CONSTRAINT chk_att_declared_size CHECK (declared_size_bytes > 0 AND declared_size_bytes <= 104857600)");
        DB::statement("ALTER TABLE attachments ADD CONSTRAINT chk_att_reserved_state CHECK (state <> 'reserved' OR (quota_reserved_bytes > 0 AND is_attached = FALSE))");
        DB::statement("ALTER TABLE attachments ADD CONSTRAINT chk_att_attached_flag CHECK (is_attached = FALSE OR (state = 'ready' AND position IS NOT NULL AND position > 0 AND attached_at IS NOT NULL AND staged_expires_at IS NULL))");
        DB::statement("ALTER TABLE attachments ADD CONSTRAINT chk_att_ready_state CHECK (state <> 'ready' OR (storage_path IS NOT NULL AND sha256 IS NOT NULL AND ready_at IS NOT NULL AND scan_result = 'clean' AND quota_reserved_bytes = 0 AND stored_size_bytes IS NOT NULL AND stored_size_bytes > 0 AND quota_used_bytes = stored_size_bytes))");
        DB::statement("ALTER TABLE attachments ADD CONSTRAINT chk_att_deleted_state CHECK (state <> 'deleted' OR (is_attached = FALSE AND quota_reserved_bytes = 0 AND quota_used_bytes = 0))");
    }

    public function down(): void
    {
        Schema::dropIfExists('attachments');
    }
};
