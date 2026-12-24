<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\PlatformAdmin;
use Illuminate\Support\Facades\Hash;

class PlatformAdminSeeder extends Seeder
{
    public function run(): void
    {
        PlatformAdmin::updateOrCreate(
            ['username' => 'superadmin'],
            [
                'name'      => 'Super Administrator',
                'password'  => Hash::make('SuperAdmin123'),
                'is_active' => true,
            ]
        );

        $this->command->info('Platform admin dibuat:');
        $this->command->info('  Username : superadmin');
        $this->command->info('  Password : SuperAdmin123');
        $this->command->warn('  ⚠ Segera ganti password setelah login pertama!');
    }
}
