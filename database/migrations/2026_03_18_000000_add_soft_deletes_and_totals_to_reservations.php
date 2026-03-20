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
        Schema::table('reservations', function (Blueprint $table) {
            $table->softDeletes();
            $table->decimal('currency_total', 12, 2)->default(0)->after('status');
        });

        Schema::table('room_reservations', function (Blueprint $table) {
            $table->softDeletes();
        });

        Schema::table('reservation_prices', function (Blueprint $table) {
            $table->softDeletes();
        });

        Schema::table('room_guests', function (Blueprint $table) {
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn('currency_total');
        });

        Schema::table('room_reservations', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });

        Schema::table('reservation_prices', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });

        Schema::table('room_guests', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};
