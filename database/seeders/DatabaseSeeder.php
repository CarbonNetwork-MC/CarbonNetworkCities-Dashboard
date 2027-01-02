<?php

namespace Database\Seeders;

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
        $this->call([
            GameClockSeeder::class,
            CountriesSeeder::class,
            LanguagesSeeder::class,
            RolesAndPermissionsSeeder::class,
            UserSeeder::class,
            ChatColorsSeeder::class,
            PlayerSeeder::class,
            OnboardingStatesSeeder::class,
            ItemCatalogSeeder::class,
            MiningSeeder::class,
            ResourcePriceSeeder::class,
            ProgressionSettingsSeeder::class,
            LevelGoalSeeder::class,
            LevelColorSeeder::class,
        ]);

        // User::factory(10)->create();

        // User::factory()->create([
        //     'name' => 'Test User',
        //     'email' => 'test@example.com',
        // ]);
    }
}
