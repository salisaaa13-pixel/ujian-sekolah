
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_admins', function (Blueprint $table) {
            $table->id();

            $table->string('username', 50)->unique();
            $table->string('name', 150);
            $table->string('password');

            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('auth_version')->default(1);

            $table->text('totp_secret_encrypted')->nullable();
            $table->timestamp('totp_confirmed_at')->nullable();
            $table->json('recovery_code_hashes')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_admins');
    }
};
