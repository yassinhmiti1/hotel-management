<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Services;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ServicesController extends Controller
{
    private const CATEGORIES = ['service', 'game'];

    public function index(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => Services::with('roomTypes')->orderBy('id')->get(),
        ]);
    }

    public function show(string $id): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => Services::with('roomTypes')->findOrFail($id),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:services,name'],
            'description' => ['nullable', 'string'],
            'category' => ['sometimes', Rule::in(self::CATEGORIES)],
            'is_active' => ['sometimes', 'boolean'],
            'room_types' => ['sometimes', 'array'],
            'room_types.*.id' => ['required', 'integer', 'exists:room_types,id'],
            'room_types.*.type' => ['required', Rule::in(['included', 'optional'])],
            'room_types.*.price' => ['nullable', 'numeric', 'min:0'],
        ]);

        $hasRoomTypes = array_key_exists('room_types', $data);
        $roomTypes = $data['room_types'] ?? [];
        unset($data['room_types']);

        $data['description'] = $data['description'] ?? '';
        $data['category'] = $data['category'] ?? 'service';

        $service = Services::create($data);

        if ($hasRoomTypes) {
            $this->syncRoomTypes($service, $roomTypes);
        }

        return response()->json([
            'message' => 'Service created successfully',
            'service' => $service->load('roomTypes'),
        ], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $service = Services::findOrFail($id);

        $data = $request->validate([
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('services', 'name')->ignore($service->id),
            ],
            'description' => ['sometimes', 'nullable', 'string'],
            'category' => ['sometimes', Rule::in(self::CATEGORIES)],
            'is_active' => ['sometimes', 'boolean'],
            'room_types' => ['sometimes', 'array'],
            'room_types.*.id' => ['required', 'integer', 'exists:room_types,id'],
            'room_types.*.type' => ['required', Rule::in(['included', 'optional'])],
            'room_types.*.price' => ['nullable', 'numeric', 'min:0'],
        ]);

        $hasRoomTypes = array_key_exists('room_types', $data);
        $roomTypes = $data['room_types'] ?? [];
        unset($data['room_types']);

        if (array_key_exists('description', $data) && $data['description'] === null) {
            $data['description'] = '';
        }

        $service->update($data);

        if ($hasRoomTypes) {
            $this->syncRoomTypes($service, $roomTypes);
        }

        return response()->json([
            'message' => 'Service updated successfully',
            'service' => $service->load('roomTypes'),
        ]);
    }

    public function destroy(string $id): JsonResponse
    {
        $service = Services::findOrFail($id);
        $service->delete();

        return response()->json(['message' => 'Service deleted successfully']);
    }

    private function syncRoomTypes(Services $service, array $roomTypes): void
    {
        $sync = [];

        foreach ($roomTypes as $link) {
            $sync[$link['id']] = [
                'type' => $link['type'],
                'price' => $link['type'] === 'included' ? null : ($link['price'] ?? null),
            ];
        }

        $service->roomTypes()->sync($sync);
    }
}
