<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_admins', function (Blueprint $table) {
            $table->char('id', 26)
                ->charset('ascii')
                ->collation('ascii_bin')
                ->primary();

            $table->string('username', 50)->unique();
            $table->string('name', 150);
            $table->string('password', 255);

            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('auth_version')->default(1);

            $table->text('totp_secret_encrypted')->nullable();
            $table->dateTime('totp_confirmed_at', 6)->nullable();
            $table->json('recovery_code_hashes')->nullable();

            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_admins');
    }
};
