<?php

namespace Database\Seeders;

use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@finichi.test'],
            [
                'name' => 'Finichi Admin',
                'role' => 'admin',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'frontdesk@finichi.test'],
            [
                'name' => 'Front Desk',
                'role' => 'frontdesk',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        foreach ([
            [
                'name' => 'Standard Queen',
                'code' => 'STD-QUEEN',
                'description' => 'A compact room for one or two guests.',
                'price_per_night' => 120.00,
                'capacity' => 2,
                'total_units' => 4,
            ],
            [
                'name' => 'Deluxe Twin',
                'code' => 'DLX-TWIN',
                'description' => 'Room with extra space and two beds.',
                'price_per_night' => 180.00,
                'capacity' => 2,
                'total_units' => 3,
            ],
        ] as $room) {
            Room::updateOrCreate(
                ['code' => $room['code']],
                $room + ['is_active' => true]
            );
        }
    }
}
