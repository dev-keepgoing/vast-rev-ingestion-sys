<?php

namespace App\Repositories\Contracts;

use App\Models\Location;

interface LocationRepositoryInterface
{
    public function upsert(string $locationId, string $locationName): Location;

    public function exists(string $locationId): bool;
}
