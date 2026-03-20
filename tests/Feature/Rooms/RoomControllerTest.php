<?php

namespace Tests\Feature\Rooms;

use App\Models\Hotel;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoomControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $hotelManager;
    private User $hotelManagerOther;
    private Hotel $hotel;
    private Hotel $hotelOther;
    private Room $room;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@test.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $this->hotel = Hotel::create([
            'name' => 'Test Hotel',
            'is_active' => true,
        ]);

        $this->hotelOther = Hotel::create([
            'name' => 'Other Hotel',
            'is_active' => true,
        ]);

        $this->hotelManager = User::create([
            'name' => 'Hotel Manager',
            'email' => 'manager@test.com',
            'password' => bcrypt('password'),
            'role' => 'hotel_manager',
            'hotel_id' => $this->hotel->id,
        ]);

        $this->hotelManagerOther = User::create([
            'name' => 'Other Manager',
            'email' => 'other@test.com',
            'password' => bcrypt('password'),
            'role' => 'hotel_manager',
            'hotel_id' => $this->hotelOther->id,
        ]);

        $this->room = Room::create([
            'hotel_id' => $this->hotel->id,
            'name' => 'Suite Room',
            'inventory_count' => 5,
            'active' => true,
        ]);
    }

    /**
     * Test listing rooms with pagination
     */
    public function test_index_rooms_with_pagination()
    {
        $response = $this->get('/api/rooms');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data',
                'pagination' => [
                    'total',
                    'per_page',
                    'current_page',
                    'last_page',
                ],
            ]);
    }

    /**
     * Test listing rooms by hotel
     */
    public function test_by_hotel_rooms()
    {
        $response = $this->get("/api/rooms/hotel/{$this->hotel->id}");

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success');
    }

    /**
     * Test showing a specific room
     */
    public function test_show_room()
    {
        $response = $this->get("/api/rooms/{$this->room->id}");

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.name', 'Suite Room');
    }

    /**
     * Test creating a room - admin success
     */
    public function test_store_room_success_as_admin()
    {
        $response = $this->actingAs($this->admin)
            ->post('/api/rooms', [
                'hotel_id' => $this->hotel->id,
                'name' => 'New Suite',
                'inventory_count' => 3,
                'active' => true,
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.name', 'New Suite');

        $this->assertDatabaseHas('rooms', ['name' => 'New Suite']);
    }

    /**
     * Test creating a room for your own hotel - hotel manager success
     */
    public function test_store_room_success_as_hotel_manager_own_hotel()
    {
        $response = $this->actingAs($this->hotelManager)
            ->post('/api/rooms', [
                'hotel_id' => $this->hotel->id,
                'name' => 'Manager Suite',
                'inventory_count' => 3,
                'active' => true,
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('status', 'success');

        $this->assertDatabaseHas('rooms', ['name' => 'Manager Suite']);
    }

    /**
     * Test creating a room for other hotel - hotel manager forbidden
     */
    public function test_store_room_forbidden_as_hotel_manager_other_hotel()
    {
        $response = $this->actingAs($this->hotelManager)
            ->post('/api/rooms', [
                'hotel_id' => $this->hotelOther->id,
                'name' => 'Other Hotel Suite',
                'inventory_count' => 3,
                'active' => true,
            ]);

        $response->assertStatus(403);
    }

    /**
     * Test creating a room with validation error - inventory < 1
     */
    public function test_store_room_validation_error_inventory()
    {
        $response = $this->actingAs($this->admin)
            ->post('/api/rooms', [
                'hotel_id' => $this->hotel->id,
                'name' => 'New Suite',
                'inventory_count' => 0,
                'active' => true,
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('status', 'fail');
    }

    /**
     * Test updating a room - admin success
     */
    public function test_update_room_success_as_admin()
    {
        $response = $this->actingAs($this->admin)
            ->put("/api/rooms/{$this->room->id}", [
                'hotel_id' => $this->hotel->id,
                'name' => 'Updated Suite',
                'inventory_count' => 10,
                'active' => false,
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.name', 'Updated Suite');

        $this->assertDatabaseHas('rooms', [
            'id' => $this->room->id,
            'name' => 'Updated Suite',
            'active' => false,
        ]);
    }

    /**
     * Test updating a room for own hotel - hotel manager success
     */
    public function test_update_room_success_as_hotel_manager_own_hotel()
    {
        $response = $this->actingAs($this->hotelManager)
            ->put("/api/rooms/{$this->room->id}", [
                'hotel_id' => $this->hotel->id,
                'name' => 'Manager Updated',
                'inventory_count' => 7,
                'active' => true,
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success');
    }

    /**
     * Test updating a room for other hotel - hotel manager forbidden
     */
    public function test_update_room_forbidden_as_hotel_manager_other_hotel()
    {
        $response = $this->actingAs($this->hotelManagerOther)
            ->put("/api/rooms/{$this->room->id}", [
                'hotel_id' => $this->hotel->id,
                'name' => 'Updated',
                'inventory_count' => 5,
            ]);

        $response->assertStatus(403);
    }

    /**
     * Test deleting a room (soft delete) - admin success
     */
    public function test_destroy_room_success_as_admin()
    {
        $response = $this->actingAs($this->admin)
            ->delete("/api/rooms/{$this->room->id}");

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success');

        $this->assertDatabaseHas('rooms', [
            'id' => $this->room->id,
            'active' => false,
        ]);
    }

    /**
     * Test deleting a room for own hotel - hotel manager success
     */
    public function test_destroy_room_success_as_hotel_manager_own_hotel()
    {
        $response = $this->actingAs($this->hotelManager)
            ->delete("/api/rooms/{$this->room->id}");

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success');

        $this->assertDatabaseHas('rooms', [
            'id' => $this->room->id,
            'active' => false,
        ]);
    }

    /**
     * Test deleting a room for other hotel - hotel manager forbidden
     */
    public function test_destroy_room_forbidden_as_hotel_manager_other_hotel()
    {
        $response = $this->actingAs($this->hotelManagerOther)
            ->delete("/api/rooms/{$this->room->id}");

        $response->assertStatus(403);
    }

    /**
     * Test creating a room - unauthenticated
     */
    public function test_store_room_unauthenticated()
    {
        $response = $this->post('/api/rooms', [
            'hotel_id' => $this->hotel->id,
            'name' => 'New Suite',
            'inventory_count' => 3,
        ]);

        $response->assertStatus(401);
    }
}
