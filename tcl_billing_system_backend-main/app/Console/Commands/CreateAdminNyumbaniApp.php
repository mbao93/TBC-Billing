<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\Auth\Role;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateAdminNyumbaniApp extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'create:admin-nyumbani-app';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a default admin user for Nyumbani App';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Creating default admin user...');

        // Get or prompt for admin details
        $name = "Admin Nyumbani App";
        $email = "admin@billing.co.tz";
        $password = "adminbilling123";
        $staffId = "ADMIN001";

        // Check if the user already exists by email or staff_id
        $existingUser = User::where('email', $email)->orWhere('staff_id', $staffId)->first();
        if ($existingUser) {
            $this->error('User with this email or staff ID already exists.');
            return 1;
        }

        // Validate inputs
        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'staff_id' => $staffId,
        ], [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6',
            'staff_id' => 'required|string|unique:users,staff_id',
        ]);

        if ($validator->fails()) {
            $this->error('Validation failed:');
            foreach ($validator->errors()->all() as $error) {
                $this->error('  - ' . $error);
            }
            return 1;
        }

        try {
            // Check if Admin role exists, create if not
            $adminRole = Role::firstOrCreate(
                ['name' => 'Admin'],
                ['description' => 'System Administrator with full access']
            );

            // Create the admin user
            $user = User::create([
                'full_name' => $name,
                'email' => $email,
                'password' => Hash::make($password),
                'staff_id' => $staffId,
                'position' => 'Admin',
                'department' => 'Administration',
                'employment_status' => 'active',
            ]);

            // Attach Admin role to the user
            $user->roles()->attach($adminRole);

            $this->info('✓ Admin user created successfully!');
            $this->table(
                ['Field', 'Value'],
                [
                    ['ID', $user->id],
                    ['Name', $user->full_name],
                    ['Email', $user->email],
                    ['Staff ID', $user->staff_id],
                    ['Role', 'Admin'],
                ]
            );

            return 0;
        } catch (\Exception $e) {
            $this->error('Failed to create admin user: ' . $e->getMessage());
            return 1;
        }
    }
}
