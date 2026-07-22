<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Seed Tanuj Kumar
        $name1 = 'Tanuj Kumar';
        User::updateOrCreate(
            ['email' => 'tanuj8445@gmail.com'],
            [
                'uuid' => (string) Str::uuid(),
                'role' => 'super_admin',
                'name' => $name1,
                'username' => cleanUsername($name1),
                'slug' => generateUniqueSlug(User::class, $name1),
                'avatar' => 'assets/images/profile/profile.jpg',
                'email_verified_at' => now(),
                'password' => Hash::make('Admin@123'),
                'account_type' => 'public',
                'dnd' => 0,
                'allow_messages' => true,
                'is_active' => true,
                'first_time_login' => 0,
                'last_seen_at' => now(),
            ]
        );

        // 2. Seed Sangam
        $name2 = 'Sangam';
        User::updateOrCreate(
            ['email' => 'sangamgrintech@gmail.com'],
            [
                'uuid' => (string) Str::uuid(),
                'role' => 'admin',
                'name' => $name2,
                'username' => cleanUsername($name2),
                'slug' => generateUniqueSlug(User::class, $name2),
                'avatar' => 'assets/images/profile/profile.jpg',
                'email_verified_at' => now(),
                'password' => Hash::make('Admin@123'),
                'account_type' => 'public',
                'dnd' => 0,
                'allow_messages' => true,
                'is_active' => true,
                'first_time_login' => 0,
                'last_seen_at' => now(),
            ]
        );
    }
}