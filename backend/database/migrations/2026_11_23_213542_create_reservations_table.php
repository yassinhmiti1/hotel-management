<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->date('date_Debut')->nullable()->default(null);
            $table->date('date_Arrive')->nullable()->default(null);
            $table->date('check_in')->nullable()->default(null);
            $table->date('check_out')->nullable()->default(null);
            $table->unsignedSmallInteger('guests_count');
            $table->unsignedSmallInteger('nights');
            $table->decimal('total_amount', 10, 2)->default(0);
            $table->enum('status', ['pending', 'confirmed', 'checked_in', 'checked_out', 'cancelled'])
                ->default('pending');
            $table->timestamps();

            $table->index(['room_id', 'date_Debut', 'date_Arrive', 'check_in', 'check_out'], 'reservations_room_dates_index');
            $table->index(['status', 'check_in']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
