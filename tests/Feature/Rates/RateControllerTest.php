<?php

namespace Tests\Feature\Rates;

use App\Models\Hotel;
use App\Models\Rate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RateControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $hotelManager;
    private User $hotelManagerOther;
    private Hotel $hotel;
    private Hotel $hotelOther;
    private Rate $rate;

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

        $this->rate = Rate::create([
            'hotel_id' => $this->hotel->id,
            'name' => 'High Season',
            'price' => 250.00,
            'active' => true,
        ]);
    }

    /**
     * Test listing rates with pagination
     */
    public function test_index_rates_with_pagination()
    {
        $response = $this->get('/api/rates');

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
     * Test listing rates by hotel
     */
    public function test_by_hotel_rates()
    {
        $response = $this->get("/api/rates/hotel/{$this->hotel->id}");

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success');
    }

    /**
     * Test showing a specific rate
     */
    public function test_show_rate()
    {
        $response = $this->get("/api/rates/{$this->rate->id}");

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.name', 'High Season');
    }

    /**
     * Test creating a rate - admin success
     */
    public function test_store_rate_success_as_admin()
    {
        $response = $this->actingAs($this->admin)
            ->post('/api/rates', [
                'hotel_id' => $this->hotel->id,
                'name' => 'Low Season',
                'price' => 150.00,
                'active' => true,
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.name', 'Low Season');

        $this->assertDatabaseHas('rates', ['name' => 'Low Season']);
    }

    /**
     * Test creating a rate for own hotel - hotel manager success
     */
    public function test_store_rate_success_as_hotel_manager_own_hotel()
    {
        $response = $this->actingAs($this->hotelManager)
            ->post('/api/rates', [
                'hotel_id' => $this->hotel->id,
                'name' => 'Manager Rate',
                'price' => 200.00,
                'active' => true,
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('status', 'success');

        $this->assertDatabaseHas('rates', ['name' => 'Manager Rate']);
    }

    /**
     * Test creating a rate for other hotel - hotel manager forbidden
     */
    public function test_store_rate_forbidden_as_hotel_manager_other_hotel()
    {
        $response = $this->actingAs($this->hotelManager)
            ->post('/api/rates', [
                'hotel_id' => $this->hotelOther->id,
                'name' => 'Other Rate',
                'price' => 200.00,
                'active' => true,
            ]);

        $response->assertStatus(403);
    }

    /**
     * Test creating a rate with validation error - price < 0.01
     */
    public function test_store_rate_validation_error_price()
    {
        $response = $this->actingAs($this->admin)
            ->post('/api/rates', [
                'hotel_id' => $this->hotel->id,
                'name' => 'Free Rate',
                'price' => 0,
                'active' => true,
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('status', 'fail');
    }

    /**
     * Test updating a rate - admin success
     */
    public function test_update_rate_success_as_admin()
    {
        $response = $this->actingAs($this->admin)
            ->put("/api/rates/{$this->rate->id}", [
                'hotel_id' => $this->hotel->id,
                'name' => 'Premium Season',
                'price' => 300.00,
                'active' => true,
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.name', 'Premium Season');

        $this->assertDatabaseHas('rates', [
            'id' => $this->rate->id,
            'name' => 'Premium Season',
        ]);
    }

    /**
     * Test updating a rate for own hotel - hotel manager success
     */
    public function test_update_rate_success_as_hotel_manager_own_hotel()
    {
        $response = $this->actingAs($this->hotelManager)
            ->put("/api/rates/{$this->rate->id}", [
                'hotel_id' => $this->hotel->id,
                'name' => 'Updated Rate',
                'price' => 280.00,
                'active' => true,
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success');
    }

    /**
     * Test updating a rate for other hotel - hotel manager forbidden
     */
    public function test_update_rate_forbidden_as_hotel_manager_other_hotel()
    {
        $response = $this->actingAs($this->hotelManagerOther)
            ->put("/api/rates/{$this->rate->id}", [
                'hotel_id' => $this->hotel->id,
                'name' => 'Updated',
                'price' => 300.00,
            ]);

        $response->assertStatus(403);
    }

    /**
     * Test deleting a rate (soft delete) - admin success
     */
    public function test_destroy_rate_success_as_admin()
    {
        $response = $this->actingAs($this->admin)
            ->delete("/api/rates/{$this->rate->id}");

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success');

        $this->assertDatabaseHas('rates', [
            'id' => $this->rate->id,
            'active' => false,
        ]);
    }

    /**
     * Test deleting a rate for own hotel - hotel manager success
     */
    public function test_destroy_rate_success_as_hotel_manager_own_hotel()
    {
        $response = $this->actingAs($this->hotelManager)
            ->delete("/api/rates/{$this->rate->id}");

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success');

        $this->assertDatabaseHas('rates', [
            'id' => $this->rate->id,
            'active' => false,
        ]);
    }

    /**
     * Test deleting a rate for other hotel - hotel manager forbidden
     */
    public function test_destroy_rate_forbidden_as_hotel_manager_other_hotel()
    {
        $response = $this->actingAs($this->hotelManagerOther)
            ->delete("/api/rates/{$this->rate->id}");

        $response->assertStatus(403);
    }

    /**
     * Test creating a rate - unauthenticated
     */
    public function test_store_rate_unauthenticated()
    {
        $response = $this->post('/api/rates', [
            'hotel_id' => $this->hotel->id,
            'name' => 'New Rate',
            'price' => 200.00,
        ]);

        $response->assertStatus(401);
    }
}
