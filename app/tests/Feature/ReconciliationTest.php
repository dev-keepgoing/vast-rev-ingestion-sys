<?php

namespace Tests\Feature;

use Database\Seeders\ExpectedTotalsSeeder;
use Database\Seeders\LocationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReconciliationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(LocationSeeder::class);
        $this->seed(ExpectedTotalsSeeder::class);

        $payload = json_decode(
            file_get_contents(base_path('data/sample_import.json')),
            true,
        );
        $this->postJson('/api/revenue/import', $payload);
    }

    public function test_loc_002_on_2026_03_01_is_flagged_as_discrepancy(): void
    {
        $response = $this->getJson('/api/revenue/reconcile?location_id=LOC-002&date=2026-03-01');

        $response->assertStatus(200);

        $data = $response->json();

        $result = collect($data['results'])->firstWhere(fn ($r) =>
            $r['location_id'] === 'LOC-002' && $r['report_date'] === '2026-03-01'
        );

        $this->assertNotNull($result, 'LOC-002 / 2026-03-01 was not returned by reconciliation');
        $this->assertSame('discrepancy', $result['status']);
        $this->assertSame('-79.00', $result['variance']);
        $this->assertSame('3021.00', $result['actual_net_revenue']);
        $this->assertSame('3100.00', $result['expected_net_revenue']);
    }

    public function test_matched_locations_have_zero_variance(): void
    {
        $response = $this->getJson('/api/revenue/reconcile');

        $response->assertStatus(200);

        $results = $response->json('results');

        $matched = array_filter($results, fn ($r) => $r['status'] === 'matched');
        foreach ($matched as $r) {
            $this->assertSame('0.00', $r['variance']);
        }
    }

    public function test_reconcile_returns_200_even_with_discrepancies(): void
    {
        $response = $this->getJson('/api/revenue/reconcile');
        $response->assertStatus(200);
        $response->assertJsonStructure(['results', 'summary']);
    }

    public function test_summary_counts_are_accurate(): void
    {
        $response = $this->getJson('/api/revenue/reconcile');

        $data = $response->json();

        $this->assertSame(10, $data['summary']['total']);
        $this->assertSame(1, $data['summary']['discrepancies']);
        $this->assertSame(9, $data['summary']['matched']);
    }
}
