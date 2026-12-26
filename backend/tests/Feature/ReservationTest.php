<?php

namespace Tests\Feature;

use App\Models\Clients;
use App\Models\Reservations;
use App\Models\Rooms;
use App\Models\RoomTypes;
use App\Models\Services;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReservationTest extends TestCase
{
    use RefreshDatabase;

    private function makeFixture(): array
    {
        $clientUser = User::factory()->create(['role' => 'client']);
        $client = Clients::create([
            'user_id' => $clientUser->id,
            'first_name' => 'Test',
            'last_name' => 'Client',
            'phone' => '0612345678',
            'identity_type' => 'CIN',
            'identity_number' => 'CIN-'.uniqid(),
        ]);

        $roomType = RoomTypes::create([
            'name' => 'Standard '.uniqid(),
            'capacity' => 2,
            'base_price' => 500,
        ]);

        $room = Rooms::create([
            'room_type_id' => $roomType->id,
            'room_number' => 'R-'.uniqid(),
            'floor' => 1,
            'status' => 'available',
        ]);

        $staff = User::factory()->create(['role' => 'receptionist']);

        return [$clientUser, $client, $roomType, $room, $staff];
    }

    public function test_client_creates_reservation_with_planned_dates_and_estimated_amount(): void
    {
        [$clientUser, $client, , $room] = $this->makeFixture();

        $plannedStart = now()->addDays(2)->toDateString();
        $plannedEnd = now()->addDays(5)->toDateString();

        Sanctum::actingAs($clientUser);

        $this->postJson('/api/me/reservations', [
            'room_id' => $room->id,
            'date_Debut' => $plannedStart,
            'date_Arrive' => $plannedEnd,
            'guests_count' => 2,
        ])
            ->assertCreated()
            ->assertJsonPath('reservation.date_Debut', $plannedStart)
            ->assertJsonPath('reservation.date_Arrive', $plannedEnd)
            ->assertJsonPath('reservation.check_in', null)
            ->assertJsonPath('reservation.check_out', null)
            ->assertJsonPath('reservation.status', 'pending');

        $reservation = Reservations::firstOrFail();

        $this->assertSame($client->id, $reservation->client_id);
        $this->assertNull($reservation->check_in);
        $this->assertNull($reservation->check_out);
        $this->assertSame(3, $reservation->nights);
        $this->assertSame('1500.00', $reservation->total_amount);
    }

    public function test_client_reservation_requires_valid_planned_dates(): void
    {
        [$clientUser, , , $room] = $this->makeFixture();

        Sanctum::actingAs($clientUser);

        $date = now()->addDays(5)->toDateString();

        $this->postJson('/api/me/reservations', [
            'room_id' => $room->id,
            'date_Debut' => $date,
            'date_Arrive' => $date,
            'guests_count' => 1,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('date_Arrive');

        $this->postJson('/api/me/reservations', [
            'room_id' => $room->id,
            'date_Debut' => now()->subDay()->toDateString(),
            'date_Arrive' => $date,
            'guests_count' => 1,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('date_Debut');
    }

    public function test_staff_can_create_reservation_with_planned_dates(): void
    {
        [, $client, , $room, $staff] = $this->makeFixture();

        $plannedStart = now()->addDays(1)->toDateString();
        $plannedEnd = now()->addDays(4)->toDateString();

        Sanctum::actingAs($staff);

        $this->postJson('/api/v1/reservation', [
            'client_id' => $client->id,
            'room_id' => $room->id,
            'date_Debut' => $plannedStart,
            'date_Arrive' => $plannedEnd,
            'guests_count' => 2,
            'status' => 'confirmed',
        ])
            ->assertCreated()
            ->assertJsonPath('reservation.date_Debut', $plannedStart)
            ->assertJsonPath('reservation.check_in', null)
            ->assertJsonPath('reservation.status', 'confirmed');

        $this->assertDatabaseHas('reservations', [
            'client_id' => $client->id,
            'room_id' => $room->id,
            'date_Debut' => $plannedStart,
            'date_Arrive' => $plannedEnd,
            'check_in' => null,
            'check_out' => null,
            'status' => 'confirmed',
        ]);
    }

    public function test_reception_records_check_in_without_changing_planned_dates(): void
    {
        [, $client, , $room, $staff] = $this->makeFixture();

        $plannedStart = now()->addDays(1)->toDateString();
        $plannedEnd = now()->addDays(4)->toDateString();
        $actualCheckIn = now()->addDays(2)->toDateString();

        $reservation = Reservations::create([
            'client_id' => $client->id,
            'room_id' => $room->id,
            'date_Debut' => $plannedStart,
            'date_Arrive' => $plannedEnd,
            'check_in' => null,
            'check_out' => null,
            'guests_count' => 2,
            'nights' => 3,
            'total_amount' => 1500,
            'status' => 'confirmed',
        ]);

        Sanctum::actingAs($staff);

        $this->patchJson("/api/v1/reservation/{$reservation->id}", [
            'check_in' => $actualCheckIn,
        ])
            ->assertOk()
            ->assertJsonPath('reservation.check_in', $actualCheckIn)
            ->assertJsonPath('reservation.check_out', null)
            ->assertJsonPath('reservation.status', 'checked_in')
            ->assertJsonPath('reservation.date_Debut', $plannedStart)
            ->assertJsonPath('reservation.date_Arrive', $plannedEnd);

        $reservation->refresh();
        $this->assertSame('checked_in', $reservation->status);
        $this->assertNull($reservation->check_out);
    }

    public function test_reception_records_check_out_and_real_amount_is_calculated(): void
    {
        [, $client, , $room, $staff] = $this->makeFixture();

        $plannedStart = now()->addDays(1)->toDateString();
        $plannedEnd = now()->addDays(4)->toDateString();
        $actualCheckIn = now()->addDays(2)->toDateString();
        $actualCheckOut = now()->addDays(6)->toDateString();

        $reservation = Reservations::create([
            'client_id' => $client->id,
            'room_id' => $room->id,
            'date_Debut' => $plannedStart,
            'date_Arrive' => $plannedEnd,
            'check_in' => $actualCheckIn,
            'check_out' => null,
            'guests_count' => 2,
            'nights' => 3,
            'total_amount' => 1500,
            'status' => 'checked_in',
        ]);

        Sanctum::actingAs($staff);

        $this->patchJson("/api/v1/reservation/{$reservation->id}", [
            'check_out' => $actualCheckOut,
        ])
            ->assertOk()
            ->assertJsonPath('reservation.check_out', $actualCheckOut)
            ->assertJsonPath('reservation.status', 'checked_out');

        $reservation->refresh();

        // Actual stay: 4 nights (500 per night), not the estimated 3 nights (1500).
        $this->assertSame(4, $reservation->nights);
        $this->assertSame('2000.00', $reservation->total_amount);
        $this->assertSame($plannedStart, $reservation->date_Debut->toDateString());
        $this->assertSame($plannedEnd, $reservation->date_Arrive->toDateString());
    }

    public function test_client_can_create_guest_profile_and_then_book(): void
    {
        $clientUser = User::factory()->create(['role' => 'client']);

        Sanctum::actingAs($clientUser);

        // No guest profile yet: booking is refused first.
        $roomType = RoomTypes::create(['name' => 'First stay', 'capacity' => 2, 'base_price' => 400]);
        $room = Rooms::create([
            'room_type_id' => $roomType->id,
            'room_number' => 'R-'.uniqid(),
            'floor' => 1,
            'status' => 'available',
        ]);

        $this->postJson('/api/me/reservations', [
            'room_id' => $room->id,
            'date_Debut' => now()->addDays(2)->toDateString(),
            'date_Arrive' => now()->addDays(4)->toDateString(),
            'guests_count' => 1,
        ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'This account is not linked to a client profile. Contact reception to link it.');

        // The dialog creates the profile...
        $this->postJson('/api/me/client', [
            'first_name' => 'Yassine',
            'last_name' => 'Miti',
            'phone' => '0611223344',
            'identity_type' => 'CIN',
            'identity_number' => 'BK-'.uniqid(),
        ])
            ->assertCreated()
            ->assertJsonPath('client.user_id', $clientUser->id)
            ->assertJsonPath('client.first_name', 'Yassine');

        // ...and the reservation can now be sent.
        $this->postJson('/api/me/reservations', [
            'room_id' => $room->id,
            'date_Debut' => now()->addDays(2)->toDateString(),
            'date_Arrive' => now()->addDays(4)->toDateString(),
            'guests_count' => 1,
        ])
            ->assertCreated();
    }

    public function test_guest_profile_rejects_duplicate_identity(): void
    {
        $this->makeFixture();

        $firstUser = User::factory()->create(['role' => 'client']);
        Sanctum::actingAs($firstUser);

        $firstIdentity = 'CIN-'.uniqid();
        $this->postJson('/api/me/client', [
            'first_name' => 'Duplicate',
            'last_name' => 'Identity',
            'phone' => '0600000000',
            'identity_type' => 'CIN',
            'identity_number' => $firstIdentity,
        ])->assertCreated();

        $secondUser = User::factory()->create(['role' => 'client']);
        Sanctum::actingAs($secondUser);

        $this->postJson('/api/me/client', [
            'first_name' => 'Second',
            'last_name' => 'Identity',
            'phone' => '0600000001',
            'identity_type' => 'CIN',
            'identity_number' => 'CIN-'.uniqid(),
        ])->assertCreated();

        // A brand-new guest tries to register with an identity already used.
        $thirdUser = User::factory()->create(['role' => 'client']);
        Sanctum::actingAs($thirdUser);

        $this->postJson('/api/me/client', [
            'first_name' => 'Third',
            'last_name' => 'Identity',
            'phone' => '0600000002',
            'identity_type' => 'CIN',
            'identity_number' => $firstIdentity,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('identity_number');
    }

    public function test_reception_cannot_check_out_without_check_in(): void
    {
        [, $client, , $room, $staff] = $this->makeFixture();

        $reservation = Reservations::create([
            'client_id' => $client->id,
            'room_id' => $room->id,
            'date_Debut' => now()->addDays(1)->toDateString(),
            'date_Arrive' => now()->addDays(4)->toDateString(),
            'check_in' => null,
            'check_out' => null,
            'guests_count' => 1,
            'nights' => 3,
            'total_amount' => 1500,
            'status' => 'confirmed',
        ]);

        Sanctum::actingAs($staff);

        $this->patchJson("/api/v1/reservation/{$reservation->id}", [
            'check_out' => now()->addDays(2)->toDateString(),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('check_in');
    }

    public function test_overlapping_planned_reservation_is_rejected(): void
    {
        [, $client, , $room, $staff] = $this->makeFixture();

        $plannedStart = now()->addDays(2)->toDateString();
        $plannedEnd = now()->addDays(5)->toDateString();

        Reservations::create([
            'client_id' => $client->id,
            'room_id' => $room->id,
            'date_Debut' => $plannedStart,
            'date_Arrive' => $plannedEnd,
            'check_in' => null,
            'check_out' => null,
            'guests_count' => 1,
            'nights' => 3,
            'total_amount' => 1500,
            'status' => 'confirmed',
        ]);

        Sanctum::actingAs($staff);

        $this->postJson('/api/v1/reservation', [
            'client_id' => $client->id,
            'room_id' => $room->id,
            'date_Debut' => now()->addDays(3)->toDateString(),
            'date_Arrive' => now()->addDays(6)->toDateString(),
            'guests_count' => 1,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('room_id');
    }

    public function test_client_can_select_services_when_creating_reservation(): void
    {
        [$clientUser, , $roomType, $room] = $this->makeFixture();

        $service = Services::create([
            'name' => 'Breakfast '.uniqid(),
            'description' => 'Continental breakfast',
            'category' => 'service',
            'is_active' => true,
        ]);

        $roomType->services()->attach($service->id, ['type' => 'optional', 'price' => 90]);

        Sanctum::actingAs($clientUser);

        $this->postJson('/api/me/reservations', [
            'room_id' => $room->id,
            'date_Debut' => now()->addDays(2)->toDateString(),
            'date_Arrive' => now()->addDays(5)->toDateString(),
            'guests_count' => 1,
            'services' => [
                ['id' => $service->id, 'quantity' => 2],
            ],
        ])
            ->assertCreated()
            ->assertJsonPath('reservation.services.0.id', $service->id)
            ->assertJsonPath('reservation.services.0.pivot.quantity', 2)
            ->assertJsonPath('reservation.services.0.pivot.unit_price', '90.00')
            ->assertJsonPath('reservation.services.0.pivot.total_price', '180.00');
    }

    public function test_included_services_are_automatically_added_to_reservation(): void
    {
        [$clientUser, , $roomType, $room] = $this->makeFixture();

        $includedService = Services::create([
            'name' => 'Breakfast included '.uniqid(),
            'description' => 'Included breakfast',
            'category' => 'service',
            'is_active' => true,
        ]);

        $roomType->services()->attach($includedService->id, ['type' => 'included', 'price' => null]);

        Sanctum::actingAs($clientUser);

        $this->postJson('/api/me/reservations', [
            'room_id' => $room->id,
            'date_Debut' => now()->addDays(2)->toDateString(),
            'date_Arrive' => now()->addDays(5)->toDateString(),
            'guests_count' => 1,
        ])->assertCreated();

        $reservation = Reservations::firstOrFail();
        $attached = $reservation->services()->firstOrFail();

        $this->assertSame($includedService->id, $attached->id);
        $this->assertSame(1, (int) $attached->pivot->quantity);
        $this->assertSame('0.00', $attached->pivot->unit_price);
        $this->assertSame('0.00', $attached->pivot->total_price);
        $this->assertSame('confirmed', $attached->pivot->status);
    }
}
