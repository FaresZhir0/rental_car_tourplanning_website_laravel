<?php

namespace Database\Seeders;

use App\Models\Car;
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
        $cars = [
            [
                'slug' => 'vw-virtus',
                'make' => 'VW',
                'model' => 'Virtus',
                'year' => 2025,
                'category' => 'Sedan',
                'seats' => 5,
                'transmission' => 'Manual',
                'fuel_type' => 'Gasoline',
                'price_per_day' => 110,
                'price_per_km_tnd' => 0.5,
                'image_url' => 'https://images.unsplash.com/photo-1549317661-bd32c8ce0db2?auto=format&fit=crop&w=1200&q=85',
                'description' => 'A spacious, comfortable sedan for discovering Monastir and the Tunisian coast.',
                'is_active' => true,
            ],
            [
                'slug' => 'kia-picanto',
                'make' => 'Kia',
                'model' => 'Picanto',
                'year' => 2025,
                'category' => 'City car',
                'seats' => 5,
                'transmission' => 'Automatic',
                'fuel_type' => 'Gasoline',
                'price_per_day' => 100,
                'price_per_km_tnd' => 0.5,
                'image_url' => 'https://images.unsplash.com/photo-1503376780353-7e6692767b70?auto=format&fit=crop&w=1200&q=85',
                'description' => 'A nimble city car that makes coastal streets and quick outings easy.',
                'is_active' => true,
            ],
            [
                'slug' => 'mg-5-sedan',
                'make' => 'MG',
                'model' => '5 Sedan',
                'year' => 2025,
                'category' => 'Sedan',
                'seats' => 5,
                'transmission' => 'Manual',
                'fuel_type' => 'Gasoline',
                'price_per_day' => 130,
                'price_per_km_tnd' => 0.5,
                'image_url' => 'https://images.unsplash.com/photo-1552519507-da3b142c6e3d?auto=format&fit=crop&w=1200&q=85',
                'description' => 'A roomy sedan suited to longer tours and relaxed drives across Tunisia.',
                'is_active' => true,
            ],
        ];

        $slugs = array_column($cars, 'slug');
        Car::query()->whereNotIn('slug', $slugs)->update(['is_active' => false]);

        foreach ($cars as $car) {
            Car::updateOrCreate(['slug' => $car['slug']], $car);
        }

        User::firstOrCreate(
            ['email' => 'test@example.com'],
            ['name' => 'Test User', 'password' => 'password'],
        );
    }
}
