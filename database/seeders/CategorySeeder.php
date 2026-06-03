<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categoriesData = [
            [
                'name' => 'Jerseys',
                'slug' => 'jerseys',
                'subcategories' => [
                    ['name' => 'Pro Performance', 'slug' => 'pro-performance'],
                    ['name' => 'Match Jerseys', 'slug' => 'match-jerseys'],
                    ['name' => 'Practice Gear', 'slug' => 'practice-gear'],
                ]
            ],
            [
                'name' => 'T-Shirts',
                'slug' => 't-shirts',
                'subcategories' => [
                    ['name' => 'Elite Training', 'slug' => 'elite-training'],
                    ['name' => 'Compression', 'slug' => 'compression'],
                    ['name' => 'Casual Tees', 'slug' => 'casual-tees'],
                ]
            ],
            [
                'name' => 'Hoodies',
                'slug' => 'hoodies',
                'subcategories' => [
                    ['name' => 'Team Pullovers', 'slug' => 'team-pullovers'],
                    ['name' => 'Zip Hoodies', 'slug' => 'zip-hoodies'],
                    ['name' => 'Warm-up Fleece', 'slug' => 'warm-up-fleece'],
                ]
            ],
            [
                'name' => 'Shorts',
                'slug' => 'shorts',
                'subcategories' => [
                    ['name' => 'Performance Shorts', 'slug' => 'performance-shorts'],
                    ['name' => 'Compression Underwear', 'slug' => 'compression-underwear'],
                    ['name' => 'Training Shorts', 'slug' => 'training-shorts'],
                ]
            ],
            [
                'name' => 'Tracksuits',
                'slug' => 'tracksuits',
                'subcategories' => [
                    ['name' => 'Active Jackets', 'slug' => 'active-jackets'],
                    ['name' => 'Jogger Pants', 'slug' => 'jogger-pants'],
                    ['name' => 'Warm-up Suits', 'slug' => 'warm-up-suits'],
                ]
            ],
            [
                'name' => 'Accessories',
                'slug' => 'accessories',
                'subcategories' => [
                    ['name' => 'Goalkeeper Gloves', 'slug' => 'goalkeeper-gloves'],
                    ['name' => 'Team Caps', 'slug' => 'team-caps'],
                    ['name' => 'Sports Socks', 'slug' => 'sports-socks'],
                ]
            ]
        ];

        foreach ($categoriesData as $cat) {
            $parent = Category::updateOrCreate(
                ['slug' => $cat['slug']],
                [
                    'name' => $cat['name'],
                    'parent_id' => null,
                    'status' => true
                ]
            );

            foreach ($cat['subcategories'] as $sub) {
                Category::updateOrCreate(
                    ['slug' => $sub['slug']],
                    [
                        'name' => $sub['name'],
                        'parent_id' => $parent->id,
                        'status' => true
                    ]
                );
            }
        }
    }
}
