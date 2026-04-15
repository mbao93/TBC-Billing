<?php

namespace Database\Seeders;

use App\Models\ContentCategory;
use App\Models\PricingRule;
use Illuminate\Database\Seeder;

class Phase2Seeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Free Content',
                'slug' => 'free-content',
                'description' => 'Content available for all users',
                'type' => 'free',
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'name' => 'Subscription Content',
                'slug' => 'subscription-content',
                'description' => 'Content accessible with active subscription',
                'type' => 'subscription',
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'name' => 'PPV Videos',
                'slug' => 'ppv-videos',
                'description' => 'Pay-per-view videos',
                'type' => 'ppv',
                'is_active' => true,
                'sort_order' => 3,
            ],
            [
                'name' => 'Advertisements',
                'slug' => 'adverts',
                'description' => 'Paid advertisements',
                'type' => 'advert',
                'is_active' => true,
                'sort_order' => 4,
            ],
        ];

        foreach ($categories as $category) {
            ContentCategory::firstOrCreate(['slug' => $category['slug']], $category);
        }

        $ppvCategory = ContentCategory::where('slug', 'ppv-videos')->first();
        $advertCategory = ContentCategory::where('slug', 'adverts')->first();

        if ($ppvCategory) {
            PricingRule::firstOrCreate(
                ['content_category_id' => $ppvCategory->id, 'model' => 'ppv', 'amount' => 1000, 'duration_minutes' => 60],
                [
                    'currency' => 'TZS',
                    'description' => 'PPV access for 60 minutes',
                    'is_active' => true,
                ]
            );
        }

        if ($advertCategory) {
            PricingRule::firstOrCreate(
                ['content_category_id' => $advertCategory->id, 'model' => 'advert', 'amount' => 5000, 'duration_days' => 7],
                [
                    'currency' => 'TZS',
                    'description' => 'Advert published for 7 days',
                    'is_active' => true,
                ]
            );
        }
    }
}
