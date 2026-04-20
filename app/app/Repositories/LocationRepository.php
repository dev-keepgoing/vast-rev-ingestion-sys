<?php

namespace App\Repositories;

use App\Models\Location;
use App\Repositories\Contracts\LocationRepositoryInterface;

class LocationRepository implements LocationRepositoryInterface
{
    public function upsert(string $locationId, string $locationName): Location
    {
        $location = Location::firstOrNew(['location_id' => $locationId]);
        $location->location_name = $locationName;
        $location->save();

        return $location;
    }

    public function exists(string $locationId): bool
    {
        return Location::where('location_id', $locationId)->exists();
    }
}
