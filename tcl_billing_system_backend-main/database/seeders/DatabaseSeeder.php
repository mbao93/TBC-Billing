<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Seed roles first
        $this->call(RoleSeeder::class);

        // Seed permissions and assign them to roles
        // $this->call(PermissionSeeder::class);

        // Phase 1: Subscription types (weekly, monthly, yearly)
        $this->call(SubscriptionTypeSeeder::class);

        // Phase 2: Content categories and pricing rules
        $this->call(Phase2Seeder::class);

        // User::factory(10)->create();

        // User::factory()->create([
        //     'name' => 'Test User',
        //     'email' => 'test@example.com',
        // ]);
    }
}
