<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database with demo students.
     *
     * Administrators are not seeded: create them with `php artisan admin:create`.
     */
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Test Student',
            'email' => 'student@example.com',
        ]);

        User::factory(24)->create();

        $this->call(MathAiSeeder::class);
    }
}
