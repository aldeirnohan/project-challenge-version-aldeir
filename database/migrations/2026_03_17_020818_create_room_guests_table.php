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
        Schema::create('room_guests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('room_reservation_id');
            $table->string('guest_type');
            $table->integer('guest_count');
            $table->timestamps();

            $table->foreign('room_reservation_id')->references('id')->on('room_reservations')->onDelete('cascade');

            $table->index('room_reservation_id');
            $table->unique(['room_reservation_id', 'guest_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('room_guests');
    }
};
