<?php

namespace Tests\Unit\Services\Import;

use App\Enums\ImportStatusEnum;
use App\Enums\ImportTypeEnum;
use App\Models\Hotel;
use App\Models\ImportLog;
use App\Models\Rate;
use App\Models\User;
use App\Services\Import\RateImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RateImportServiceTest extends TestCase
{
    use RefreshDatabase;

    private RateImportService $service;
    private ImportLog $importLog;
    private Hotel $hotel;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new RateImportService();

        $user = User::factory()->create(['role' => 'admin']);
        $this->hotel = Hotel::forceCreate(['id' => 1375988, 'name' => 'Test Hotel', 'is_active' => true]);

        $this->importLog = ImportLog::create([
            'user_id' => $user->id,
            'type' => ImportTypeEnum::RATES,
            'status' => ImportStatusEnum::PROCESSING,
            'original_filename' => 'rates.xml',
            'correlation_id' => 'test-rates-correlation',
        ]);
    }

    public function test_import_creates_new_rates(): void
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>
        <rates>
            <rate id="5000" hotel_id="' . $this->hotel->id . '" hotel_name="Test" active="1" price="150.00">Standard Rate</rate>
        </rates>';

        $result = $this->service->import($xml, $this->importLog);

        $this->assertEquals(1, $result['imported']);
        $this->assertDatabaseHas('rates', [
            'id' => 5000,
            'hotel_id' => $this->hotel->id,
            'name' => 'Standard Rate',
            'price' => '150.00',
            'active' => true,
        ]);
    }

    public function test_import_updates_existing_rates(): void
    {
        Rate::forceCreate([
            'id' => 5000,
            'hotel_id' => $this->hotel->id,
            'name' => 'Old Rate',
            'price' => 100.00,
            'active' => true,
        ]);

        $xml = '<rates>
            <rate id="5000" hotel_id="' . $this->hotel->id . '" active="1" price="200.00">Updated Rate</rate>
        </rates>';

        $result = $this->service->import($xml, $this->importLog);

        $this->assertEquals(1, $result['updated']);
        $this->assertDatabaseHas('rates', ['id' => 5000, 'name' => 'Updated Rate', 'price' => '200.00']);
    }

    public function test_import_auto_creates_hotel_if_not_exists(): void
    {
        $xml = '<rates>
            <rate id="6000" hotel_id="888888" hotel_name="New Hotel" active="1" price="99.00">Budget Rate</rate>
        </rates>';

        $result = $this->service->import($xml, $this->importLog);

        $this->assertEquals(1, $result['imported']);
        $this->assertDatabaseHas('hotels', ['id' => 888888, 'name' => 'New Hotel']);
        $this->assertDatabaseHas('rates', ['id' => 6000, 'hotel_id' => 888888]);
    }

    public function test_import_handles_inactive_rates(): void
    {
        $xml = '<rates>
            <rate id="7000" hotel_id="' . $this->hotel->id . '" active="0" price="50.00">Inactive Rate</rate>
        </rates>';

        $result = $this->service->import($xml, $this->importLog);

        $this->assertEquals(1, $result['imported']);
        $this->assertDatabaseHas('rates', ['id' => 7000, 'active' => false]);
    }
}
