<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->char('id', 26)
                ->charset('ascii')
                ->collation('ascii_bin')
                ->primary();

            $table->string('slug', 50)->unique();
            $table->string('name', 150);
            $table->string('timezone', 64)->default('Asia/Jakarta');

            $table->boolean('is_active')->default(true);

            $table->unsignedBigInteger('storage_quota_bytes')->default(10737418240);
            $table->unsignedBigInteger('storage_used_bytes')->default(0);
            $table->unsignedBigInteger('storage_reserved_bytes')->default(0);

            $table->char('created_by_platform_admin_id', 26)
                ->charset('ascii')
                ->collation('ascii_bin');

            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->foreign('created_by_platform_admin_id')
                ->references('id')
                ->on('platform_admins')
                ->restrictOnDelete()
                ->restrictOnUpdate();
        });

        DB::statement(
            'ALTER TABLE tenants ADD CONSTRAINT chk_tenants_storage_quota
            CHECK (storage_used_bytes + storage_reserved_bytes <= storage_quota_bytes)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
