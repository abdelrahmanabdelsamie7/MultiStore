<?php

namespace App\Console\Commands;

use Modules\User\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateSuperAdminCommand extends Command
{

    protected $signature = 'make:super-admin
        {--email= : Super admin email address}
        {--name= : Super admin name}
        {--password= : Super admin password}';

    protected $description = 'Create a super admin user';

    public function handle()
    {
        // Get input with prompts if not provided
        $name = $this->option('name') ?? $this->ask('Enter super admin name');
        $email = $this->option('email') ?? $this->ask('Enter super admin email');
        $password = $this->option('password') ?? $this->secret('Enter super admin password');

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ], [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }
            return Command::FAILURE;
        }

        // Check if super admin already exists
        $existingAdmin = User::where('is_super_admin', true)->first();

        if ($existingAdmin) {
            $this->warn('A super admin already exists!');

            if (!$this->confirm('Do you want to create another super admin?')) {
                return Command::SUCCESS;
            }
        }

        // Create super admin
        try {
            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make($password),
                'email_verified_at' => now(),
                'is_super_admin' => true,
            ]);

            $this->info('✓ Super admin created successfully!');
            $this->table(
                ['Field', 'Value'],
                [
                    ['Name', $user->name],
                    ['Email', $user->email],
                    ['Created At', $user->created_at],
                ]
            );

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error('Failed to create super admin: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
