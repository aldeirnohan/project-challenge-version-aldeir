<?php

namespace Tests\Unit\Services;

use App\Interfaces\Repositories\RateRepositoryInterface;
use App\Models\Rate;
use App\Services\RateService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Mockery;
use Tests\TestCase;

class RateServiceTest extends TestCase
{
    private RateRepositoryInterface $repository;
    private RateService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = Mockery::mock(RateRepositoryInterface::class);
        $this->service = new RateService($this->repository);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_list_delegates_to_repository_filter_with_pagination(): void
    {
        $paginator = Mockery::mock(LengthAwarePaginator::class);

        $this->repository
            ->shouldReceive('filterWithPagination')
            ->once()
            ->with(15, 1, true, 1, 'Season')
            ->andReturn($paginator);

        $result = $this->service->list(15, 1, ['status' => true, 'hotel_id' => 1, 'search' => 'Season']);

        $this->assertSame($paginator, $result);
    }

    public function test_find_returns_model(): void
    {
        $rate = new Rate(['name' => 'Test Rate']);

        $this->repository
            ->shouldReceive('find')
            ->once()
            ->with(1)
            ->andReturn($rate);

        $result = $this->service->find(1);

        $this->assertSame($rate, $result);
    }

    public function test_create_delegates_to_repository(): void
    {
        $data = ['hotel_id' => 1, 'name' => 'New Rate', 'price' => 250.00, 'active' => true];
        $rate = new Rate($data);

        $this->repository
            ->shouldReceive('create')
            ->once()
            ->with($data)
            ->andReturn($rate);

        $result = $this->service->create($data);

        $this->assertSame($rate, $result);
    }

    public function test_update_delegates_to_repository(): void
    {
        $data = ['name' => 'Updated Rate'];
        $rate = new Rate($data);

        $this->repository
            ->shouldReceive('update')
            ->once()
            ->with(1, $data)
            ->andReturn(true);

        $this->repository
            ->shouldReceive('findOrFail')
            ->once()
            ->with(1)
            ->andReturn($rate);

        $result = $this->service->update(1, $data);

        $this->assertSame($rate, $result);
    }

    public function test_soft_delete_sets_active_to_false(): void
    {
        $this->repository
            ->shouldReceive('update')
            ->once()
            ->with(1, ['active' => false])
            ->andReturn(true);

        $result = $this->service->softDelete(1);

        $this->assertTrue($result);
    }

    public function test_by_hotel_delegates_to_repository(): void
    {
        $rates = new Collection([new Rate(['name' => 'Rate 1']), new Rate(['name' => 'Rate 2'])]);

        $this->repository
            ->shouldReceive('byHotel')
            ->once()
            ->with(1, true)
            ->andReturn($rates);

        $result = $this->service->byHotel(1, true);

        $this->assertSame($rates, $result);
    }

    public function test_by_hotel_with_null_status(): void
    {
        $rates = new Collection();

        $this->repository
            ->shouldReceive('byHotel')
            ->once()
            ->with(1, null)
            ->andReturn($rates);

        $result = $this->service->byHotel(1, null);

        $this->assertSame($rates, $result);
    }
}
