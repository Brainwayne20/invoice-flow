<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Database\Seeders\DemoSaaSSeeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 👤 Ensure at least one user exists
        User::firstOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => bcrypt('password'),
            ]
        );

        // 🚀 Run unified SaaS seeder
        $this->call([
            DemoSaaSSeeder::class,
        ]);
    }
}