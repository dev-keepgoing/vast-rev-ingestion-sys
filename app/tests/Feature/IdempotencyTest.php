<?php

namespace Tests\Feature;

use Database\Seeders\LocationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IdempotencyTest extends TestCase
{
    use RefreshDatabase;

    private array $payload;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(LocationSeeder::class);
        $this->payload = json_decode(
            file_get_contents(base_path('data/sample_import.json')),
            true,
        );
    }

    public function test_first_import_creates_all_records(): void
    {
        $response = $this->postJson('/api/revenue/import', $this->payload);

        $response->assertStatus(200)
            ->assertJson([
                'imported' => 14,
                'updated'  => 0,
                'skipped'  => 0,
                'errors'   => [],
            ]);

        $this->assertDatabaseCount('revenue_records', 14);
    }

    public function test_second_import_of_same_data_skips_all_records(): void
    {
        $this->postJson('/api/revenue/import', $this->payload);
        $response = $this->postJson('/api/revenue/import', $this->payload);

        $response->assertStatus(200)
            ->assertJson([
                'imported' => 0,
                'updated'  => 0,
                'skipped'  => 14,
                'errors'   => [],
            ]);
    }

    public function test_second_import_does_not_duplicate_revenue_records(): void
    {
        $this->postJson('/api/revenue/import', $this->payload);
        $this->postJson('/api/revenue/import', $this->payload);

        $this->assertDatabaseCount('revenue_records', 14);
    }

    public function test_updated_data_triggers_update_not_duplicate(): void
    {
        $this->postJson('/api/revenue/import', $this->payload);

        $modifiedPayload = $this->payload;
        $modifiedPayload[0]['net_revenue'] = 999.99;

        $response = $this->postJson('/api/revenue/import', $modifiedPayload);

        $response->assertStatus(200)
            ->assertJson([
                'imported' => 0,
                'updated'  => 1,
                'skipped'  => 13,
                'errors'   => [],
            ]);

        $this->assertDatabaseCount('revenue_records', 14);

        $updated = \App\Models\RevenueRecord::where('location_id', $modifiedPayload[0]['location_id'])
            ->where('machine_id', $modifiedPayload[0]['machine_id'])
            ->whereDate('report_date', $modifiedPayload[0]['report_date'])
            ->first();

        $this->assertNotNull($updated);
        $this->assertEquals('999.99', $updated->net_revenue);
    }
}
