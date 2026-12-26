<?php

namespace Database\Seeders;

use App\Models\Clients;
use App\Models\Reservations;
use App\Models\Rooms;
use App\Models\Services;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ReservationServiceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $reservation = Reservations::query()->oldest('id')->first();

        if (! $reservation) {
            $client = Clients::query()->oldest('id')->first();
            $room = Rooms::query()->oldest('id')->first();

            if (! $client || ! $room) {
                return;
            }

            $reservation = Reservations::create([
                'client_id' => $client->id,
                'room_id' => $room->id,
                'date_Debut' => now()->addDay()->toDateString(),
                'date_Arrive' => now()->addDays(3)->toDateString(),
                'check_in' => null,
                'check_out' => null,
                'guests_count' => 1,
                'nights' => 2,
                'total_amount' => 0,
                'status' => 'pending',
            ]);
        }

        $services = Services::pluck('id', 'name');

        $lines = [
            ['service' => 'Breakfast', 'quantity' => 2, 'unit_price' => 80, 'status' => 'confirmed'],
            ['service' => 'Airport transfer', 'quantity' => 1, 'unit_price' => 250, 'status' => 'pending'],
        ];

        foreach ($lines as $line) {
            $serviceId = $services[$line['service']] ?? null;

            if (! $serviceId) {
                continue;
            }

            $exists = DB::table('reservation_services')
                ->where('reservation_id', $reservation->id)
                ->where('service_id', $serviceId)
                ->exists();

            if ($exists) {
                continue;
            }

            DB::table('reservation_services')->insert([
                'reservation_id' => $reservation->id,
                'service_id' => $serviceId,
                'quantity' => $line['quantity'],
                'unit_price' => $line['unit_price'],
                'total_price' => $line['quantity'] * $line['unit_price'],
                'status' => $line['status'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
