<?php

namespace Tests\Unit\Services\Import;

use App\Enums\ImportStatusEnum;
use App\Enums\ImportTypeEnum;
use App\Models\Hotel;
use App\Models\ImportLog;
use App\Models\Rate;
use App\Models\Room;
use App\Models\User;
use App\Services\Import\ReservationImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservationImportServiceTest extends TestCase
{
    use RefreshDatabase;

    private ReservationImportService $service;
    private ImportLog $importLog;
    private Hotel $hotel;
    private Room $room;
    private Rate $rate;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new ReservationImportService();

        $user = User::factory()->create(['role' => 'admin']);
        $this->hotel = Hotel::forceCreate(['id' => 1375988, 'name' => 'Test Hotel', 'is_active' => true]);
        $this->room = Room::forceCreate([
            'id' => 137598802,
            'hotel_id' => $this->hotel->id,
            'name' => 'Deluxe Double Room',
            'inventory_count' => 15,
            'active' => true,
        ]);
        $this->rate = Rate::forceCreate([
            'id' => 5333849,
            'hotel_id' => $this->hotel->id,
            'name' => 'Standard Rate',
            'price' => 150.00,
            'active' => true,
        ]);

        $this->importLog = ImportLog::create([
            'user_id' => $user->id,
            'type' => ImportTypeEnum::RESERVATIONS,
            'status' => ImportStatusEnum::PROCESSING,
            'original_filename' => 'reservations.xml',
            'correlation_id' => 'test-reservations-correlation',
        ]);
    }

    public function test_import_creates_reservation_with_full_structure(): void
    {
        $xml = '<reservations>
            <reservation>
                <customer>
                    <first_name>Bruno</first_name>
                    <last_name>Nascimento</last_name>
                </customer>
                <date>2026-03-16</date>
                <id>3820212524</id>
                <hotel_id>' . $this->hotel->id . '</hotel_id>
                <room>
                    <arrival_date>2026-04-10</arrival_date>
                    <currencycode>BRL</currencycode>
                    <departure_date>2026-04-12</departure_date>
                    <guest_counts>
                        <guest_count count="2" type="adult"></guest_count>
                    </guest_counts>
                    <id>' . $this->room->id . '</id>
                    <meal_plan>Breakfast included.</meal_plan>
                    <price date="2026-04-10" rate_id="' . $this->rate->id . '">150.00</price>
                    <price date="2026-04-11" rate_id="' . $this->rate->id . '">150.00</price>
                    <roomreservation_id>3641632087</roomreservation_id>
                    <totalprice>300.00</totalprice>
                </room>
                <time>09:15:00</time>
            </reservation>
        </reservations>';

        $result = $this->service->import($xml, $this->importLog);

        $this->assertEquals(1, $result['imported']);
        $this->assertEquals(0, $result['updated']);

        // Reservation created
        $this->assertDatabaseHas('reservations', [
            'id' => 3820212524,
            'hotel_id' => $this->hotel->id,
            'currency' => 'BRL',
        ]);

        // Customer created
        $this->assertDatabaseHas('customers', [
            'first_name' => 'Bruno',
            'last_name' => 'Nascimento',
        ]);

        // RoomReservation created
        $this->assertDatabaseHas('room_reservations', [
            'room_id' => $this->room->id,
            'meal_plan' => 'Breakfast included.',
        ]);

        // RoomGuest created
        $this->assertDatabaseHas('room_guests', [
            'guest_type' => 'adult',
            'guest_count' => 2,
        ]);

        // ReservationPrices created
        $this->assertDatabaseHas('reservation_prices', [
            'rate_id' => $this->rate->id,
            'price' => '150.00',
        ]);
    }

    public function test_import_updates_existing_reservation(): void
    {
        // First import
        $xml = '<reservations>
            <reservation>
                <customer><first_name>João</first_name><last_name>Silva</last_name></customer>
                <id>9999</id>
                <hotel_id>' . $this->hotel->id . '</hotel_id>
                <room>
                    <arrival_date>2026-05-01</arrival_date>
                    <currencycode>BRL</currencycode>
                    <departure_date>2026-05-03</departure_date>
                    <guest_counts><guest_count count="1" type="adult"></guest_count></guest_counts>
                    <id>' . $this->room->id . '</id>
                    <meal_plan>No meals.</meal_plan>
                    <price date="2026-05-01" rate_id="' . $this->rate->id . '">100.00</price>
                    <roomreservation_id>111</roomreservation_id>
                    <totalprice>100.00</totalprice>
                </room>
            </reservation>
        </reservations>';

        $this->service->import($xml, $this->importLog);

        // Second import (update)
        $importLog2 = ImportLog::create([
            'user_id' => $this->importLog->user_id,
            'type' => ImportTypeEnum::RESERVATIONS,
            'status' => ImportStatusEnum::PROCESSING,
            'original_filename' => 'reservations_v2.xml',
            'correlation_id' => 'test-update-correlation',
        ]);

        $result = $this->service->import($xml, $importLog2);

        $this->assertEquals(1, $result['updated']);
    }

    public function test_import_auto_creates_missing_hotel(): void
    {
        $xml = '<reservations>
            <reservation>
                <customer><first_name>Maria</first_name><last_name>Santos</last_name></customer>
                <id>8888</id>
                <hotel_id>777777</hotel_id>
                <room>
                    <arrival_date>2026-06-01</arrival_date>
                    <currencycode>BRL</currencycode>
                    <departure_date>2026-06-02</departure_date>
                    <guest_counts><guest_count count="1" type="adult"></guest_count></guest_counts>
                    <id>555555</id>
                    <meal_plan>No meals.</meal_plan>
                    <price date="2026-06-01" rate_id="444444">200.00</price>
                    <roomreservation_id>222</roomreservation_id>
                    <totalprice>200.00</totalprice>
                </room>
            </reservation>
        </reservations>';

        $result = $this->service->import($xml, $this->importLog);

        $this->assertEquals(1, $result['imported']);
        $this->assertDatabaseHas('hotels', ['id' => 777777]);
        $this->assertDatabaseHas('rooms', ['id' => 555555, 'hotel_id' => 777777]);
        $this->assertDatabaseHas('rates', ['id' => 444444, 'hotel_id' => 777777]);
    }

    public function test_import_skips_reservation_without_customer(): void
    {
        $xml = '<reservations>
            <reservation>
                <customer><first_name></first_name><last_name></last_name></customer>
                <id>7777</id>
                <hotel_id>' . $this->hotel->id . '</hotel_id>
                <room>
                    <arrival_date>2026-07-01</arrival_date>
                    <currencycode>BRL</currencycode>
                    <departure_date>2026-07-02</departure_date>
                    <id>' . $this->room->id . '</id>
                    <totalprice>100.00</totalprice>
                </room>
            </reservation>
        </reservations>';

        $result = $this->service->import($xml, $this->importLog);

        $this->assertEquals(0, $result['imported']);
        $this->assertNotEmpty($result['errors']);
    }

    public function test_import_multiple_reservations(): void
    {
        $xml = '<reservations>
            <reservation>
                <customer><first_name>Ana</first_name><last_name>Costa</last_name></customer>
                <id>1001</id>
                <hotel_id>' . $this->hotel->id . '</hotel_id>
                <room>
                    <arrival_date>2026-08-01</arrival_date>
                    <currencycode>BRL</currencycode>
                    <departure_date>2026-08-03</departure_date>
                    <guest_counts><guest_count count="2" type="adult"></guest_count></guest_counts>
                    <id>' . $this->room->id . '</id>
                    <meal_plan>Breakfast.</meal_plan>
                    <price date="2026-08-01" rate_id="' . $this->rate->id . '">150.00</price>
                    <price date="2026-08-02" rate_id="' . $this->rate->id . '">150.00</price>
                    <roomreservation_id>333</roomreservation_id>
                    <totalprice>300.00</totalprice>
                </room>
            </reservation>
            <reservation>
                <customer><first_name>Pedro</first_name><last_name>Lima</last_name></customer>
                <id>1002</id>
                <hotel_id>' . $this->hotel->id . '</hotel_id>
                <room>
                    <arrival_date>2026-09-01</arrival_date>
                    <currencycode>USD</currencycode>
                    <departure_date>2026-09-02</departure_date>
                    <guest_counts><guest_count count="1" type="adult"></guest_count></guest_counts>
                    <id>' . $this->room->id . '</id>
                    <meal_plan>No meals.</meal_plan>
                    <price date="2026-09-01" rate_id="' . $this->rate->id . '">120.00</price>
                    <roomreservation_id>444</roomreservation_id>
                    <totalprice>120.00</totalprice>
                </room>
            </reservation>
        </reservations>';

        $result = $this->service->import($xml, $this->importLog);

        $this->assertEquals(2, $result['imported']);
        $this->assertDatabaseHas('reservations', ['id' => 1001]);
        $this->assertDatabaseHas('reservations', ['id' => 1002]);
    }
}
