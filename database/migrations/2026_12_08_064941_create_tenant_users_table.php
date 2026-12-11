<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->char('id', 26)
                ->charset('ascii')
                ->collation('ascii_bin')
                ->primary();

            $table->char('tenant_id', 26)
                ->charset('ascii')
                ->collation('ascii_bin');

            $table->string('username', 50);
            $table->string('name', 150);
            $table->string('student_code', 50)->nullable();

            $table->string('role', 16);
            $table->string('password', 255);

            $table->boolean('is_active')->default(true);
            $table->boolean('must_change_password')->default(true);

            $table->dateTime('temporary_password_expires_at', 6)->nullable();
            $table->dateTime('password_changed_at', 6)->nullable();

            $table->unsignedInteger('auth_version')->default(1);

            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);

            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'username']);
            $table->unique(['tenant_id', 'student_code']);

            $table->index(['tenant_id', 'role', 'is_active', 'name']);

            $table->foreign('tenant_id')
                ->references('id')
                ->on('tenants')
                ->restrictOnDelete()
                ->restrictOnUpdate();
        });

        DB::statement("
            ALTER TABLE users
            ADD CONSTRAINT chk_users_role
            CHECK (role IN ('admin', 'teacher', 'student'))
        ");

        DB::statement("
            ALTER TABLE users
            ADD CONSTRAINT chk_users_student_code
            CHECK (
                (role = 'student' AND student_code IS NOT NULL AND student_code <> '')
                OR
                (role IN ('admin', 'teacher') AND student_code IS NULL)
            )
        ");

        DB::statement("
            ALTER TABLE users
            ADD CONSTRAINT chk_users_temp_password
            CHECK (
                must_change_password = FALSE
                OR temporary_password_expires_at IS NOT NULL
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
