<?php

namespace Tests\Unit\Services\Import;

use App\Enums\ImportStatusEnum;
use App\Enums\ImportTypeEnum;
use App\Models\Hotel;
use App\Models\ImportLog;
use App\Models\User;
use App\Services\Import\HotelImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HotelImportServiceTest extends TestCase
{
    use RefreshDatabase;

    private HotelImportService $service;
    private ImportLog $importLog;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new HotelImportService();

        $user = User::factory()->create(['role' => 'admin']);

        $this->importLog = ImportLog::create([
            'user_id' => $user->id,
            'type' => ImportTypeEnum::HOTELS,
            'status' => ImportStatusEnum::PROCESSING,
            'original_filename' => 'hotels.xml',
            'correlation_id' => 'test-correlation-id',
        ]);
    }

    public function test_import_creates_new_hotels(): void
    {
        $xml = '<hotels>
            <hotel id="100">Hotel Alpha</hotel>
            <hotel id="200">Hotel Beta</hotel>
        </hotels>';

        $result = $this->service->import($xml, $this->importLog);

        $this->assertEquals(2, $result['imported']);
        $this->assertEquals(0, $result['updated']);
        $this->assertEmpty($result['errors']);

        $this->assertDatabaseHas('hotels', ['id' => 100, 'name' => 'Hotel Alpha']);
        $this->assertDatabaseHas('hotels', ['id' => 200, 'name' => 'Hotel Beta']);
    }

    public function test_import_updates_existing_hotels(): void
    {
        Hotel::forceCreate(['id' => 100, 'name' => 'Old Name', 'is_active' => true]);

        $xml = '<hotels>
            <hotel id="100">New Name</hotel>
        </hotels>';

        $result = $this->service->import($xml, $this->importLog);

        $this->assertEquals(0, $result['imported']);
        $this->assertEquals(1, $result['updated']);

        $this->assertDatabaseHas('hotels', ['id' => 100, 'name' => 'New Name']);
    }

    public function test_import_skips_invalid_records_and_logs_errors(): void
    {
        $xml = '<hotels>
            <hotel id="100">Valid Hotel</hotel>
            <hotel id="200"></hotel>
        </hotels>';

        $result = $this->service->import($xml, $this->importLog);

        $this->assertEquals(1, $result['imported']);
        $this->assertNotEmpty($result['errors']);
        $this->assertDatabaseHas('hotels', ['id' => 100, 'name' => 'Valid Hotel']);
        $this->assertDatabaseMissing('hotels', ['id' => 200]);
    }

    public function test_import_fails_on_invalid_xml(): void
    {
        $xml = '<invalid>not hotels xml</invalid>';

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Elemento raiz inválido');

        $this->service->import($xml, $this->importLog);
    }

    public function test_import_fails_on_malformed_xml(): void
    {
        $xml = '<hotels><hotel id="1">unclosed';

        $this->expectException(\RuntimeException::class);

        $this->service->import($xml, $this->importLog);
    }

    public function test_import_updates_import_log_counts(): void
    {
        $xml = '<hotels>
            <hotel id="100">Hotel One</hotel>
            <hotel id="200">Hotel Two</hotel>
        </hotels>';

        $this->service->import($xml, $this->importLog);

        $this->importLog->refresh();
        $this->assertEquals(2, $this->importLog->total_records);
        $this->assertEquals(2, $this->importLog->imported_count);
    }
}
