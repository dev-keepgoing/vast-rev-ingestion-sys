<?php

namespace App\Repositories;

use App\Models\RevenueRecord;
use App\Repositories\Contracts\RevenueRecordRepositoryInterface;
use Illuminate\Support\Collection;

class RevenueRecordRepository implements RevenueRecordRepositoryInterface
{
    public function findByNaturalKey(string $locationId, string $machineId, string $reportDate): ?RevenueRecord
    {
        return RevenueRecord::where('location_id', $locationId)
            ->where('machine_id', $machineId)
            ->whereDate('report_date', $reportDate)
            ->first();
    }

    public function insert(array $attributes): RevenueRecord
    {
        return RevenueRecord::create($attributes);
    }

    public function update(RevenueRecord $record, array $attributes): void
    {
        $record->update($attributes);
    }

    public function sumNetRevenueByLocationAndDate(string $locationId, string $reportDate): string
    {
        return RevenueRecord::where('location_id', $locationId)
            ->whereDate('report_date', $reportDate)
            ->sum('net_revenue');
    }

    public function getFiltered(?string $locationId, ?string $dateFrom, ?string $dateTo): Collection
    {
        return RevenueRecord::with('location')
            ->when($locationId, fn ($q) => $q->where('location_id', $locationId))
            ->when($dateFrom,   fn ($q) => $q->whereDate('report_date', '>=', $dateFrom))
            ->when($dateTo,     fn ($q) => $q->whereDate('report_date', '<=', $dateTo))
            ->orderBy('report_date')
            ->orderBy('location_id')
            ->get();
    }
}
