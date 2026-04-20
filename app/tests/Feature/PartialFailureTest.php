<?php

namespace Tests\Feature;

use Database\Seeders\LocationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PartialFailureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(LocationSeeder::class);
    }

    public function test_valid_records_are_committed_when_one_record_is_invalid(): void
    {
        $payload = [
            [
                'location_id'   => 'LOC-001',
                'location_name' => "Lucky's Tavern",
                'machine_id'    => 'VGT-1001',
                'report_date'   => '2026-03-01',
                'cash_in'       => 1280.50,
                'voucher_in'    => 245.00,
                'voucher_out'   => 560.00,
                'net_revenue'   => 965.50,
            ],
            [
                'location_id'   => 'LOC-001',
                'location_name' => "Lucky's Tavern",
                'machine_id'    => 'VGT-1002',
                'report_date'   => '2026-03-01',
                'cash_in'       => 890.25,
                'voucher_in'    => 120.00,
                'voucher_out'   => 310.50,
                'net_revenue'   => 699.75,
            ],
            [
                'location_id'   => 'LOC-001',
                'location_name' => "Lucky's Tavern",
                'machine_id'    => '',
                'report_date'   => 'not-a-date',
                'cash_in'       => -10,
                'voucher_in'    => 0,
                'voucher_out'   => 0,
                'net_revenue'   => 0,
            ],
        ];

        $response = $this->postJson('/api/revenue/import', $payload);

        $response->assertStatus(200);

        $data = $response->json();
        $this->assertSame(2, $data['imported']);
        $this->assertSame(0, $data['skipped']);
        $this->assertCount(1, $data['errors']);

        $this->assertDatabaseCount('revenue_records', 2);
        $this->assertDatabaseHas('revenue_records', ['machine_id' => 'VGT-1001']);
        $this->assertDatabaseHas('revenue_records', ['machine_id' => 'VGT-1002']);
    }

    public function test_unknown_location_id_fails_the_record(): void
    {
        $payload = [
            [
                'location_id'   => 'LOC-001',
                'location_name' => "Lucky's Tavern",
                'machine_id'    => 'VGT-1001',
                'report_date'   => '2026-03-01',
                'cash_in'       => 1280.50,
                'voucher_in'    => 245.00,
                'voucher_out'   => 560.00,
                'net_revenue'   => 965.50,
            ],
            [
                'location_id'   => 'LOC-UNKNOWN',
                'location_name' => 'Ghost Location',
                'machine_id'    => 'VGT-9999',
                'report_date'   => '2026-03-01',
                'cash_in'       => 100.00,
                'voucher_in'    => 0.00,
                'voucher_out'   => 0.00,
                'net_revenue'   => 100.00,
            ],
        ];

        $response = $this->postJson('/api/revenue/import', $payload);

        $response->assertStatus(200);

        $data = $response->json();
        $this->assertSame(1, $data['imported']);
        $this->assertCount(1, $data['errors']);
        $this->assertStringContainsString('LOC-UNKNOWN', $data['errors'][0]['reason']['location_id'][0]);

        $this->assertDatabaseCount('revenue_records', 1);
        $this->assertDatabaseMissing('revenue_records', ['location_id' => 'LOC-UNKNOWN']);
    }

    public function test_invalid_record_error_includes_field_specific_messages(): void
    {
        $payload = [
            [
                'location_id'   => 'LOC-001',
                'location_name' => "Lucky's Tavern",
                'machine_id'    => 'VGT-1001',
                'report_date'   => 'bad-date',
                'cash_in'       => 100.00,
                'voucher_in'    => 0,
                'voucher_out'   => 0,
                'net_revenue'   => 100.00,
            ],
        ];

        $response = $this->postJson('/api/revenue/import', $payload);

        $response->assertStatus(200);
        $errors = $response->json('errors');
        $this->assertCount(1, $errors);
        $this->assertArrayHasKey('report_date', $errors[0]['reason']);
    }

    public function test_non_array_body_returns_422(): void
    {
        $response = $this->postJson('/api/revenue/import', ['location_id' => 'LOC-001']);

        $response->assertStatus(422);
    }

    public function test_http_status_is_200_even_on_partial_failure(): void
    {
        $payload = [
            [
                'location_id'   => 'LOC-001',
                'location_name' => "Lucky's Tavern",
                'machine_id'    => 'VGT-1001',
                'report_date'   => '2026-03-01',
                'cash_in'       => 100.00,
                'voucher_in'    => 0,
                'voucher_out'   => 0,
                'net_revenue'   => 100.00,
            ],
            [
                'location_id'   => '',
                'location_name' => '',
                'machine_id'    => '',
                'report_date'   => '',
                'cash_in'       => 0,
                'voucher_in'    => 0,
                'voucher_out'   => 0,
                'net_revenue'   => 0,
            ],
        ];

        $response = $this->postJson('/api/revenue/import', $payload);
        $response->assertStatus(200);
    }
}
