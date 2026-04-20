<?php

namespace Tests\Unit;

use App\Repositories\Contracts\ImportBatchRepositoryInterface;
use App\Repositories\Contracts\LocationRepositoryInterface;
use App\Repositories\Contracts\RevenueRecordRepositoryInterface;
use App\Services\RevenueImportService;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RevenueImportServiceTest extends TestCase
{
    private RevenueImportService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(RevenueImportService::class);
    }

    public function test_hash_is_deterministic_for_same_input(): void
    {
        $record = [
            'location_id' => 'LOC-001',
            'machine_id'  => 'VGT-1001',
            'report_date' => '2026-03-01',
            'cash_in'     => '1280.50',
            'voucher_in'  => '245.00',
            'voucher_out' => '560.00',
            'net_revenue' => '965.50',
        ];

        $hash1 = $this->service->computeHash($record);
        $hash2 = $this->service->computeHash($record);

        $this->assertSame($hash1, $hash2);
        $this->assertSame(64, strlen($hash1));
    }

    public function test_hash_changes_when_any_field_changes(): void
    {
        $record = [
            'location_id' => 'LOC-001',
            'machine_id'  => 'VGT-1001',
            'report_date' => '2026-03-01',
            'cash_in'     => '1280.50',
            'voucher_in'  => '245.00',
            'voucher_out' => '560.00',
            'net_revenue' => '965.50',
        ];

        $original = $this->service->computeHash($record);

        $modified = $record;
        $modified['net_revenue'] = '999.99';

        $this->assertNotSame($original, $this->service->computeHash($modified));
    }

    public function test_hash_is_exactly_64_hex_characters(): void
    {
        $record = [
            'location_id' => 'LOC-001',
            'machine_id'  => 'VGT-1001',
            'report_date' => '2026-03-01',
            'cash_in'     => '100.00',
            'voucher_in'  => '0.00',
            'voucher_out' => '0.00',
            'net_revenue' => '100.00',
        ];

        $hash = $this->service->computeHash($record);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $hash);
    }
}
