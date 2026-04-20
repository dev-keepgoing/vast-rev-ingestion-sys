<?php

namespace Tests\Unit;

use App\Models\ExpectedTotal;
use App\Repositories\Contracts\ExpectedTotalRepositoryInterface;
use App\Repositories\Contracts\RevenueRecordRepositoryInterface;
use App\Services\ReconciliationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Mockery;
use Tests\TestCase;

class ReconciliationServiceTest extends TestCase
{
    use RefreshDatabase;

    private ReconciliationService $service;
    private RevenueRecordRepositoryInterface $revenueRepository;
    private ExpectedTotalRepositoryInterface $expectedTotalRepository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->revenueRepository       = Mockery::mock(RevenueRecordRepositoryInterface::class);
        $this->expectedTotalRepository = Mockery::mock(ExpectedTotalRepositoryInterface::class);
        $this->service = new ReconciliationService($this->revenueRepository, $this->expectedTotalRepository);
    }

    private function makeExpectedTotal(string $locationId, string $reportDate, float $amount): ExpectedTotal
    {
        $model = new ExpectedTotal([
            'location_id'          => $locationId,
            'report_date'          => $reportDate,
            'expected_net_revenue' => $amount,
        ]);
        $model->report_date = \Illuminate\Support\Carbon::parse($reportDate);
        return $model;
    }

    public function test_matched_when_actual_equals_expected(): void
    {
        $this->expectedTotalRepository
            ->shouldReceive('getFiltered')
            ->andReturn(new Collection([$this->makeExpectedTotal('LOC-001', '2026-03-01', 1665.25)]));

        $this->revenueRepository
            ->shouldReceive('sumNetRevenueByLocationAndDate')
            ->with('LOC-001', '2026-03-01')
            ->andReturn('1665.25');

        $result = $this->service->reconcile();

        $this->assertSame('matched', $result['results'][0]['status']);
        $this->assertSame('0.00', $result['results'][0]['variance']);
    }

    public function test_discrepancy_when_actual_differs_from_expected(): void
    {
        $this->expectedTotalRepository
            ->shouldReceive('getFiltered')
            ->andReturn(new Collection([$this->makeExpectedTotal('LOC-002', '2026-03-01', 3100.00)]));

        $this->revenueRepository
            ->shouldReceive('sumNetRevenueByLocationAndDate')
            ->with('LOC-002', '2026-03-01')
            ->andReturn('3021.00');

        $result = $this->service->reconcile();

        $this->assertSame('discrepancy', $result['results'][0]['status']);
        $this->assertSame('-79.00', $result['results'][0]['variance']);
    }

    public function test_variance_is_actual_minus_expected(): void
    {
        $this->expectedTotalRepository
            ->shouldReceive('getFiltered')
            ->andReturn(new Collection([$this->makeExpectedTotal('LOC-001', '2026-03-01', 450.00)]));

        $this->revenueRepository
            ->shouldReceive('sumNetRevenueByLocationAndDate')
            ->andReturn('500.00');

        $result = $this->service->reconcile();

        $this->assertSame('50.00', $result['results'][0]['variance']);
    }

    public function test_summary_counts_matched_and_discrepancy(): void
    {
        $this->expectedTotalRepository
            ->shouldReceive('getFiltered')
            ->andReturn(new Collection([
                $this->makeExpectedTotal('LOC-001', '2026-03-01', 1665.25),
                $this->makeExpectedTotal('LOC-002', '2026-03-01', 3100.00),
            ]));

        $this->revenueRepository
            ->shouldReceive('sumNetRevenueByLocationAndDate')
            ->with('LOC-001', '2026-03-01')->andReturn('1665.25');
        $this->revenueRepository
            ->shouldReceive('sumNetRevenueByLocationAndDate')
            ->with('LOC-002', '2026-03-01')->andReturn('3021.00');

        $result = $this->service->reconcile();

        $this->assertSame(2, $result['summary']['total']);
        $this->assertSame(1, $result['summary']['matched']);
        $this->assertSame(1, $result['summary']['discrepancies']);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
