<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Mail\CheckoutCompleted;
use App\Mail\ReservationConfirmed;
use App\Models\Reservations;
use App\Models\Rooms;
use App\Models\Services;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReservationsController extends Controller
{
    private const BLOCKING_STATUSES = [
        'pending',
        'confirmed',
        'checked_in',
    ];

    private const STATUSES = [
        'pending',
        'confirmed',
        'checked_in',
        'checked_out',
        'cancelled',
    ];

    private const STATUSES = ['pending', 'confirmed', 'checked_in', 'checked_out', 'cancelled'];

    public function myIndex(Request $request): JsonResponse
    {
        $client = $request->user()->client()->first();

        if (! $client) {
            return response()->json([
                'message' => 'This account is not linked to a client profile. Contact reception to link it.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => Reservations::with(['client.user', 'room.roomType', 'services'])
                ->where('client_id', $client->id)
                ->latest('date_Debut')
                ->get(),
        ]);
    }

    public function storeForCurrentClient(Request $request): JsonResponse
    {
        $client = $request->user()->client()->first();

        if (! $client) {
            return response()->json([
                'message' => 'This account is not linked to a client profile. Contact reception to link it.',
            ], 422);
        }

        $data = $request->validate([
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'date_Debut' => ['required', 'date', 'after_or_equal:today'],
            'date_Arrive' => ['required', 'date', 'after:date_Debut'],
            'guests_count' => ['required', 'integer', 'min:1'],
            'services' => ['sometimes', 'array'],
            'services.*.id' => ['required', 'integer', 'exists:services,id'],
            'services.*.quantity' => ['sometimes', 'integer', 'min:1', 'max:99'],
        ]);

        $room = Rooms::with('roomType')->findOrFail($data['room_id']);
        $this->assertCapacity($room, (int) $data['guests_count']);
        $this->assertAvailable((int) $room->id, $data['date_Debut'], $data['date_Arrive']);

        $nights = $this->nights($data['date_Debut'], $data['date_Arrive']);

        $reservation = Reservations::create([
            'client_id' => $client->id,
            'room_id' => $room->id,
            'date_Debut' => $data['date_Debut'],
            'date_Arrive' => $data['date_Arrive'],
            'check_in' => null,
            'check_out' => null,
            'guests_count' => (int) $data['guests_count'],
            'nights' => $nights,
            'total_amount' => $this->total($room, $nights),
            'status' => 'pending',
        ]);

        $this->attachServices($reservation, $room, $data['services'] ?? []);

        return response()->json([
            'message' => 'Reservation request sent successfully.',
            'reservation' => $reservation->load('client.user', 'room.roomType', 'services'),
        ], 201);
    }

    public function index(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => Reservations::with(['client', 'room.roomType', 'services'])->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'date_Debut' => ['required', 'date'],
            'date_Arrive' => ['required', 'date', 'after:date_Debut'],
            'guests_count' => ['required', 'integer', 'min:1'],
            'nights' => ['sometimes', 'integer', 'min:1'],
            'total_amount' => ['sometimes', 'numeric', 'min:0'],
            'status' => ['sometimes', Rule::in(['pending', 'confirmed', 'checked_in', 'cancelled'])],
            'services' => ['sometimes', 'array'],
            'services.*.id' => ['required', 'integer', 'exists:services,id'],
            'services.*.quantity' => ['sometimes', 'integer', 'min:1', 'max:99'],
        ]);

        $room = Rooms::with('roomType')->findOrFail($data['room_id']);

        $this->assertCapacity($room, (int) $data['guests_count']);
        $this->assertAvailable((int) $data['room_id'], $data['date_Debut'], $data['date_Arrive']);

        $nights = (int) ($data['nights'] ?? $this->nights($data['date_Debut'], $data['date_Arrive']));
        $totalAmount = isset($data['total_amount']) ? (float) $data['total_amount'] : $this->total($room, $nights);
        $status = $data['status'] ?? 'pending';

        $reservation = Reservations::create([
            'client_id' => (int) $data['client_id'],
            'room_id' => (int) $data['room_id'],
            'date_Debut' => $data['date_Debut'],
            'date_Arrive' => $data['date_Arrive'],
            'check_in' => $status === 'checked_in' ? Carbon::today()->toDateString() : null,
            'check_out' => null,
            'guests_count' => (int) $data['guests_count'],
            'nights' => $nights,
            'total_amount' => $totalAmount,
            'status' => $status,
        ]);

        $room->update([
            'status' => 'occupied',
        ]);

        $this->attachServices($reservation, $room, $data['services'] ?? []);

        return response()->json([
            'message' => 'Reservation created successfully',
            'reservation' => $reservation->load('client', 'room.roomType', 'services'),
        ], 201);
    }

    public function show(string $id): JsonResponse
    {
        return response()->json(
            Reservations::with(['client', 'room.roomType', 'services', 'payments', 'factures'])->findOrFail($id)
        );
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $reservation = Reservations::findOrFail($id);
        $room = Rooms::where(['id' => $reservation->room_id]);

        $data = $request->validate([
            'client_id' => ['sometimes', 'integer', 'exists:clients,id'],
            'room_id' => ['sometimes', 'integer', 'exists:rooms,id'],
            'date_Debut' => ['sometimes', 'date'],
            'date_Arrive' => ['sometimes', 'date'],
            'check_in' => ['sometimes', 'date'],
            'check_out' => ['sometimes', 'date'],
            'guests_count' => ['sometimes', 'integer', 'min:1'],
            'nights' => ['sometimes', 'integer', 'min:1'],
            'total_amount' => ['sometimes', 'numeric', 'min:0'],
            'status' => ['sometimes', Rule::in(self::STATUSES)],
        ]);

        $plannedStart = $data['date_Debut'] ?? $reservation->date_Debut->toDateString();
        $plannedEnd = $data['date_Arrive'] ?? $reservation->date_Arrive->toDateString();

        if (Carbon::parse($plannedEnd)->lessThanOrEqualTo(Carbon::parse($plannedStart))) {
            $key = array_key_exists('date_Arrive', $data) ? 'date_Arrive' : 'date_Debut';

            throw ValidationException::withMessages([
                $key => ['The planned end date (date_Arrive) must be after the planned start date (date_Debut).'],
            ]);
        }

        $statusInput = $data['status'] ?? null;
        $actualCheckIn = $data['check_in'] ?? $reservation->check_in?->toDateString();
        $actualCheckOut = $data['check_out'] ?? $reservation->check_out?->toDateString();

        if ($statusInput === 'checked_in' && $actualCheckIn === null) {
            $actualCheckIn = Carbon::today()->toDateString();
            $room->update([
                'status' => 'occupied',
            ]);
        }

        if ($statusInput === 'checked_out' && $actualCheckOut === null) {
            $actualCheckOut = Carbon::today()->toDateString();
            $room->update([
                'status' => 'available',
            ]);
        }

        if (array_key_exists('check_in', $data) && $statusInput !== null && ! in_array($statusInput, ['checked_in', 'checked_out'], true)) {
            throw ValidationException::withMessages([
                'status' => ['A reservation with a check-in date must be checked_in or checked_out.'],
            ]);
        }

        if ($actualCheckOut !== null) {
            if ($actualCheckIn === null) {
                throw ValidationException::withMessages([
                    'check_in' => ['A check-in date is required before recording a check-out date.'],
                ]);
            }

            if (Carbon::parse($actualCheckOut)->lessThanOrEqualTo(Carbon::parse($actualCheckIn))) {
                $key = array_key_exists('check_out', $data) ? 'check_out' : 'status';

                throw ValidationException::withMessages([
                    $key => ['The check-out date must be after the check-in date.'],
                ]);
            }

            if ($statusInput !== null && $statusInput !== 'checked_out') {
                throw ValidationException::withMessages([
                    'status' => ['A reservation with a check-out date must have the checked_out status.'],
                ]);
            }

            $finalStatus = 'checked_out';
        } elseif (array_key_exists('check_in', $data) || $statusInput === 'checked_in') {
            $finalStatus = 'checked_in';
        } else {
            $finalStatus = $statusInput ?? $reservation->status;
        }

        $roomId = (int) ($data['room_id'] ?? $reservation->room_id);
        $guests = (int) ($data['guests_count'] ?? $reservation->guests_count);

        $room = Rooms::with('roomType')->findOrFail($roomId);

        $this->assertCapacity($room, $guests);

        if (in_array($finalStatus, self::BLOCKING_STATUSES, true)) {
            $this->assertAvailable($roomId, $plannedStart, $plannedEnd, $reservation->id);
        }

        $existingPlannedStart = $reservation->date_Debut->toDateString();
        $existingPlannedEnd = $reservation->date_Arrive->toDateString();
        $plannedChanged = $existingPlannedStart !== $plannedStart || $existingPlannedEnd !== $plannedEnd;
        $roomChanged = (int) $reservation->room_id !== $roomId;

        if ($actualCheckIn !== null && $actualCheckOut !== null) {
            $nights = $this->nights($actualCheckIn, $actualCheckOut);
            $totalAmount = isset($data['total_amount'])
                ? (float) $data['total_amount']
                : $this->total($room, $nights);
        } else {

            $nights = (int) ($data['nights'] ?? ($plannedChanged || $roomChanged ? $this->nights($plannedStart, $plannedEnd) : $reservation->nights));
            $totalAmount = isset($data['total_amount'])
                ? (float) $data['total_amount']
                : (($plannedChanged || $roomChanged) ? $this->total($room, $nights) : (float) $reservation->total_amount);
        }

        $reservation->update([
            'client_id' => (int) ($data['client_id'] ?? $reservation->client_id),
            'room_id' => $roomId,
            'date_Debut' => $plannedStart,
            'date_Arrive' => $plannedEnd,
            'check_in' => $actualCheckIn,
            'check_out' => $actualCheckOut,
            'guests_count' => $guests,
            'nights' => $nights,
            'total_amount' => $totalAmount,
            'status' => $finalStatus,
        ]);

        // Load client and room information.
        $reservation->load('client.user', 'room.roomType');

        // Get client's email.
        $email = $reservation->client?->user?->email;

        // Send email when reservation becomes confirmed.
        if (
            $oldStatus !== 'confirmed' &&
            $reservation->status === 'confirmed' &&
            $email
        ) {
            Mail::to($email)->send(
                new ReservationConfirmed($reservation)
            );
        }

        // Send email when reservation becomes checked out.
        if (
            $oldStatus !== 'checked_out' &&
            $reservation->status === 'checked_out' &&
            $email
        ) {
            Mail::to($email)->send(
                new CheckoutCompleted($reservation)
            );
        }

        return response()->json([
            'message' => 'Reservation updated successfully',
            'reservation' => $reservation->load('client', 'room.roomType', 'services'),
        ]);
    }

    public function destroy(string $id): JsonResponse
    {
        $reservation = Reservations::findOrFail($id);

        if (
            $reservation->payments()->exists() ||
            $reservation->factures()->exists()
        ) {
            return response()->json([
                'message' => 'This reservation has payments or invoices and cannot be deleted.',
            ], 409);
        }

        $reservation->delete();

        return response()->json([
            'message' => 'Reservation deleted successfully',
        ]);
    }

    private function assertCapacity(Rooms $room, int $guests): void
    {
        $capacity = $room->roomType?->capacity ?? 0;

        if ($guests > $capacity) {
            throw ValidationException::withMessages([
                'guests_count' => [
                    "This room type allows at most {$capacity} guests.",
                ],
            ]);
        }
    }

    private function assertAvailable(int $roomId, string $plannedStart, string $plannedEnd, ?int $ignoreId = null): void
    {
        $overlaps = Reservations::query()
            ->where('room_id', $roomId)
            ->whereIn('status', self::BLOCKING_STATUSES)
            ->where('date_Debut', '<', $plannedEnd)
            ->where('date_Arrive', '>', $plannedStart)
            ->when($ignoreId !== null, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists();

        if ($overlaps) {
            throw ValidationException::withMessages([
                'room_id' => [
                    'This room is already booked for the selected dates.',
                ],
            ]);
        }
    }

    private function attachServices(Reservations $reservation, Rooms $room, array $services): void
    {
        $roomTypeServices = $room->roomType?->services()->get()->keyBy('id') ?? collect();
        $includedIds = $roomTypeServices
            ->filter(fn ($service) => $service->pivot->type === 'included')
            ->keys()
            ->all();

        $quantities = [];

        foreach ($includedIds as $includedId) {
            $quantities[$includedId] = 1;
        }

        foreach ($services as $item) {
            $serviceId = (int) $item['id'];
            $quantity = max(1, (int) ($item['quantity'] ?? 1));

            if (in_array($serviceId, $includedIds, true)) {
                $quantities[$serviceId] = max($quantities[$serviceId] ?? 1, $quantity);
            } else {
                $quantities[$serviceId] = ($quantities[$serviceId] ?? 0) + $quantity;
            }
        }

        if (empty($quantities)) {
            return;
        }

        $serviceModels = Services::whereIn('id', array_keys($quantities))->get()->keyBy('id');

        foreach (array_keys($quantities) as $serviceId) {
            if (in_array($serviceId, $includedIds, true)) {
                continue;
            }

            $service = $serviceModels->get($serviceId);

            if (! $service || ! $service->is_active) {
                throw ValidationException::withMessages([
                    'services' => ['One of the selected services is not available.'],
                ]);
            }
        }

        foreach ($quantities as $serviceId => $quantity) {
            $link = $roomTypeServices->get($serviceId);
            $isIncluded = in_array($serviceId, $includedIds, true);
            $unitPrice = $link && ! $isIncluded
                ? (float) ($link->pivot->price ?? 0)
                : 0.0;
            $status = $isIncluded ? 'confirmed' : 'pending';

            $reservation->services()->attach($serviceId, [
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'total_price' => round($unitPrice * $quantity, 2),
                'status' => $status,
            ]);
        }
    }

    private function nights(string $start, string $end): int
    {
        return max(1, (int) Carbon::parse($start)->diffInDays(Carbon::parse($end)));
    }

    private function total(Rooms $room, int $nights): float
    {
        return round(
            $nights * (float) ($room->roomType?->base_price ?? 0),
            2
        );
    }
}
