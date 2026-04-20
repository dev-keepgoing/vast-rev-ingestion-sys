<?php

namespace App\Services;

use App\Repositories\Contracts\RevenueRecordRepositoryInterface;

class DashboardService
{
    public function __construct(
        private readonly RevenueRecordRepositoryInterface $revenueRepository,
    ) {}

    /** @return array{filters: array, summary: array, results: array} */
    public function dashboard(?string $locationId, ?string $dateFrom, ?string $dateTo): array
    {
        $records = $this->revenueRepository->getFiltered($locationId, $dateFrom, $dateTo);

        $results = $records->map(fn ($r) => [
            'location_id'   => $r->location_id,
            'location_name' => $r->location?->location_name ?? '',
            'report_date'   => $r->report_date->format('Y-m-d'),
            'cash_in'       => number_format((float) $r->cash_in, 2, '.', ''),
            'voucher_in'    => number_format((float) $r->voucher_in, 2, '.', ''),
            'voucher_out'   => number_format((float) $r->voucher_out, 2, '.', ''),
            'net_revenue'   => number_format((float) $r->net_revenue, 2, '.', ''),
        ])->values()->all();

        $summary = [
            'total_cash_in'     => number_format((float) $records->sum('cash_in'), 2, '.', ''),
            'total_voucher_in'  => number_format((float) $records->sum('voucher_in'), 2, '.', ''),
            'total_voucher_out' => number_format((float) $records->sum('voucher_out'), 2, '.', ''),
            'total_net_revenue' => number_format((float) $records->sum('net_revenue'), 2, '.', ''),
            'location_count'    => $records->pluck('location_id')->unique()->count(),
            'record_count'      => $records->count(),
        ];

        return [
            'filters' => array_filter([
                'location_id' => $locationId,
                'date_from'   => $dateFrom,
                'date_to'     => $dateTo,
            ], fn ($v) => $v !== null),
            'summary' => $summary,
            'results' => $results,
        ];
    }
}
