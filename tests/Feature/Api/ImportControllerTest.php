<?php

namespace Tests\Feature\API;

use App\Enums\ImportStatusEnum;
use App\Enums\ImportTypeEnum;
use App\Jobs\ProcessImportJob;
use App\Models\ImportLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ImportControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->regularUser = User::factory()->create(['role' => 'user']);
    }

    private function makeXMLFile(string $content, string $name = 'test.xml'): UploadedFile
    {
        $xmlContent = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . $content;
        $tempPath = sys_get_temp_dir() . '/' . $name;
        file_put_contents($tempPath, $xmlContent);

        return new UploadedFile(
            $tempPath,
            $name,
            'text/xml',
            null,
            true
        );
    }

    // =========================================
    // AUTH TESTS
    // =========================================

    public function test_import_requires_authentication(): void
    {
        $response = $this->postJson('/api/import/hotels');

        $response->assertStatus(401);
    }

    public function test_import_requires_admin_role(): void
    {
        Sanctum::actingAs($this->regularUser, []);

        $file = $this->makeXMLFile('<hotels><hotel id="1" name="Test"/></hotels>');

        $response = $this->post('/api/import/hotels', ['file' => $file]);

        $response->assertStatus(403);
    }

    // =========================================
    // HOTELS IMPORT
    // =========================================

    public function test_import_hotels_dispatches_job_and_returns_202(): void
    {
        Queue::fake();
        Sanctum::actingAs($this->admin, []);

        $xml = '<hotels><hotel id="1" name="Test Hotel"/></hotels>';
        $file = $this->makeXMLFile($xml, 'hotels.xml');

        $response = $this->post('/api/import/hotels', ['file' => $file]);

        $response->assertStatus(202);
        $response->assertJsonStructure([
            'status',
            'data' => [
                'message',
                'correlation_id',
                'import_log',
            ],
        ]);
        $response->assertJsonPath('status', 'success');

        Queue::assertPushed(ProcessImportJob::class, function ($job) {
            return true;
        });

        $this->assertDatabaseHas('import_logs', [
            'type' => ImportTypeEnum::HOTELS->value,
            'status' => ImportStatusEnum::PENDING->value,
            'original_filename' => 'hotels.xml',
        ]);
    }

    // =========================================
    // ROOMS IMPORT
    // =========================================

    public function test_import_rooms_dispatches_job_and_returns_202(): void
    {
        Queue::fake();
        Sanctum::actingAs($this->admin, []);

        $xml = '<rooms><room id="1" hotel_id="1" name="Deluxe"/></rooms>';
        $file = $this->makeXMLFile($xml, 'rooms.xml');

        $response = $this->post('/api/import/rooms', ['file' => $file]);

        $response->assertStatus(202);
        $response->assertJsonPath('status', 'success');

        Queue::assertPushed(ProcessImportJob::class);

        $this->assertDatabaseHas('import_logs', [
            'type' => ImportTypeEnum::ROOMS->value,
            'status' => ImportStatusEnum::PENDING->value,
        ]);
    }

    // =========================================
    // RATES IMPORT
    // =========================================

    public function test_import_rates_dispatches_job_and_returns_202(): void
    {
        Queue::fake();
        Sanctum::actingAs($this->admin, []);

        $xml = '<rates><rate id="1" hotel_id="1" name="Standard" price="100.00" active="1"/></rates>';
        $file = $this->makeXMLFile($xml, 'rates.xml');

        $response = $this->post('/api/import/rates', ['file' => $file]);

        $response->assertStatus(202);
        $response->assertJsonPath('status', 'success');

        Queue::assertPushed(ProcessImportJob::class);

        $this->assertDatabaseHas('import_logs', [
            'type' => ImportTypeEnum::RATES->value,
            'status' => ImportStatusEnum::PENDING->value,
        ]);
    }

    // =========================================
    // RESERVATIONS IMPORT
    // =========================================

    public function test_import_reservations_dispatches_job_and_returns_202(): void
    {
        Queue::fake();
        Sanctum::actingAs($this->admin, []);

        $xml = '<reservations>
            <reservation>
                <customer><first_name>Test</first_name><last_name>User</last_name></customer>
                <id>1</id>
                <hotel_id>1</hotel_id>
                <room>
                    <arrival_date>2026-01-01</arrival_date>
                    <currencycode>BRL</currencycode>
                    <departure_date>2026-01-02</departure_date>
                    <id>1</id>
                    <totalprice>100.00</totalprice>
                </room>
            </reservation>
        </reservations>';
        $file = $this->makeXMLFile($xml, 'reservations.xml');

        $response = $this->post('/api/import/reservations', ['file' => $file]);

        $response->assertStatus(202);
        $response->assertJsonPath('status', 'success');

        Queue::assertPushed(ProcessImportJob::class);

        $this->assertDatabaseHas('import_logs', [
            'type' => ImportTypeEnum::RESERVATIONS->value,
            'status' => ImportStatusEnum::PENDING->value,
        ]);
    }

    // =========================================
    // VALIDATION TESTS
    // =========================================

    public function test_import_fails_without_file(): void
    {
        Sanctum::actingAs($this->admin, []);

        $response = $this->postJson('/api/import/hotels');

        $response->assertStatus(422);
        $response->assertJsonPath('status', 'fail');
    }

    public function test_import_with_webhook_url(): void
    {
        Queue::fake();
        Sanctum::actingAs($this->admin, []);

        $xml = '<hotels><hotel id="1" name="Test"/></hotels>';
        $file = $this->makeXMLFile($xml, 'hotels.xml');

        $response = $this->post('/api/import/hotels', [
            'file' => $file,
            'webhook_url' => 'https://example.com/webhook',
        ]);

        $response->assertStatus(202);

        $this->assertDatabaseHas('import_logs', [
            'webhook_url' => 'https://example.com/webhook',
        ]);
    }

    // =========================================
    // STATUS ENDPOINT
    // =========================================

    public function test_status_returns_import_log(): void
    {
        Sanctum::actingAs($this->admin, []);

        $importLog = ImportLog::create([
            'user_id' => $this->admin->id,
            'type' => ImportTypeEnum::HOTELS,
            'status' => ImportStatusEnum::COMPLETED,
            'original_filename' => 'hotels.xml',
            'correlation_id' => 'test-status-123',
            'total_records' => 10,
            'imported_count' => 8,
            'updated_count' => 2,
            'skipped_count' => 0,
            'error_count' => 0,
        ]);

        $response = $this->getJson("/api/import/status/{$importLog->correlation_id}");

        $response->assertStatus(200);
        $response->assertJsonPath('status', 'success');
        $response->assertJsonPath('data.correlation_id', 'test-status-123');
    }

    public function test_status_returns_404_for_unknown_correlation_id(): void
    {
        Sanctum::actingAs($this->admin, []);

        $response = $this->getJson('/api/import/status/non-existent-id');

        $response->assertStatus(404);
        $response->assertJsonPath('status', 'fail');
    }
}
