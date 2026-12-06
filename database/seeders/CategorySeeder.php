<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Seed standard gym supplement categories idempotently.
     */
    public function run(): void
    {
        $categories = [
            [
                'name'        => 'Protein',
                'slug'        => 'protein',
                'description' => 'Whey, casein, isolate, and plant-based protein powders.',
            ],
            [
                'name'        => 'Creatine',
                'slug'        => 'creatine',
                'description' => 'Creatine monohydrate and micronized strength formulas.',
            ],
            [
                'name'        => 'Amino Acids',
                'slug'        => 'amino-acids',
                'description' => 'BCAAs, EAAs, glutamine, and recovery amino blends.',
            ],
            [
                'name'        => 'Pre-Workout',
                'slug'        => 'pre-workout',
                'description' => 'Energy, focus, and nitric oxide pump pre-workout formulas.',
            ],
            [
                'name'        => 'Mass Gainer',
                'slug'        => 'mass-gainer',
                'description' => 'High-calorie carbohydrate and protein weight gainers.',
            ],
            [
                'name'        => 'Vitamins & Wellness',
                'slug'        => 'vitamins-wellness',
                'description' => 'Multivitamins, omega-3s, electrolytes, and joint support.',
            ],
        ];

        foreach ($categories as $category) {
            Category::firstOrCreate(
                ['slug' => $category['slug']],
                [
                    'name'        => $category['name'],
                    'description' => $category['description'],
                ]
            );
        }
    }
}
