<?php

namespace Tests\Unit\Jobs;

use App\Enums\ImportStatusEnum;
use App\Enums\ImportTypeEnum;
use App\Jobs\ProcessImportJob;
use App\Models\ImportLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ProcessImportJobTest extends TestCase
{
    use RefreshDatabase;

    private ImportLog $importLog;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::factory()->create(['role' => 'admin']);

        $this->importLog = ImportLog::create([
            'user_id' => $user->id,
            'type' => ImportTypeEnum::HOTELS,
            'status' => ImportStatusEnum::PENDING,
            'original_filename' => 'hotels.xml',
            'correlation_id' => 'job-test-correlation',
        ]);
    }

    public function test_job_is_dispatched_on_imports_queue(): void
    {
        Queue::fake();

        ProcessImportJob::dispatch($this->importLog->id, '<hotels></hotels>')
            ->onQueue('imports');

        Queue::assertPushedOn('imports', ProcessImportJob::class);
    }

    public function test_job_has_correct_retry_configuration(): void
    {
        $job = new ProcessImportJob($this->importLog->id, '<hotels></hotels>');

        $this->assertEquals(3, $job->tries);
        $this->assertEquals([10, 30, 60], $job->backoff);
        $this->assertEquals(300, $job->timeout);
    }

    public function test_job_processes_valid_xml(): void
    {
        $xmlContent = '<hotels><hotel id="99999">Job Test Hotel</hotel></hotels>';

        $job = new ProcessImportJob($this->importLog->id, $xmlContent);
        $job->handle(
            app(\App\Services\Import\XMLParserService::class),
            app(\App\Services\Import\WebhookNotifierService::class),
        );

        $this->importLog->refresh();

        $this->assertTrue($this->importLog->status->isTerminal());
        $this->assertDatabaseHas('hotels', [
            'id' => 99999,
            'name' => 'Job Test Hotel',
        ]);
    }

    public function test_failed_method_marks_import_as_failed(): void
    {
        $job = new ProcessImportJob($this->importLog->id, '<hotels></hotels>');
        $job->failed(new \Exception('Test failure'));

        $this->importLog->refresh();

        $this->assertEquals(ImportStatusEnum::FAILED, $this->importLog->status);
    }

    public function test_failed_method_does_not_override_terminal_status(): void
    {
        $this->importLog->markAsCompleted(['test' => true]);

        $job = new ProcessImportJob($this->importLog->id, '<hotels></hotels>');
        $job->failed(new \Exception('Should not override'));

        $this->importLog->refresh();

        $this->assertEquals(ImportStatusEnum::COMPLETED, $this->importLog->status);
    }
}
