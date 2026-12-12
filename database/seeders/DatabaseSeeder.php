<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@job-portal.local'],
            [
                'first_name' => 'Admin',
                'last_name' => 'Système',
                'phone' => null,
                'role' => User::ROLE_ADMIN,
                'password' => Hash::make('password'),
            ]
        );
    }
}
