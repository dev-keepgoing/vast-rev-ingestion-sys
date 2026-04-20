<?php

namespace App\Repositories;

use App\Models\ExpectedTotal;
use App\Repositories\Contracts\ExpectedTotalRepositoryInterface;
use Illuminate\Support\Collection;

class ExpectedTotalRepository implements ExpectedTotalRepositoryInterface
{
    public function getFiltered(?string $locationId, ?string $date): Collection
    {
        return ExpectedTotal::query()
            ->when($locationId, fn ($q) => $q->where('location_id', $locationId))
            ->when($date, fn ($q) => $q->whereDate('report_date', $date))
            ->get();
    }

    public function upsert(string $locationId, string $reportDate, string $expectedNetRevenue): void
    {
        ExpectedTotal::updateOrCreate(
            ['location_id' => $locationId, 'report_date' => $reportDate],
            ['expected_net_revenue' => $expectedNetRevenue],
        );
    }
}
