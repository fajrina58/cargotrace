<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Carrier;
use App\Models\DelaySetting;
use App\Models\Location;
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
        // 1. Seed Users (1 Admin, 1 Operator, 2 Customers)
        $admin = User::firstOrCreate(
            ['email' => 'admin@cargotrace.com'],
            [
                'name' => 'System Administrator',
                'password' => Hash::make('password'),
                'role' => UserRole::ADMIN,
                'phone' => '+62-811-0000-001',
            ]
        );

        $operator = User::firstOrCreate(
            ['email' => 'operator@cargotrace.com'],
            [
                'name' => 'Logistics Operator',
                'password' => Hash::make('password'),
                'role' => UserRole::OPERATOR,
                'phone' => '+62-811-0000-002',
            ]
        );

        $customer1 = User::firstOrCreate(
            ['email' => 'customer@cargotrace.com'],
            [
                'name' => 'Budi Santoso',
                'password' => Hash::make('password'),
                'role' => UserRole::CUSTOMER,
                'phone' => '+62-812-1111-222',
            ]
        );

        $customer2 = User::firstOrCreate(
            ['email' => 'customer2@cargotrace.com'],
            [
                'name' => 'Siti Rahma',
                'password' => Hash::make('password'),
                'role' => UserRole::CUSTOMER,
                'phone' => '+62-812-3333-444',
            ]
        );

        // 2. Seed Delay Settings (Group A scenario - easily configurable)
        DelaySetting::firstOrCreate(
            ['group_name' => 'Group A'],
            [
                'delay_threshold_hours' => 12,
                'low_max_hours' => 6.00,
                'medium_max_hours' => 24.00,
                'is_active' => true,
                'description' => 'Group A: Southeast Asia -> Europe route scenario (12h threshold, customs hold)',
            ]
        );

        // Additional preset groups for easy switching during evaluation
        DelaySetting::firstOrCreate(
            ['group_name' => 'Group B'],
            [
                'delay_threshold_hours' => 18,
                'low_max_hours' => 6.00,
                'medium_max_hours' => 24.00,
                'is_active' => false,
                'description' => 'Group B: Asia -> North America route scenario (18h threshold, weather delay)',
            ]
        );

        DelaySetting::firstOrCreate(
            ['group_name' => 'Group C'],
            [
                'delay_threshold_hours' => 24,
                'low_max_hours' => 6.00,
                'medium_max_hours' => 24.00,
                'is_active' => false,
                'description' => 'Group C: Southeast Asia -> Australia route scenario (24h threshold, documentation)',
            ]
        );

        // 3. Seed Carriers
        Carrier::firstOrCreate(
            ['code' => 'MAEU'],
            [
                'name' => 'Maersk Line',
                'service_type' => 'SEA_FREIGHT',
                'contact_email' => 'support@maersk.com',
                'contact_phone' => '+62-21-500123',
                'website' => 'https://www.maersk.com',
                'is_active' => true,
            ]
        );

        Carrier::firstOrCreate(
            ['code' => 'SQC'],
            [
                'name' => 'Singapore Airlines Cargo',
                'service_type' => 'AIR_FREIGHT',
                'contact_email' => 'cargo@singaporeair.com.sg',
                'contact_phone' => '+65-6542-5588',
                'website' => 'https://www.siacargo.com',
                'is_active' => true,
            ]
        );

        Carrier::firstOrCreate(
            ['code' => 'DHL'],
            [
                'name' => 'DHL Global Forwarding',
                'service_type' => 'MULTIMODAL',
                'contact_email' => 'support@dhl.com',
                'contact_phone' => '+62-21-7917-8888',
                'website' => 'https://www.dhl.com',
                'is_active' => true,
            ]
        );

        Carrier::firstOrCreate(
            ['code' => 'EGLV'],
            [
                'name' => 'Evergreen Marine Corp',
                'service_type' => 'SEA_FREIGHT',
                'contact_email' => 'info@evergreen-marine.com',
                'contact_phone' => '+886-2-2501-1111',
                'website' => 'https://www.evergreen-marine.com',
                'is_active' => true,
            ]
        );

        // 4. Seed Locations with realistic geographic coordinates
        Location::firstOrCreate(
            ['code' => 'IDTPK'],
            [
                'name' => 'Port of Tanjung Priok',
                'type' => 'PORT',
                'address' => 'Jl. Raya Pelabuhan No. 9, Tanjung Priok',
                'city' => 'Jakarta Utara',
                'country' => 'Indonesia',
                'country_code' => 'ID',
                'latitude' => -6.1023000,
                'longitude' => 106.8833000,
                'is_active' => true,
            ]
        );

        Location::firstOrCreate(
            ['code' => 'SGSIN'],
            [
                'name' => 'Port of Singapore',
                'type' => 'PORT',
                'address' => '7B Keppel Road, Tanjong Pagar Complex',
                'city' => 'Singapore',
                'country' => 'Singapore',
                'country_code' => 'SG',
                'latitude' => 1.2644000,
                'longitude' => 103.8222000,
                'is_active' => true,
            ]
        );

        Location::firstOrCreate(
            ['code' => 'NLRTM'],
            [
                'name' => 'Port of Rotterdam',
                'type' => 'PORT',
                'address' => 'Wilhelminakade 902',
                'city' => 'Rotterdam',
                'country' => 'Netherlands',
                'country_code' => 'NL',
                'latitude' => 51.9496000,
                'longitude' => 4.1453000,
                'is_active' => true,
            ]
        );

        Location::firstOrCreate(
            ['code' => 'IDCGK'],
            [
                'name' => 'Soekarno-Hatta Cargo Terminal',
                'type' => 'AIRPORT',
                'address' => 'Cargo Area, Soekarno-Hatta International Airport',
                'city' => 'Tangerang',
                'country' => 'Indonesia',
                'country_code' => 'ID',
                'latitude' => -6.1275000,
                'longitude' => 106.6558000,
                'is_active' => true,
            ]
        );

        Location::firstOrCreate(
            ['code' => 'USLAX'],
            [
                'name' => 'Port of Los Angeles',
                'type' => 'PORT',
                'address' => '425 S. Palos Verdes St.',
                'city' => 'San Pedro',
                'country' => 'United States',
                'country_code' => 'US',
                'latitude' => 33.7432000,
                'longitude' => -118.2673000,
                'is_active' => true,
            ]
        );
    }
}
