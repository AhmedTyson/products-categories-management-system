<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    private const TOTAL_USERS = 120;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->seedDefaultAccounts();
        $this->seedUsers();

        $this->call([
            CategorySeeder::class,
            ProductSeeder::class,
        ]);
    }

    private function seedDefaultAccounts(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin User',
                'password' => 'Admin@1234',
                'email_verified_at' => now(),
            ]
        )->forceFill([
            'role' => UserRole::Admin,
            'token_version' => 1,
        ])->save();

        User::query()->updateOrCreate(
            ['email' => 'user@example.com'],
            [
                'name' => 'Regular User',
                'password' => 'User@1234',
                'email_verified_at' => now(),
            ]
        )->forceFill([
            'role' => UserRole::User,
            'token_version' => 1,
        ])->save();
    }

    private function seedUsers(): void
    {
        $missing = self::TOTAL_USERS - User::query()->count();

        if ($missing > 0) {
            User::factory()->count($missing)->create();
        }
    }
}
