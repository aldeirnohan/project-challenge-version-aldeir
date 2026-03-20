<?php

namespace Tests\Feature\Hotels;

use App\Models\Hotel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HotelControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $hotelManager;
    private Hotel $hotel;

    protected function setUp(): void
    {
        parent::setUp();

        // Create users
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

        $this->hotelManager = User::create([
            'name' => 'Hotel Manager',
            'email' => 'manager@test.com',
            'password' => bcrypt('password'),
            'role' => 'hotel_manager',
            'hotel_id' => $this->hotel->id,
        ]);
    }

    /**
     * Test listing hotels with pagination
     */
    public function test_index_hotels_with_pagination()
    {
        $response = $this->get('/api/hotels');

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
     * Test filtering hotels by search
     */
    public function test_index_hotels_with_search_filter()
    {
        $response = $this->get('/api/hotels?search=Test');

        $response->assertStatus(200);
    }

    /**
     * Test filtering hotels by status
     */
    public function test_index_hotels_with_status_filter()
    {
        $response = $this->get('/api/hotels?status=true');

        $response->assertStatus(200);
    }

    /**
     * Test showing a specific hotel
     */
    public function test_show_hotel()
    {
        $response = $this->get("/api/hotels/{$this->hotel->id}");

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.name', 'Test Hotel');
    }

    /**
     * Test showing a non-existent hotel
     */
    public function test_show_hotel_not_found()
    {
        $response = $this->get('/api/hotels/99999');

        $response->assertStatus(404)
            ->assertJsonPath('status', 'fail');
    }

    /**
     * Test creating a hotel - admin success
     */
    public function test_store_hotel_success_as_admin()
    {
        $response = $this->actingAs($this->admin)
            ->post('/api/hotels', [
                'name' => 'New Hotel',
                'is_active' => true,
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.name', 'New Hotel');

        $this->assertDatabaseHas('hotels', ['name' => 'New Hotel']);
    }

    /**
     * Test creating a hotel - non-admin forbidden
     */
    public function test_store_hotel_forbidden_as_hotel_manager()
    {
        $response = $this->actingAs($this->hotelManager)
            ->post('/api/hotels', [
                'name' => 'New Hotel',
                'is_active' => true,
            ]);

        $response->assertStatus(403);
    }

    /**
     * Test creating a hotel - unauthenticated
     */
    public function test_store_hotel_unauthenticated()
    {
        $response = $this->post('/api/hotels', [
            'name' => 'New Hotel',
            'is_active' => true,
        ]);

        $response->assertStatus(401);
    }

    /**
     * Test creating a hotel with validation error - duplicate name
     */
    public function test_store_hotel_validation_error_duplicate_name()
    {
        $response = $this->actingAs($this->admin)
            ->post('/api/hotels', [
                'name' => $this->hotel->name,
                'is_active' => true,
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('status', 'fail');
    }

    /**
     * Test updating a hotel - admin success
     */
    public function test_update_hotel_success_as_admin()
    {
        $response = $this->actingAs($this->admin)
            ->put("/api/hotels/{$this->hotel->id}", [
                'name' => 'Updated Hotel',
                'is_active' => false,
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.name', 'Updated Hotel')
            ->assertJsonPath('data.is_active', false);

        $this->assertDatabaseHas('hotels', [
            'id' => $this->hotel->id,
            'name' => 'Updated Hotel',
            'is_active' => false,
        ]);
    }

    /**
     * Test updating a hotel - non-admin forbidden
     */
    public function test_update_hotel_forbidden_as_hotel_manager()
    {
        $response = $this->actingAs($this->hotelManager)
            ->put("/api/hotels/{$this->hotel->id}", [
                'name' => 'Updated Hotel',
            ]);

        $response->assertStatus(403);
    }

    /**
     * Test updating a non-existent hotel
     */
    public function test_update_hotel_not_found()
    {
        $response = $this->actingAs($this->admin)
            ->put('/api/hotels/99999', [
                'name' => 'Updated Hotel',
            ]);

        $response->assertStatus(404);
    }

    /**
     * Test deleting a hotel (soft delete) - admin success
     */
    public function test_destroy_hotel_success_as_admin()
    {
        $response = $this->actingAs($this->admin)
            ->delete("/api/hotels/{$this->hotel->id}");

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success');

        $this->assertDatabaseHas('hotels', [
            'id' => $this->hotel->id,
            'is_active' => false,
        ]);
    }

    /**
     * Test deleting a hotel - non-admin forbidden
     */
    public function test_destroy_hotel_forbidden_as_hotel_manager()
    {
        $response = $this->actingAs($this->hotelManager)
            ->delete("/api/hotels/{$this->hotel->id}");

        $response->assertStatus(403);
    }

    /**
     * Test deleting a non-existent hotel
     */
    public function test_destroy_hotel_not_found()
    {
        $response = $this->actingAs($this->admin)
            ->delete('/api/hotels/99999');

        $response->assertStatus(404);
    }
}
