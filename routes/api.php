<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\API\HotelController;
use App\Http\Controllers\API\RoomController;
use App\Http\Controllers\API\RateController;
use App\Http\Controllers\API\ReservationController;
use App\Http\Controllers\API\ImportController;
use App\Http\Controllers\API\UserController;
use Illuminate\Support\Facades\Route;

Route::controller(AuthController::class)->prefix('auth')->group(function () {
    Route::post('/register', 'register');
    Route::post('/login', 'login');
    Route::get('/me', 'me')->middleware('auth:sanctum');
    Route::delete('/logout', 'logout')->middleware('auth:sanctum');
});

Route::controller(UserController::class)->prefix('users')->middleware('auth:sanctum')->group(function () {
    Route::get('/', 'index');
    Route::get('/profile', 'profile');
});

// Hotels routes - RESTful with CRUD
Route::controller(HotelController::class)->prefix('hotels')->group(function () {
    Route::get('/', 'index');                           // GET /api/hotels - List all
    Route::post('/', 'store');                          // POST /api/hotels - Create
    Route::get('/{id}', 'show');                        // GET /api/hotels/{id} - Show
    Route::put('/{id}', 'update');                      // PUT /api/hotels/{id} - Update
    Route::delete('/{id}', 'destroy');                  // DELETE /api/hotels/{id} - Delete
});

// Rooms routes - RESTful with CRUD
Route::controller(RoomController::class)->prefix('rooms')->group(function () {
    Route::get('/', 'index');                           // GET /api/rooms - List all
    Route::post('/', 'store');                          // POST /api/rooms - Create
    Route::get('/{id}', 'show');                        // GET /api/rooms/{id} - Show
    Route::put('/{id}', 'update');                      // PUT /api/rooms/{id} - Update
    Route::delete('/{id}', 'destroy');                  // DELETE /api/rooms/{id} - Delete
    Route::get('/hotel/{hotelId}', 'byHotel');         // GET /api/rooms/hotel/{hotelId} - By hotel
});

// Extra route for getting rooms by hotel (alternative nested route)
Route::get('/hotels/{hotelId}/rooms', [RoomController::class, 'byHotel'])->name('rooms.by-hotel');

// Rates routes - RESTful with CRUD
Route::controller(RateController::class)->prefix('rates')->group(function () {
    Route::get('/', 'index');                           // GET /api/rates - List all
    Route::post('/', 'store');                          // POST /api/rates - Create
    Route::get('/{id}', 'show');                        // GET /api/rates/{id} - Show
    Route::put('/{id}', 'update');                      // PUT /api/rates/{id} - Update
    Route::delete('/{id}', 'destroy');                  // DELETE /api/rates/{id} - Delete
    Route::get('/hotel/{hotelId}', 'byHotel');         // GET /api/rates/hotel/{hotelId} - By hotel
});

// Extra route for getting rates by hotel (alternative nested route)
Route::get('/hotels/{hotelId}/rates', [RateController::class, 'byHotel'])->name('rates.by-hotel');

// Extra routes for reservations nested under hotels
Route::post('/hotels/{hotelId}/reservations', [ReservationController::class, 'store'])->middleware('auth:sanctum');
Route::patch('/hotels/{hotelId}/reservations/{id}/status', [ReservationController::class, 'update'])->middleware('auth:sanctum');

// Reservations routes - Complete CRUD
Route::controller(ReservationController::class)->prefix('reservations')->group(function () {
    Route::get('/', 'index');                           // GET /api/reservations - List all
    Route::post('/', 'store');                          // POST /api/reservations - Create
    Route::get('/{id}', 'show');                        // GET /api/reservations/{id} - Show
    Route::put('/{id}', 'update');                      // PUT /api/reservations/{id} - Update
    Route::delete('/{id}', 'destroy');                  // DELETE /api/reservations/{id} - Delete
    Route::get('/hotel/{hotelId}', 'byHotel');         // GET /api/reservations/hotel/{hotelId} - By hotel
});

// Import routes - XML file upload (admin only, async via queue)
Route::controller(ImportController::class)->prefix('import')->middleware('auth:sanctum')->group(function () {
    Route::post('/hotels', 'importHotels');             // POST /api/import/hotels - Import hotels XML
    Route::post('/rooms', 'importRooms');               // POST /api/import/rooms - Import rooms XML
    Route::post('/rates', 'importRates');               // POST /api/import/rates - Import rates XML
    Route::post('/reservations', 'importReservations'); // POST /api/import/reservations - Import reservations XML
    Route::get('/status/{correlationId}', 'status');    // GET /api/import/status/{id} - Check import status
});

