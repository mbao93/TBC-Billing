<?php

namespace Database\Seeders;

use App\Models\SubscriptionType;
use Illuminate\Database\Seeder;

class SubscriptionTypeSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'name' => 'Weekly Plan',
                'slug' => 'weekly',
                'description' => 'Weekly subscription - access for 7 days',
                'price' => 2000,
                'billing_cycle' => 'weekly',
                'duration_days' => 7,
                'features' => ['Full content access', '7-day validity'],
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'name' => 'Monthly Plan',
                'slug' => 'monthly',
                'description' => 'Monthly subscription - access for 30 days',
                'price' => 7000,
                'billing_cycle' => 'monthly',
                'duration_days' => 30,
                'features' => ['Full content access', '30-day validity', 'Renewal reminders'],
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'name' => 'Yearly Plan',
                'slug' => 'yearly',
                'description' => 'Yearly subscription - access for 365 days',
                'price' => 70000,
                'billing_cycle' => 'yearly',
                'duration_days' => 365,
                'features' => ['Full content access', '365-day validity', 'Best value', 'Renewal reminders'],
                'is_active' => true,
                'sort_order' => 3,
            ],
        ];

        foreach ($plans as $plan) {
            SubscriptionType::firstOrCreate(
                ['slug' => $plan['slug']],
                $plan
            );
        }
    }
}
