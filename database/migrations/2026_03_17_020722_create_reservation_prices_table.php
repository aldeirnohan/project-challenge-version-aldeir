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
        Schema::create('reservation_prices', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('room_reservation_id');
            $table->bigInteger('rate_id');
            $table->date('date');
            $table->decimal('price', 10, 2);
            $table->timestamps();

            $table->foreign('room_reservation_id')->references('id')->on('room_reservations')->onDelete('cascade');
            $table->foreign('rate_id')->references('id')->on('rates')->onDelete('restrict');

            $table->index('room_reservation_id');
            $table->index('rate_id');
            $table->index('date');
            $table->index(['room_reservation_id', 'date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reservation_prices');
    }
};
