<?php

namespace Database\Seeders;

use App\Repositories\Contracts\LocationRepositoryInterface;
use Illuminate\Database\Seeder;

class LocationSeeder extends Seeder
{
    public function __construct(
        private readonly LocationRepositoryInterface $locationRepository,
    ) {}

    public function run(): void
    {
        $locations = json_decode(file_get_contents(base_path('data/locations.json')), true);

        foreach ($locations as $location) {
            $this->locationRepository->upsert($location['location_id'], $location['location_name']);
        }
    }
}
