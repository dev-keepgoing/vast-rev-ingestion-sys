<?php

namespace App\Services;

use App\Enums\ReconciliationStatus;
use App\Models\ReconciliationResult;
use App\Repositories\Contracts\ExpectedTotalRepositoryInterface;
use App\Repositories\Contracts\RevenueRecordRepositoryInterface;

class ReconciliationService
{
    public function __construct(
        private readonly RevenueRecordRepositoryInterface $revenueRepository,
        private readonly ExpectedTotalRepositoryInterface $expectedTotalRepository,
    ) {}

    /** @return array{results: array, summary: array} */
    public function reconcile(?string $filterLocationId = null, ?string $filterDate = null): array
    {
        $expectedTotals = $this->expectedTotalRepository->getFiltered($filterLocationId, $filterDate);

        $results = [];

        foreach ($expectedTotals as $expected) {
            $reportDate = $expected->report_date->format('Y-m-d');

            $actual = (string) $this->revenueRepository->sumNetRevenueByLocationAndDate(
                $expected->location_id,
                $reportDate,
            );

            $expectedAmount = number_format((float) $expected->expected_net_revenue, 2, '.', '');
            $actualAmount   = number_format((float) $actual, 2, '.', '');
            $variance       = number_format((float) $actual - (float) $expected->expected_net_revenue, 2, '.', '');

            $status = $variance === '0.00'
                ? ReconciliationStatus::Matched
                : ReconciliationStatus::Discrepancy;

            ReconciliationResult::updateOrCreate(
                [
                    'location_id' => $expected->location_id,
                    'report_date' => $reportDate,
                ],
                [
                    'expected_net_revenue' => $expectedAmount,
                    'actual_net_revenue'   => $actualAmount,
                    'variance'             => $variance,
                    'status'               => $status,
                    'reconciled_at'        => now(),
                ],
            );

            $results[] = [
                'location_id'          => $expected->location_id,
                'report_date'          => $reportDate,
                'expected_net_revenue' => $expectedAmount,
                'actual_net_revenue'   => $actualAmount,
                'variance'             => $variance,
                'status'               => $status->value,
            ];
        }

        $discrepancies = array_filter($results, fn ($r) => $r['status'] === ReconciliationStatus::Discrepancy->value);

        return [
            'results' => $results,
            'summary' => [
                'total'         => count($results),
                'matched'       => count($results) - count($discrepancies),
                'discrepancies' => count($discrepancies),
            ],
        ];
    }
}
