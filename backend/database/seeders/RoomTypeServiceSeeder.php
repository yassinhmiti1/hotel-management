<?php

namespace Database\Seeders;

use App\Models\RoomTypes;
use App\Models\Services;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RoomTypeServiceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $services = Services::pluck('id', 'name');

        $links = [
            'Single' => [
                ['service' => 'Breakfast', 'type' => 'optional', 'price' => 80],
                ['service' => 'Late checkout', 'type' => 'optional', 'price' => 120],
            ],
            'Double' => [
                ['service' => 'Breakfast', 'type' => 'included', 'price' => null],
                ['service' => 'Spa access', 'type' => 'optional', 'price' => 150],
                ['service' => 'Late checkout', 'type' => 'optional', 'price' => 120],
                ['service' => 'Laundry service', 'type' => 'optional', 'price' => 60],
            ],
            'Suite' => [
                ['service' => 'Breakfast', 'type' => 'included', 'price' => null],
                ['service' => 'Spa access', 'type' => 'included', 'price' => null],
                ['service' => 'Airport transfer', 'type' => 'optional', 'price' => 250],
                ['service' => 'Late checkout', 'type' => 'included', 'price' => null],
            ],
        ];

        foreach ($links as $roomTypeName => $roomTypeServices) {
            $roomType = RoomTypes::where('name', $roomTypeName)->first();

            if (! $roomType) {
                continue;
            }

            foreach ($roomTypeServices as $link) {
                $serviceId = $services[$link['service']] ?? null;

                if (! $serviceId) {
                    continue;
                }

                $exists = DB::table('room_type_services')
                    ->where('room_type_id', $roomType->id)
                    ->where('service_id', $serviceId)
                    ->exists();

                if ($exists) {
                    continue;
                }

                DB::table('room_type_services')->insert([
                    'room_type_id' => $roomType->id,
                    'service_id' => $serviceId,
                    'type' => $link['type'],
                    'price' => $link['price'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
}
