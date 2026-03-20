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
        Schema::create('room_reservations', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('reservation_id');
            $table->bigInteger('room_id');
            $table->date('arrival_date');
            $table->date('departure_date');
            $table->string('meal_plan')->nullable();
            $table->decimal('totalprice', 10, 2);
            $table->timestamps();

            $table->foreign('reservation_id')->references('id')->on('reservations')->onDelete('cascade');
            $table->foreign('room_id')->references('id')->on('rooms')->onDelete('restrict');

            $table->index('reservation_id');
            $table->index('room_id');
            $table->index(['room_id', 'arrival_date', 'departure_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('room_reservations');
    }
};
