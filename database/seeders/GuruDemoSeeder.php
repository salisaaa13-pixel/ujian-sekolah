<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Guru;
use Illuminate\Support\Facades\Hash;

class GuruDemoSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::updateOrCreate(
            ['email' => 'guru@gmail.com'],
            [
                'name' => 'Guru Percobaan',
                'password' => Hash::make('Guru12345'),
                'role' => 'guru',
                'kode_ujian' => null,
            ]
        );

        Guru::updateOrCreate(
            ['user_id' => $user->id],
            [
                'nip' => 'GURU001',
                'nama' => 'Guru Percobaan',
                'nomor_telepon' => null,
                'alamat' => null,
            ]
        );
    }
}
