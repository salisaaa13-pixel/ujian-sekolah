
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Membuat tabel sekolah
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('code')->unique();
            $table->string('timezone')->default('Asia/Jakarta');
            $table->string('status')->default('active');
            $table->timestamps();
        });

        // Menambahkan sekolah pertama
        $tenantId = DB::table('tenants')->insertGetId([
            'name' => 'SMK Negeri Tembarak',
            'slug' => 'smk-negeri-tembarak',
            'code' => 'SKAK50',
            'timezone' => 'Asia/Jakarta',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Menambahkan tenant_id ke tabel utama
        foreach (['users', 'gurus', 'siswas', 'mapels', 'ujians'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->foreignId('tenant_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('tenants')
                    ->restrictOnDelete();
            });
        }

        // Memasukkan seluruh akun lama ke sekolah pertama
        DB::table('users')->update([
            'tenant_id' => $tenantId,
        ]);

        // Menghubungkan data guru dengan sekolah dari akun pengguna
        foreach (DB::table('gurus')->get() as $guru) {
            $tenant = DB::table('users')
                ->where('id', $guru->user_id)
                ->value('tenant_id');

            if ($tenant) {
                DB::table('gurus')
                    ->where('id', $guru->id)
                    ->update(['tenant_id' => $tenant]);
            }
        }

        // Menghubungkan data siswa dengan sekolah dari akun pengguna
        foreach (DB::table('siswas')->get() as $siswa) {
            $tenant = DB::table('users')
                ->where('id', $siswa->user_id)
                ->value('tenant_id');

            if ($tenant) {
                DB::table('siswas')
                    ->where('id', $siswa->id)
                    ->update(['tenant_id' => $tenant]);
            }
        }

        // Menghubungkan mata pelajaran dengan sekolah guru pengampu
        foreach (DB::table('mapels')->get() as $mapel) {
            $tenant = DB::table('gurus')
                ->where('id', $mapel->guru_id)
                ->value('tenant_id');

            if ($tenant) {
                DB::table('mapels')
                    ->where('id', $mapel->id)
                    ->update(['tenant_id' => $tenant]);
            }
        }

        // Menghubungkan ujian dengan sekolah
        foreach (DB::table('ujians')->get() as $ujian) {
            $tenant = DB::table('gurus')
                ->where('id', $ujian->guru_id)
                ->value('tenant_id');

            if (!$tenant) {
                $tenant = DB::table('mapels')
                    ->where('id', $ujian->mapel_id)
                    ->value('tenant_id');
            }

            if ($tenant) {
                DB::table('ujians')
                    ->where('id', $ujian->id)
                    ->update(['tenant_id' => $tenant]);
            }
        }
    }

    public function down(): void
    {
        foreach (['ujians', 'mapels', 'siswas', 'gurus', 'users'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropConstrainedForeignId('tenant_id');
            });
        }

        Schema::dropIfExists('tenants');
    }
};
