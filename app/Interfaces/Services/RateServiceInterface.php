<?php

namespace App\Interfaces\Services;

use Illuminate\Database\Eloquent\Collection;

interface RateServiceInterface extends BaseServiceInterface
{
    public function byHotel(int $hotelId, ?bool $status): Collection;
}
