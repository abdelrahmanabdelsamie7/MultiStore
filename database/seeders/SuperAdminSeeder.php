<?php

namespace Database\Seeders;

use Modules\User\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Check if super admin already exists
        $existingAdmin = User::where('email', 'abdelrahman@saas.com')->first();

        if ($existingAdmin) {
            $this->command->info('Super admin already exists!');
            return;
        }

        // Create super admin
        $superAdmin = User::create([
            'name' => 'Abdelrahman Abdelsamie - Super Admin',
            'email' => 'abdelrahman@saas.com',
            'password' => Hash::make('P#ssw0rd'),
            'email_verified_at' => now(),
            'is_super_admin' => true,
        ]);

        $this->command->info('Super admin created successfully!');
        $this->command->warn('Email: abdelrahman@saas.com');
        $this->command->warn('Password: P#ssw0rd');
    }
}
