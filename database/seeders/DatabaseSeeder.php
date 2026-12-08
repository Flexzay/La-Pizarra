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
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        // Liga y partidos de ejemplo (equipos inventados). Ya usamos datos reales,
        // pero puedes cargarlos con: php artisan db:seed --class=DemoSeeder
        // $this->call(DemoSeeder::class);
    }
}
