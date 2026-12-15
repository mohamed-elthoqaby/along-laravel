<?php

namespace Database\Seeders;

use App\Models\Ride;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::where('email', 'admin@along.eg')->delete();

        $admin = User::updateOrCreate(
            ['email' => 'admin@along.com'],
            [
                'full_name' => 'Along Admin',
                'password' => '112233@along',
                'phone' => '+201000000001',
                'role' => 'ADMIN',
                'kyc_status' => 'VERIFIED',
                'is_banned' => false,
                'average_rating' => 5.0,
                'bio' => 'Platform administrator for Along Egypt.',
            ]
        );

        $driver1 = User::updateOrCreate(
            ['email' => 'driver@along.eg'],
            [
                'full_name' => 'Ahmed Hassan',
                'password' => Hash::make('password123'),
                'phone' => '+201012345678',
                'role' => 'DRIVER',
                'kyc_status' => 'VERIFIED',
                'is_banned' => false,
                'average_rating' => 4.9,
                'bio' => 'Daily Zagazig to Cairo commuter. Punctual, clean AC car.',
            ]
        );

        $driver2 = User::updateOrCreate(
            ['email' => 'sara.driver@along.eg'],
            [
                'full_name' => 'Sara Mahmoud',
                'password' => Hash::make('password123'),
                'phone' => '+201098765432',
                'role' => 'DRIVER',
                'kyc_status' => 'VERIFIED',
                'is_banned' => false,
                'average_rating' => 4.8,
                'bio' => 'New Cairo to Smart Village tech commuter.',
            ]
        );

        $passenger = User::updateOrCreate(
            ['email' => 'passenger@along.eg'],
            [
                'full_name' => 'Omar Khaled',
                'password' => Hash::make('password123'),
                'phone' => '+201122334455',
                'role' => 'PASSENGER',
                'kyc_status' => 'PENDING',
                'kyc_document_id' => '29805121301422',
                'kyc_note' => 'Egyptian National ID submitted for verification.',
                'is_banned' => false,
                'average_rating' => 4.7,
                'bio' => 'Friendly university student traveling between Sharqia and Cairo.',
            ]
        );

        $vehicle1 = Vehicle::updateOrCreate(
            ['owner_id' => $driver1->id, 'plate_number' => 'ر ق أ 4821'],
            [
                'make' => 'Hyundai',
                'model' => 'Elantra CN7',
                'year' => 2023,
                'color' => 'Silver',
                'max_seats' => 4,
                'trunk_capacity_units' => 6,
                'trunk_description' => 'Spacious sedan trunk (fits 2 large or 3 medium bags)',
            ]
        );

        $vehicle2 = Vehicle::updateOrCreate(
            ['owner_id' => $driver2->id, 'plate_number' => 'ق هـ ن 9153'],
            [
                'make' => 'Kia',
                'model' => 'Sportage',
                'year' => 2024,
                'color' => 'Pearl White',
                'max_seats' => 4,
                'trunk_capacity_units' => 8,
                'trunk_description' => 'SUV cargo trunk (fits 2 large + 2 small bags)',
            ]
        );

        $ridesData = [
            [
                'driver_id' => $driver1->id,
                'vehicle_id' => $vehicle1->id,
                'origin_name' => 'Zagazig University Gate',
                'origin_lat' => 30.5877,
                'origin_lng' => 31.5020,
                'destination_name' => 'Cairo - Ramses Square',
                'destination_lat' => 30.0626,
                'destination_lng' => 31.2467,
                'departure_time' => now()->addHours(3)->startOfHour(),
                'total_seats' => 3,
                'available_seats' => 3,
                'price_per_seat' => 85,
                'instant_booking' => true,
                'amenities' => ['AC', 'Max 2 in back', 'Instant booking'],
                'status' => 'OPEN',
                'driver_lat' => 30.5877,
                'driver_lng' => 31.5020,
                'live_location_sharing_enabled' => true,
            ],
            [
                'driver_id' => $driver2->id,
                'vehicle_id' => $vehicle2->id,
                'origin_name' => 'New Cairo - 5th Settlement',
                'origin_lat' => 30.0074,
                'origin_lng' => 31.4913,
                'destination_name' => 'Smart Village - 6th of October',
                'destination_lat' => 30.0715,
                'destination_lng' => 31.0211,
                'departure_time' => now()->addHours(5)->startOfHour(),
                'total_seats' => 3,
                'available_seats' => 3,
                'price_per_seat' => 110,
                'instant_booking' => false,
                'amenities' => ['AC', 'Max 2 in back'],
                'status' => 'OPEN',
                'driver_lat' => 30.0074,
                'driver_lng' => 31.4913,
                'live_location_sharing_enabled' => true,
            ],
            [
                'driver_id' => $driver1->id,
                'vehicle_id' => $vehicle1->id,
                'origin_name' => 'Alexandria - Sidi Gaber',
                'origin_lat' => 31.2194,
                'origin_lng' => 29.9420,
                'destination_name' => 'Cairo - Maadi',
                'destination_lat' => 29.9602,
                'destination_lng' => 31.2569,
                'departure_time' => now()->addDay()->setHour(9)->setMinute(0)->setSecond(0),
                'total_seats' => 4,
                'available_seats' => 4,
                'price_per_seat' => 190,
                'instant_booking' => true,
                'amenities' => ['AC', 'Instant booking'],
                'status' => 'OPEN',
                'driver_lat' => 31.2194,
                'driver_lng' => 29.9420,
                'live_location_sharing_enabled' => true,
            ],
        ];

        foreach ($ridesData as $ride) {
            Ride::updateOrCreate(
                [
                    'driver_id' => $ride['driver_id'],
                    'origin_name' => $ride['origin_name'],
                    'destination_name' => $ride['destination_name'],
                ],
                $ride
            );
        }
    }
}
