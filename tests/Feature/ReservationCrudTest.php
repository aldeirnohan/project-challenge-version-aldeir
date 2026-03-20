<?php

namespace Tests\Feature;

use App\Enums\ReservationStatusEnum;
use App\Models\Customer;
use App\Models\Hotel;
use App\Models\Rate;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservationCrudTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $hotelManager;
    protected Hotel $hotel;
    protected Room $room;
    protected Rate $rate;

    protected function setUp(): void
    {
        parent::setUp();

        // Create admin user
        $this->admin = User::factory()->create(['role' => 'admin']);

        // Create hotel
        $this->hotel = Hotel::factory()->create(['is_active' => true]);

        // Create hotel manager
        $this->hotelManager = User::factory()->create([
            'role' => 'hotel_manager',
            'hotel_id' => $this->hotel->id,
        ]);

        // Create room for the hotel
        $this->room = Room::factory()->create([
            'hotel_id' => $this->hotel->id,
            'active' => true,
        ]);

        // Create rate for the hotel
        $this->rate = Rate::factory()->create([
            'hotel_id' => $this->hotel->id,
            'active' => true,
            'price' => 150.00,
        ]);
    }

    /**
     * Test create reservation with complete structure
     */
    public function test_create_reservation_with_complete_structure(): void
    {
        $payload = [
            'hotel_id' => $this->hotel->id,
            'currency' => 'BRL',
            'customer' => [
                'first_name' => 'João',
                'last_name' => 'Silva',
            ],
            'room_reservations' => [
                [
                    'room_id' => $this->room->id,
                    'arrival_date' => '2026-03-20',
                    'departure_date' => '2026-03-25',
                    'meal_plan' => 'full_board',
                    'room_guests' => [
                        [
                            'guest_type' => 'adult',
                            'guest_count' => 2,
                        ],
                    ],
                    'rates' => [$this->rate->id],
                ],
            ],
        ];

        $response = $this->actingAs($this->admin)->postJson('/api/reservations', $payload);

        $response->assertStatus(201);
        $response->assertJsonStructure([
            'status',
            'data' => [
                'id',
                'hotel_id',
                'customer_id',
                'currency',
                'currency_total',
                'status',
                'room_reservations' => [
                    '*' => [
                        'id',
                        'room_id',
                        'arrival_date',
                        'departure_date',
                        'totalprice',
                        'room_guests',
                        'reservation_prices',
                    ],
                ],
            ],
        ]);

        $this->assertDatabaseHas('reservations', [
            'hotel_id' => $this->hotel->id,
            'currency' => 'BRL',
        ]);

        $this->assertDatabaseHas('customers', [
            'first_name' => 'João',
            'last_name' => 'Silva',
        ]);
    }

    /**
     * Test get reservation details
     */
    public function test_get_reservation_details(): void
    {
        // Create a customer
        $customer = Customer::factory()->create();

        // Create a reservation
        $reservation = \App\Models\Reservation::factory()->create([
            'hotel_id' => $this->hotel->id,
            'customer_id' => $customer->id,
            'status' => ReservationStatusEnum::PENDING->value,
        ]);

        $response = $this->getJson("/api/reservations/{$reservation->id}");

        $response->assertStatus(200);
        $response->assertJsonPath('data.id', $reservation->id);
        $response->assertJsonPath('data.status', ReservationStatusEnum::PENDING->value);
    }

    /**
     * Test update reservation status
     */
    public function test_update_reservation_status(): void
    {
        $customer = Customer::factory()->create();
        $reservation = \App\Models\Reservation::factory()->create([
            'hotel_id' => $this->hotel->id,
            'customer_id' => $customer->id,
            'status' => ReservationStatusEnum::PENDING->value,
        ]);

        $response = $this->actingAs($this->admin)->putJson(
            "/api/reservations/{$reservation->id}",
            ['status' => ReservationStatusEnum::CONFIRMED->value]
        );

        $response->assertStatus(200);
        $response->assertJsonPath('data.status', ReservationStatusEnum::CONFIRMED->value);

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'status' => ReservationStatusEnum::CONFIRMED->value,
        ]);
    }

    /**
     * Test invalid status transition
     */
    public function test_invalid_status_transition(): void
    {
        $customer = Customer::factory()->create();
        $reservation = \App\Models\Reservation::factory()->create([
            'hotel_id' => $this->hotel->id,
            'customer_id' => $customer->id,
            'status' => ReservationStatusEnum::COMPLETED->value,
        ]);

        $response = $this->actingAs($this->admin)->putJson(
            "/api/reservations/{$reservation->id}",
            ['status' => ReservationStatusEnum::PENDING->value]
        );

        $response->assertStatus(422);
    }

    /**
     * Test soft delete reservation
     */
    public function test_soft_delete_reservation(): void
    {
        $customer = Customer::factory()->create();
        $reservation = \App\Models\Reservation::factory()->create([
            'hotel_id' => $this->hotel->id,
            'customer_id' => $customer->id,
        ]);

        $response = $this->actingAs($this->admin)->deleteJson("/api/reservations/{$reservation->id}");

        $response->assertStatus(200);

        // Check soft delete (deleted_at is set)
        $this->assertSoftDeleted('reservations', ['id' => $reservation->id]);
    }

    /**
     * Test authorization - only admin or hotel manager can create
     */
    public function test_unauthorized_user_cannot_create_reservation(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $payload = [
            'hotel_id' => $this->hotel->id,
            'currency' => 'BRL',
            'customer' => [
                'first_name' => 'Test',
                'last_name' => 'User',
            ],
            'room_reservations' => [
                [
                    'room_id' => $this->room->id,
                    'arrival_date' => '2026-03-20',
                    'departure_date' => '2026-03-25',
                    'room_guests' => [
                        ['guest_type' => 'adult', 'guest_count' => 1],
                    ],
                    'rates' => [$this->rate->id],
                ],
            ],
        ];

        $response = $this->actingAs($user)->postJson('/api/reservations', $payload);

        $response->assertStatus(403);
    }

    /**
     * Test hotel manager can only create in their hotel
     */
    public function test_hotel_manager_cannot_create_in_different_hotel(): void
    {
        $otherHotel = Hotel::factory()->create();

        $payload = [
            'hotel_id' => $otherHotel->id,
            'currency' => 'BRL',
            'customer' => [
                'first_name' => 'Test',
                'last_name' => 'User',
            ],
            'room_reservations' => [
                [
                    'room_id' => $this->room->id,
                    'arrival_date' => '2026-03-20',
                    'departure_date' => '2026-03-25',
                    'room_guests' => [
                        ['guest_type' => 'adult', 'guest_count' => 1],
                    ],
                    'rates' => [$this->rate->id],
                ],
            ],
        ];

        $response = $this->actingAs($this->hotelManager)->postJson('/api/reservations', $payload);

        $response->assertStatus(403);
    }

    /**
     * Test validation errors
     */
    public function test_validation_errors_on_invalid_payload(): void
    {
        $payload = [
            'hotel_id' => 99999, // Invalid hotel
            'currency' => 'BRL',
            'customer' => [
                'first_name' => '', // Required
                'last_name' => 'Silva',
            ],
            'room_reservations' => [], // Empty array, but required
        ];

        $response = $this->actingAs($this->admin)->postJson('/api/reservations', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors([
            'hotel_id',
            'customer.first_name',
            'room_reservations',
        ]);
    }

    /**
     * Test list reservations with pagination
     */
    public function test_list_reservations_with_pagination(): void
    {
        $customer = Customer::factory()->create();

        // Create 20 reservations
        for ($i = 0; $i < 20; $i++) {
            \App\Models\Reservation::factory()->create([
                'hotel_id' => $this->hotel->id,
                'customer_id' => $customer->id,
            ]);
        }

        $response = $this->getJson('/api/reservations?page=1&per_page=10');

        $response->assertStatus(200);
        $response->assertJsonCount(10, 'data');
        $response->assertJsonPath('pagination.total', 20);
        $response->assertJsonPath('pagination.per_page', 10);
        $response->assertJsonPath('pagination.current_page', 1);
        $response->assertJsonPath('pagination.last_page', 2);
    }

    /**
     * Test filter reservations by hotel
     */
    public function test_filter_reservations_by_hotel(): void
    {
        $customer = Customer::factory()->create();

        // Create reservations for this hotel
        for ($i = 0; $i < 5; $i++) {
            \App\Models\Reservation::factory()->create([
                'hotel_id' => $this->hotel->id,
                'customer_id' => $customer->id,
            ]);
        }

        // Create reservation for another hotel
        $otherHotel = Hotel::factory()->create();
        \App\Models\Reservation::factory()->create([
            'hotel_id' => $otherHotel->id,
            'customer_id' => $customer->id,
        ]);

        $response = $this->getJson("/api/reservations/hotel/{$this->hotel->id}");

        $response->assertStatus(200);
        $response->assertJsonCount(5, 'data');
    }
}
