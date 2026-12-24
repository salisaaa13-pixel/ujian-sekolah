
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('province_code', 10)->nullable()->after('timezone');
            $table->string('province_name', 100)->nullable()->after('province_code');
            $table->string('regency_code', 10)->nullable()->after('province_name');
            $table->string('regency_name', 150)->nullable()->after('regency_code');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn([
                'province_code',
                'province_name',
                'regency_code',
                'regency_name',
            ]);
        });
    }
};
