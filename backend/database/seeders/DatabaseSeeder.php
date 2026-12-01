<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            ThemeSeeder::class,
            CategoriePermisSeeder::class,
            OffreSeeder::class,
        ]);

        if (app()->environment('local')) {
            $this->call(DemoSerieSeeder::class);

            User::firstOrCreate(['email' => 'test@example.com'], [
                'name' => 'Test User',
                'password' => 'password',
            ]);
        }
    }
}
