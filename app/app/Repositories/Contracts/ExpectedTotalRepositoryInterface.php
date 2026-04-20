<?php

namespace App\Repositories\Contracts;

use Illuminate\Support\Collection;

interface ExpectedTotalRepositoryInterface
{
    public function getFiltered(?string $locationId, ?string $date): Collection;

    public function upsert(string $locationId, string $reportDate, string $expectedNetRevenue): void;
}
