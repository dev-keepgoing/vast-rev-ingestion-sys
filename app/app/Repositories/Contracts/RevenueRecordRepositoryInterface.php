<?php

namespace App\Repositories\Contracts;

use App\Models\RevenueRecord;
use Illuminate\Support\Collection;

interface RevenueRecordRepositoryInterface
{
    public function findByNaturalKey(string $locationId, string $machineId, string $reportDate): ?RevenueRecord;

    public function insert(array $attributes): RevenueRecord;

    public function update(RevenueRecord $record, array $attributes): void;

    public function sumNetRevenueByLocationAndDate(string $locationId, string $reportDate): string;

    public function getFiltered(?string $locationId, ?string $dateFrom, ?string $dateTo): Collection;
}
