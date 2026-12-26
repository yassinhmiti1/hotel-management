<?php

namespace Database\Seeders;

use App\Models\Services;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $services = [
            [
                'name' => 'Breakfast',
                'description' => 'Continental breakfast served in the restaurant or in the room.',
                'category' => 'service',
                'is_active' => true,
            ],
            [
                'name' => 'Spa access',
                'description' => 'Access to the spa, indoor pool and relaxation area.',
                'category' => 'service',
                'is_active' => true,
            ],
            [
                'name' => 'Airport transfer',
                'description' => 'Private transfer between the airport and the hotel.',
                'category' => 'service',
                'is_active' => true,
            ],
            [
                'name' => 'Late checkout',
                'description' => 'Keep the room until 16:00 instead of the standard checkout time.',
                'category' => 'service',
                'is_active' => true,
            ],
            [
                'name' => 'Laundry service',
                'description' => 'Same-day laundry and pressing service.',
                'category' => 'service',
                'is_active' => true,
            ],
            [
                'name' => 'Billiard table',
                'description' => 'Access to the billiard table in the hotel lounge.',
                'category' => 'game',
                'is_active' => true,
            ],
            [
                'name' => 'Table tennis',
                'description' => 'Table tennis equipment available at the terrace.',
                'category' => 'game',
                'is_active' => true,
            ],
            [
                'name' => 'Kids playroom',
                'description' => 'Supervised playroom with board games and toys for children.',
                'category' => 'game',
                'is_active' => true,
            ],
        ];

        foreach ($services as $service) {
            Services::updateOrCreate(['name' => $service['name']], $service);
        }
    }
}
