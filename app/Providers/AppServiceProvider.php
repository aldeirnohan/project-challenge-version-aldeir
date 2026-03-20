<?php

namespace App\Providers;

use App\Interfaces\Repositories\HotelRepositoryInterface;
use App\Interfaces\Repositories\RateRepositoryInterface;
use App\Interfaces\Repositories\ReservationRepositoryInterface;
use App\Interfaces\Repositories\RoomRepositoryInterface;
use App\Interfaces\Repositories\UserRepositoryInterface;
use App\Interfaces\Services\AuthServiceInterface;
use App\Interfaces\Services\HotelServiceInterface;
use App\Interfaces\Services\RateServiceInterface;
use App\Interfaces\Services\RoomServiceInterface;
use App\Interfaces\Services\UserServiceInterface;
use App\Repositories\HotelRepository;
use App\Repositories\RateRepository;
use App\Repositories\ReservationRepository;
use App\Repositories\RoomRepository;
use App\Repositories\UserRepository;
use App\Services\AuthService;
use App\Services\HotelService;
use App\Services\RateService;
use App\Services\ReservationAuditService;
use App\Services\ReservationService;
use App\Services\RoomService;
use App\Services\UserService;
use App\Validators\ReservationValidator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Repository bindings
        $this->app->singleton(HotelRepositoryInterface::class, HotelRepository::class);
        $this->app->singleton(RoomRepositoryInterface::class, RoomRepository::class);
        $this->app->singleton(RateRepositoryInterface::class, RateRepository::class);
        $this->app->singleton(UserRepositoryInterface::class, UserRepository::class);
        $this->app->singleton(ReservationRepositoryInterface::class, ReservationRepository::class);

        // Service bindings
        $this->app->singleton(HotelServiceInterface::class, HotelService::class);
        $this->app->singleton(RoomServiceInterface::class, RoomService::class);
        $this->app->singleton(RateServiceInterface::class, RateService::class);
        $this->app->singleton(AuthServiceInterface::class, AuthService::class);
        $this->app->singleton(UserServiceInterface::class, UserService::class);

        // Reservation service dependencies (existing)
        $this->app->singleton(ReservationValidator::class);
        $this->app->singleton(ReservationRepository::class);
        $this->app->singleton(ReservationAuditService::class);

        $this->app->singleton(ReservationService::class, function ($app) {
            return new ReservationService(
                $app->make(ReservationRepositoryInterface::class),
                $app->make(ReservationValidator::class),
                $app->make('db'),
            );
        });

        // Register Event Service Provider
        $this->app->register(EventServiceProvider::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}

