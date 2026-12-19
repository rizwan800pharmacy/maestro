<?php

namespace Database\Seeders;

use App\Models\SaasTenant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoTenantAssetsSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $this->seedDigitrack($now);
        $this->seedFastLogistics($now);
    }

    private function seedDigitrack($now): void
    {
        $tenantId = (int) (SaasTenant::query()->where('slug', 'digitrack')->value('id') ?? 0);
        if ($tenantId < 1) {
            return;
        }

        $phone = '971552570361';

        $vehicles = [
            ['plate' => 'DXB-42731', 'speed' => 64, 'location' => 'Sheikh Zayed Rd, Dubai', 'status' => 'moving', 'signal' => $now->copy()->subMinutes(1)],
            ['plate' => 'AUH-19452', 'speed' => 0,  'location' => 'Musaffah, Abu Dhabi',     'status' => 'idle',   'signal' => $now->copy()->subMinutes(3)],
            ['plate' => 'SHJ-90811', 'speed' => 82, 'location' => 'E611, Sharjah',            'status' => 'moving', 'signal' => $now->copy()->subMinutes(2)],
        ];

        foreach ($vehicles as $v) {
            DB::table('demo_vehicles')->updateOrInsert(
                [
                    'tenant_id' => $tenantId,
                    'phone_e164' => $phone,
                    'plate_number' => $v['plate'],
                ],
                [
                    'speed_kmh' => $v['speed'],
                    'location_text' => $v['location'],
                    'status' => $v['status'],
                    'last_signal_at' => $v['signal'],
                    'meta' => json_encode(['demo' => true]),
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }
    }

    private function seedFastLogistics($now): void
    {
        $tenantId = (int) (SaasTenant::query()->where('slug', 'fast-logistics')->value('id') ?? 0);
        if ($tenantId < 1) {
            return;
        }

        $phone = '971552570361';

        $vehicles = [
            ['plate' => 'FL-TRK-1021', 'speed' => 72, 'location' => 'Sheikh Mohammed Bin Zayed Rd', 'status' => 'moving', 'signal' => $now->copy()->subMinutes(2)],
            ['plate' => 'FL-VAN-5507', 'speed' => 0,  'location' => 'Dubai Investment Park',         'status' => 'idle',   'signal' => $now->copy()->subMinutes(6)],
            ['plate' => 'FL-BOX-3342', 'speed' => 58, 'location' => 'Al Quoz, Dubai',                 'status' => 'moving', 'signal' => $now->copy()->subMinutes(1)],
        ];

        foreach ($vehicles as $v) {
            DB::table('demo_vehicles')->updateOrInsert(
                [
                    'tenant_id' => $tenantId,
                    'phone_e164' => $phone,
                    'plate_number' => $v['plate'],
                ],
                [
                    'speed_kmh' => $v['speed'],
                    'location_text' => $v['location'],
                    'status' => $v['status'],
                    'last_signal_at' => $v['signal'],
                    'meta' => json_encode(['demo' => true]),
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }

        $shipments = [
            ['track' => 'FLX-2026-00091', 'status' => 'In Transit',      'location' => 'Jebel Ali Hub',   'progress' => 68, 'eta' => $now->copy()->addHours(9)],
            ['track' => 'FLX-2026-00107', 'status' => 'Out for Delivery','location' => 'Al Quoz, Dubai',  'progress' => 92, 'eta' => $now->copy()->addHours(2)],
            ['track' => 'FLX-2026-00122', 'status' => 'Delivered',       'location' => 'Business Bay',    'progress' => 100,'eta' => $now->copy()->subHours(5)],
        ];

        foreach ($shipments as $s) {
            DB::table('demo_shipments')->updateOrInsert(
                [
                    'tenant_id' => $tenantId,
                    'phone_e164' => $phone,
                    'tracking_no' => $s['track'],
                ],
                [
                    'status' => $s['status'],
                    'last_location' => $s['location'],
                    'progress_percent' => $s['progress'],
                    'last_update_at' => $now->copy()->subMinutes(rand(5, 45)),
                    'eta_at' => $s['eta'],
                    'meta' => json_encode(['demo' => true]),
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }
    }
}
