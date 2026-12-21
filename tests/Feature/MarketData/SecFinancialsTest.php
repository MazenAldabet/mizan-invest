<?php

namespace Tests\Feature\MarketData;

use App\Domain\MarketData\FinancialStatementReader;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SecFinancialsTest extends TestCase
{
    use RefreshDatabase;

    public function test_sec_facts_are_reproducible_and_statement_uses_standalone_quarter_only(): void
    {
        config(['research.sec_user_agent' => 'Mizan test contact@example.com']);
        $issuerId = DB::table('issuers')->insertGetId(['cik' => '0000100001', 'legal_name' => 'Fixture Company']);
        $securityId = DB::table('securities')->insertGetId([
            'issuer_id' => $issuerId, 'ticker' => 'TEST', 'exchange' => 'Nasdaq',
            'source_url' => 'https://www.sec.gov/', 'reference_known_at' => now(),
        ]);
        $annual = ['start' => '2024-10-01', 'end' => '2025-09-30', 'val' => 1000, 'accn' => '0000100001-25-000001', 'fy' => 2025, 'fp' => 'FY', 'form' => '10-K', 'filed' => '2025-11-01'];
        $quarter = ['start' => '2026-01-01', 'end' => '2026-03-31', 'val' => 300, 'accn' => '0000100001-26-000001', 'fy' => 2026, 'fp' => 'Q2', 'form' => '10-Q', 'filed' => '2026-04-30'];
        $cumulative = [...$quarter, 'start' => '2025-10-01', 'val' => 600];
        Http::fake([
            'data.sec.gov/api/xbrl/companyfacts/*' => Http::response([
                'cik' => 100001,
                'facts' => ['us-gaap' => [
                    'Revenues' => ['units' => ['USD' => [$annual, $quarter, $cumulative]]],
                    'Assets' => ['units' => ['USD' => [[...array_diff_key($annual, ['start' => true]), 'val' => 2000]]]],
                    'NetCashProvidedByUsedInOperatingActivities' => ['units' => ['USD' => [$cumulative]]],
                ]],
            ]),
            'data.sec.gov/submissions/*' => Http::response([
                'cik' => '0000100001',
                'filings' => ['recent' => [
                    'accessionNumber' => [$annual['accn'], $quarter['accn']],
                    'reportDate' => [$annual['end'], $quarter['end']],
                    'acceptanceDateTime' => ['2025-11-01T16:00:00Z', '2026-04-30T16:00:00Z'],
                ]],
            ]),
        ]);

        $this->artisan('market:import-financials', ['symbol' => 'TEST'])->assertSuccessful();
        $this->artisan('market:import-financials', ['symbol' => 'TEST'])->assertSuccessful();

        $this->assertDatabaseCount('filings', 2);
        $this->assertDatabaseCount('financial_facts', 5);
        $this->assertNotNull(DB::table('filings')->first()->accepted_at);
        $reader = app(FinancialStatementReader::class);
        $annualStatement = $reader->latest($issuerId);
        $quarterlyStatement = $reader->latest($issuerId, true);
        $this->assertEquals(1000, collect($annualStatement['lines'])->firstWhere('code', 'revenue')['value']);
        $this->assertEquals(2000, collect($annualStatement['lines'])->firstWhere('code', 'assets')['value']);
        $this->assertEquals(300, collect($quarterlyStatement['lines'])->firstWhere('code', 'revenue')['value']);
        $this->assertNull(collect($quarterlyStatement['lines'])->firstWhere('code', 'operating_cash_flow')['value']);

        $this->actingAs(User::factory()->create())->get(route('stock', $securityId))->assertNotFound();
    }
}
