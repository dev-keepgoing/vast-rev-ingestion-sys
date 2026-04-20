<?php

namespace Database\Seeders;

use App\Repositories\Contracts\ExpectedTotalRepositoryInterface;
use Illuminate\Database\Seeder;

class ExpectedTotalsSeeder extends Seeder
{
    public function __construct(
        private readonly ExpectedTotalRepositoryInterface $expectedTotalRepository,
    ) {}

    public function run(): void
    {
        $raw      = json_decode(file_get_contents(base_path('data/expected_totals.json')), true);
        $expected = $raw['expected_totals'] ?? [];

        foreach ($expected as $row) {
            $this->expectedTotalRepository->upsert(
                $row['location_id'],
                $row['report_date'],
                (string) $row['expected_net_revenue'],
            );
        }
    }
}
