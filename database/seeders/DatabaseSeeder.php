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

        // 5. Seed Realistic Demo Shipments for Evaluation & Portfolio (Slide 18 & Slide 23)
        $tanjungPriok = Location::where('code', 'IDTPK')->first();
        $singapore = Location::where('code', 'SGSIN')->first();
        $rotterdam = Location::where('code', 'NLRTM')->first();
        $losAngeles = Location::where('code', 'USLAX')->first();
        $soekarnoHatta = Location::where('code', 'IDCGK')->first();

        $maersk = Carrier::where('code', 'MAEU')->first();
        $evergreen = Carrier::where('code', 'EGLV')->first();
        $dhl = Carrier::where('code', 'DHL')->first();
        $sqCargo = Carrier::where('code', 'SQC')->first();

        $groupA = DelaySetting::where('group_name', 'Group A')->first();
        $groupB = DelaySetting::where('group_name', 'Group B')->first();
        $groupC = DelaySetting::where('group_name', 'Group C')->first();

        // ── Shipment 1: Group A Scenario (SE Asia -> Europe, Customs Hold, In Transit) ──
        $shipment1 = \App\Models\Shipment::firstOrCreate(
            ['shipment_number' => 'CT-2026-0001'],
            [
                'customer_id' => $customer1->id,
                'carrier_id' => $maersk->id,
                'origin_id' => $tanjungPriok->id,
                'destination_id' => $rotterdam->id,
                'delay_setting_id' => $groupA->id,
                'cargo_type' => 'High-Tech Electronics & Machinery',
                'total_weight' => 14500.00,
                'total_volume' => 68.50,
                'expected_departure' => now()->subDays(5),
                'expected_arrival' => now()->addDays(9),
                'estimated_arrival' => now()->addDays(9),
                'actual_departure' => now()->subDays(5),
                'current_status' => \App\Enums\ShipmentStatus::IN_TRANSIT,
                'is_delayed' => false,
                'delay_duration_minutes' => 0,
                'delay_severity' => \App\Enums\DelaySeverity::NONE,
                'delay_reason' => 'On schedule per baseline ETA',
            ]
        );

        if ($shipment1->items()->count() === 0) {
            $shipment1->items()->createMany([
                [
                    'item_name' => 'Industrial Semiconductor Wafers',
                    'sku' => 'WAF-IND-01',
                    'quantity' => 1200,
                    'weight' => 6500.00,
                    'volume' => 30.00,
                    'hs_code' => '8542.31',
                ],
                [
                    'item_name' => 'Robotic Assembly Modules',
                    'sku' => 'ROB-ASM-02',
                    'quantity' => 450,
                    'weight' => 8000.00,
                    'volume' => 38.50,
                    'hs_code' => '8479.89',
                ],
            ]);

            // Checkpoint 1: Origin Berth
            $shipment1->trackingEvents()->create([
                'status' => \App\Enums\ShipmentStatus::BOOKED->value,
                'event_type' => 'MILESTONE',
                'location_id' => $tanjungPriok->id,
                'location_name' => 'Port of Tanjung Priok - Berth 102',
                'latitude' => $tanjungPriok->latitude,
                'longitude' => $tanjungPriok->longitude,
                'event_time' => now()->subDays(5)->subHours(8),
                'description' => 'Container sealed and loaded onto vessel Maersk Mc-Kinney Møller.',
                'is_exception' => false,
                'created_by' => $operator->id,
            ]);

            // Checkpoint 2: Departed Origin
            $shipment1->trackingEvents()->create([
                'status' => \App\Enums\ShipmentStatus::IN_TRANSIT->value,
                'event_type' => 'CHECKPOINT',
                'location_id' => $tanjungPriok->id,
                'location_name' => 'Jakarta Outer Anchorage Channel',
                'latitude' => -5.9200000,
                'longitude' => 106.9100000,
                'event_time' => now()->subDays(5),
                'description' => 'Vessel commenced open-sea navigation towards Singapore Strait.',
                'is_exception' => false,
                'created_by' => $operator->id,
            ]);

            // Checkpoint 3: Transshipment Singapore
            $shipment1->trackingEvents()->create([
                'status' => \App\Enums\ShipmentStatus::IN_TRANSIT->value,
                'event_type' => 'CHECKPOINT',
                'location_id' => $singapore->id,
                'location_name' => 'Port of Singapore - Keppel Terminal',
                'latitude' => $singapore->latitude,
                'longitude' => $singapore->longitude,
                'event_time' => now()->subDays(3),
                'description' => 'Transshipment customs inspection completed. Cleared for European passage.',
                'is_exception' => false,
                'created_by' => $operator->id,
            ]);

            // Checkpoint 4: Current Position (Indian Ocean)
            $shipment1->trackingEvents()->create([
                'status' => \App\Enums\ShipmentStatus::IN_TRANSIT->value,
                'event_type' => 'CHECKPOINT',
                'location_id' => null,
                'location_name' => 'Indian Ocean - Maritime Silk Route Corridor',
                'latitude' => 10.2000000,
                'longitude' => 74.5000000,
                'event_time' => now()->subHours(6),
                'description' => 'Vessel maintaining cruising speed of 19.4 knots under clear weather.',
                'is_exception' => false,
                'created_by' => $operator->id,
            ]);

            // Exception: Customs Hold (Investigating)
            $shipment1->exceptions()->create([
                'exception_type' => 'CUSTOMS_HOLD',
                'severity' => 'MEDIUM',
                'status' => 'INVESTIGATING',
                'title' => 'Customs Secondary Documentation Inspection',
                'description' => 'Secondary verification of documentation for dual-use semiconductor modules requested by transit authority.',
                'detected_at' => now()->subDays(2),
            ]);
        }

        // ── Shipment 2: Group B Scenario (Asia -> North America, Weather Delay, Delayed) ──
        $shipment2 = \App\Models\Shipment::firstOrCreate(
            ['shipment_number' => 'CT-2026-0002'],
            [
                'customer_id' => $customer1->id,
                'carrier_id' => $evergreen->id,
                'origin_id' => $singapore->id,
                'destination_id' => $losAngeles->id,
                'delay_setting_id' => $groupB->id,
                'cargo_type' => 'Automotive Precision Engine Components',
                'total_weight' => 22000.00,
                'total_volume' => 95.00,
                'expected_departure' => now()->subDays(6),
                'expected_arrival' => now()->addDays(5),
                'estimated_arrival' => now()->addDays(5)->addHours(20), // 20 hours delay > 18h threshold
                'actual_departure' => now()->subDays(6),
                'current_status' => \App\Enums\ShipmentStatus::IN_TRANSIT,
                'is_delayed' => true,
                'delay_duration_minutes' => 1200, // 20 hours
                'delay_severity' => \App\Enums\DelaySeverity::MEDIUM,
                'delay_reason' => 'Delay exceeds Group B threshold (18h). Severe typhoon navigation detour in Western Pacific.',
            ]
        );

        if ($shipment2->items()->count() === 0) {
            $shipment2->items()->create([
                'item_name' => 'Aluminum Transmission Casings',
                'sku' => 'ENG-CAS-01',
                'quantity' => 800,
                'weight' => 22000.00,
                'volume' => 95.00,
                'hs_code' => '8708.40',
            ]);

            $shipment2->trackingEvents()->create([
                'status' => \App\Enums\ShipmentStatus::IN_TRANSIT->value,
                'event_type' => 'CHECKPOINT',
                'location_id' => null,
                'location_name' => 'Western Pacific Ocean - Weather Detour Zone',
                'latitude' => 24.5000000,
                'longitude' => 138.0000000,
                'event_time' => now()->subHours(12),
                'description' => 'Vessel navigating southward to avoid Pacific tropical low-pressure system.',
                'is_exception' => true,
                'created_by' => $operator->id,
            ]);

            $shipment2->exceptions()->create([
                'exception_type' => 'WEATHER_DELAY',
                'severity' => 'HIGH',
                'status' => 'INVESTIGATING',
                'title' => 'Typhoon Weather Detour',
                'description' => 'Typhoon alert in North Pacific forcing reroute via southern fairway (+20 hours ETA).',
                'detected_at' => now()->subDays(1),
            ]);
        }

        // ── Shipment 3: Group C Scenario (Delivered, Resolved Documentation Issue) ──
        $shipment3 = \App\Models\Shipment::firstOrCreate(
            ['shipment_number' => 'CT-2026-0003'],
            [
                'customer_id' => $customer2->id,
                'carrier_id' => $dhl->id,
                'origin_id' => $tanjungPriok->id,
                'destination_id' => $singapore->id,
                'delay_setting_id' => $groupC->id,
                'cargo_type' => 'Pharmaceutical Vaccines & Cold Chain Supplies',
                'total_weight' => 3500.00,
                'total_volume' => 15.00,
                'expected_departure' => now()->subDays(4),
                'expected_arrival' => now()->subDays(1),
                'estimated_arrival' => now()->subDays(1),
                'actual_departure' => now()->subDays(4),
                'actual_arrival' => now()->subDays(1),
                'current_status' => \App\Enums\ShipmentStatus::DELIVERED,
                'is_delayed' => false,
                'delay_duration_minutes' => 0,
                'delay_severity' => \App\Enums\DelaySeverity::NONE,
                'delay_reason' => 'Delivered on time',
            ]
        );

        if ($shipment3->items()->count() === 0) {
            $shipment3->items()->create([
                'item_name' => 'Cold-Chain Insulin Vials',
                'sku' => 'MED-INS-99',
                'quantity' => 5000,
                'weight' => 3500.00,
                'volume' => 15.00,
                'hs_code' => '3004.31',
            ]);

            $shipment3->trackingEvents()->create([
                'status' => \App\Enums\ShipmentStatus::DELIVERED->value,
                'event_type' => 'MILESTONE',
                'location_id' => $singapore->id,
                'location_name' => 'Port of Singapore Logistics Hub',
                'latitude' => $singapore->latitude,
                'longitude' => $singapore->longitude,
                'event_time' => now()->subDays(1),
                'description' => 'Container received and signed off by consignee in excellent condition.',
                'is_exception' => false,
                'created_by' => $operator->id,
            ]);

            $shipment3->exceptions()->create([
                'exception_type' => 'DOCUMENTATION_ISSUE',
                'severity' => 'LOW',
                'status' => 'RESOLVED',
                'title' => 'Missing Digital Signature on Certificate of Origin',
                'description' => 'Certificate of Origin missing digital signature.',
                'detected_at' => now()->subDays(3),
                'resolved_at' => now()->subDays(2),
                'resolved_by' => $operator->id,
                'resolution_notes' => 'Digitally re-issued by Chamber of Commerce and accepted by port customs.',
            ]);
        }

        // ── Shipment 4: Fresh Booking ──
        \App\Models\Shipment::firstOrCreate(
            ['shipment_number' => 'CT-2026-0004'],
            [
                'customer_id' => $customer2->id,
                'carrier_id' => $sqCargo->id,
                'origin_id' => $soekarnoHatta->id,
                'destination_id' => $singapore->id,
                'delay_setting_id' => $groupA->id,
                'cargo_type' => 'Express Aerospace Spares',
                'total_weight' => 1800.00,
                'total_volume' => 6.20,
                'expected_departure' => now()->addDays(1),
                'expected_arrival' => now()->addDays(2),
                'estimated_arrival' => now()->addDays(2),
                'current_status' => \App\Enums\ShipmentStatus::PICKED_UP,
                'is_delayed' => false,
                'delay_duration_minutes' => 0,
                'delay_severity' => \App\Enums\DelaySeverity::NONE,
            ]
        );
    }
}
