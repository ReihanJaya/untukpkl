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
        // Create admin user
        User::updateOrCreate(
            ['email' => 'admin@djki.kemenkumham.go.id'],
            [
                'name' => 'Administrator',
                'email' => 'admin@djki.kemenkumham.go.id',
                'password' => Hash::make('admin123'),
            ]
        );
    }
}
