<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Mail\PaymentConfirmed;
use App\Models\Payments;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class PaymentsController extends Controller
{
    private const PAYMENT_METHODS = [
        'cash',
        'card',
        'bank_transfer',
        'online',
    ];

    private const PAYMENT_STATUSES = [
        'pending',
        'completed',
        'failed',
        'refunded',
    ];

    public function index(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => Payments::with('reservation.client')->get(),
        ]);
    }

    // Create a new payment
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'reservation_id' => [
                'required',
                'integer',
                'exists:reservations,id',
            ],
            'amount' => [
                'required',
                'numeric',
                'min:0.01',
            ],
            'payment_method' => [
                'required',
                Rule::in(self::PAYMENT_METHODS),
            ],
            'payment_date' => [
                'required',
                'date',
            ],
            'status' => [
                'sometimes',
                Rule::in(self::PAYMENT_STATUSES),
            ],
            'reference' => [
                'nullable',
                'string',
                'max:100',
                'unique:payments,reference',
            ],
        ]);

        $data['status'] = $data['status'] ?? 'completed';

        $payment = Payments::create($data);

        $payment->load('reservation.client.user');

        if ($payment->status === 'completed') {
            $email = $payment->reservation?->client?->user?->email;

            if ($email) {
                Mail::to($email)->send(
                    new PaymentConfirmed($payment)
                );
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Payment created successfully',
            'data' => $payment,
        ], 201);
    }

    // Show a payment
    public function show(string $id): JsonResponse
    {
        $payment = Payments::with(
            'reservation.client',
            'reservation.room.roomType'
        )->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $payment,
        ]);
    }

    // Update an existing payment
    public function update(Request $request, string $id): JsonResponse
    {
        $payment = Payments::findOrFail($id);

        $data = $request->validate([
            'reservation_id' => [
                'sometimes',
                'integer',
                'exists:reservations,id',
            ],
            'amount' => [
                'sometimes',
                'numeric',
                'min:0.01',
            ],
            'payment_method' => [
                'sometimes',
                Rule::in(self::PAYMENT_METHODS),
            ],
            'payment_date' => [
                'sometimes',
                'date',
            ],
            'status' => [
                'sometimes',
                Rule::in(self::PAYMENT_STATUSES),
            ],
            'reference' => [
                'sometimes',
                'nullable',
                'string',
                'max:100',
                Rule::unique('payments', 'reference')->ignore($payment->id),
            ],
        ]);

        $oldStatus = $payment->status;

        $payment->update($data);

        $payment->load('reservation.client.user');

        if (
            $oldStatus !== 'completed'
            && $payment->status === 'completed'
        ) {
            $email = $payment->reservation?->client?->user?->email;

            if ($email) {
                Mail::to($email)->send(
                    new PaymentConfirmed($payment)
                );
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Payment updated successfully',
            'data' => $payment,
        ]);
    }

    // Delete a payment
    public function destroy(string $id): JsonResponse
    {
        $payment = Payments::findOrFail($id);

        $payment->delete();

        return response()->json([
            'success' => true,
            'message' => 'Payment deleted successfully',
        ]);
    }
}
