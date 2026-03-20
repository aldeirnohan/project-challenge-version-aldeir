<?php

namespace Tests\Unit\Services\Import;

use App\Enums\ImportStatusEnum;
use App\Enums\ImportTypeEnum;
use App\Models\Hotel;
use App\Models\ImportLog;
use App\Models\Room;
use App\Models\User;
use App\Services\Import\RoomImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoomImportServiceTest extends TestCase
{
    use RefreshDatabase;

    private RoomImportService $service;
    private ImportLog $importLog;
    private Hotel $hotel;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new RoomImportService();

        $user = User::factory()->create(['role' => 'admin']);
        $this->hotel = Hotel::forceCreate(['id' => 1375988, 'name' => 'Test Hotel', 'is_active' => true]);

        $this->importLog = ImportLog::create([
            'user_id' => $user->id,
            'type' => ImportTypeEnum::ROOMS,
            'status' => ImportStatusEnum::PROCESSING,
            'original_filename' => 'rooms.xml',
            'correlation_id' => 'test-rooms-correlation',
        ]);
    }

    public function test_import_creates_new_rooms(): void
    {
        $xml = '<rooms>
            <room id="500" hotel_id="' . $this->hotel->id . '" hotel_name="Test Hotel" inventory_count="10">Deluxe Room</room>
        </rooms>';

        $result = $this->service->import($xml, $this->importLog);

        $this->assertEquals(1, $result['imported']);
        $this->assertDatabaseHas('rooms', [
            'id' => 500,
            'hotel_id' => $this->hotel->id,
            'name' => 'Deluxe Room',
            'inventory_count' => 10,
        ]);
    }

    public function test_import_updates_existing_rooms(): void
    {
        Room::forceCreate([
            'id' => 500,
            'hotel_id' => $this->hotel->id,
            'name' => 'Old Room',
            'inventory_count' => 5,
            'active' => true,
        ]);

        $xml = '<rooms>
            <room id="500" hotel_id="' . $this->hotel->id . '" hotel_name="Test" inventory_count="15">Updated Room</room>
        </rooms>';

        $result = $this->service->import($xml, $this->importLog);

        $this->assertEquals(1, $result['updated']);
        $this->assertDatabaseHas('rooms', ['id' => 500, 'name' => 'Updated Room', 'inventory_count' => 15]);
    }

    public function test_import_auto_creates_hotel_if_not_exists(): void
    {
        $xml = '<rooms>
            <room id="600" hotel_id="999999" hotel_name="Auto Created Hotel" inventory_count="3">Suite</room>
        </rooms>';

        $result = $this->service->import($xml, $this->importLog);

        $this->assertEquals(1, $result['imported']);
        $this->assertDatabaseHas('hotels', ['id' => 999999, 'name' => 'Auto Created Hotel']);
        $this->assertDatabaseHas('rooms', ['id' => 600, 'hotel_id' => 999999]);
    }

    public function test_import_skips_rooms_without_name(): void
    {
        $xml = '<rooms>
            <room id="700" hotel_id="' . $this->hotel->id . '" inventory_count="5"></room>
        </rooms>';

        $result = $this->service->import($xml, $this->importLog);

        $this->assertEquals(0, $result['imported']);
        $this->assertNotEmpty($result['errors']);
    }
}
