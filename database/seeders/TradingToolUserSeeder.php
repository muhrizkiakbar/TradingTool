<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TradingToolUserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@tradingtool.test'],
            [
                'name' => 'Trading Admin',
                'password' => Hash::make('idihmiskin123'),
            ]
        );
        User::updateOrCreate(
            ['email' => 'akbar@mail.com'],
            [
                'name' => 'Trading Admin',
                'password' => Hash::make('idihmiskin123'),
            ]
        );
        User::updateOrCreate(
            ['email' => 'asep@mail.com'],
            [
                'name' => 'Trading Admin',
                'password' => Hash::make('idihmiskin123'),
            ]
        );
    }
}
