<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Services extends Model
{
    protected $fillable = [
        'name',
        'description',
        'category',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function roomTypes(): BelongsToMany
    {
        return $this->belongsToMany(RoomTypes::class, 'room_type_services', 'service_id', 'room_type_id')
            ->withPivot('type', 'price')
            ->withTimestamps();
    }

    public function reservations(): BelongsToMany
    {
        return $this->belongsToMany(Reservations::class, 'reservation_services', 'service_id', 'reservation_id')
            ->withPivot('id', 'quantity', 'unit_price', 'total_price', 'status')
            ->withTimestamps();
    }
}
