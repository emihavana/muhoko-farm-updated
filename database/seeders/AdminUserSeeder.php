<?php
// database/seeders/AdminUserSeeder.php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'emilliogatende@gmail.com'],
            [
                'name'     => 'Emillio',
                'password' => Hash::make('emillio'),   // change before production
            ]
        );
    }
}