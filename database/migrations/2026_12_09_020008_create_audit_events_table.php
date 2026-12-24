<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_events', function (Blueprint $table) {
            $table->char('id', 26)->charset('ascii')->collation('ascii_bin')->primary();
            $table->char('tenant_id', 26)->charset('ascii')->collation('ascii_bin')->nullable();
            $table->string('actor_kind', 16);
            $table->char('actor_user_id', 26)->charset('ascii')->collation('ascii_bin')->nullable();
            $table->char('actor_platform_admin_id', 26)->charset('ascii')->collation('ascii_bin')->nullable();

            $table->string('action', 80);
            $table->string('entity_type', 40);
            $table->char('entity_id', 26)->charset('ascii')->collation('ascii_bin')->nullable();
            $table->char('exam_id', 26)->charset('ascii')->collation('ascii_bin')->nullable();

            $table->string('reason', 1000)->nullable();
            $table->json('before_data')->nullable();
            $table->json('after_data')->nullable();
            $table->string('request_id', 64)->nullable();
            $table->dateTime('created_at', 6);

            $table->index(['tenant_id', 'exam_id', 'created_at', 'id'], 'ix_audit_tenant_exam');
            $table->index(['tenant_id', 'created_at', 'id'], 'ix_audit_tenant_time');
            $table->index(['actor_platform_admin_id', 'created_at', 'id'], 'ix_audit_platform_time');

            $table->foreign('tenant_id')->references('id')->on('tenants')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign(['tenant_id', 'actor_user_id'], 'fk_audit_user')
                ->references(['tenant_id', 'id'])
                ->on('users')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreign('actor_platform_admin_id')->references('id')->on('platform_admins')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign(['tenant_id', 'exam_id'], 'fk_audit_exam')
                ->references(['tenant_id', 'id'])
                ->on('exams')
                ->restrictOnDelete()
                ->restrictOnUpdate();
        });

        DB::statement("ALTER TABLE audit_events ADD CONSTRAINT chk_audit_actor CHECK (
            (actor_kind = 'user' AND tenant_id IS NOT NULL AND actor_user_id IS NOT NULL AND actor_platform_admin_id IS NULL)
            OR (actor_kind = 'platform' AND actor_platform_admin_id IS NOT NULL AND actor_user_id IS NULL)
            OR (actor_kind = 'system' AND actor_user_id IS NULL AND actor_platform_admin_id IS NULL)
        )");
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_events');
    }
};
