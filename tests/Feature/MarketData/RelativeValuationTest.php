<?php

namespace Tests\Feature\MarketData;

use App\Domain\Analytics\OpportunityRanker;
use App\Domain\Analytics\RelativeValuationPublisher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RelativeValuationTest extends TestCase
{
    use RefreshDatabase;

    public function test_relative_valuation_requires_five_distinct_eligible_industry_peers_and_is_idempotent(): void
    {
        config(['research.sharia_policy' => 'test-policy', 'research.analytics_token' => 'fixture-token']);
        $policy = DB::table('methodology_versions')->insertGetId([
            'family' => 'sharia', 'version' => 'test-policy', 'status' => 'approved',
            'approved_at' => now()->subDay(), 'effective_at' => now()->subDay(), 'review_reference' => 'test review',
        ]);
        $end = now()->toImmutable()->subDays(45);
        $priceDay = now()->toImmutable()->subDay();
        for ($i = 1; $i <= 6; $i++) {
            $issuer = DB::table('issuers')->insertGetId(['cik' => (string) (100001 + $i), 'legal_name' => "Fixture {$i}", 'sic_code' => '3571']);
            $security = DB::table('securities')->insertGetId([
                'issuer_id' => $issuer, 'ticker' => "TEST{$i}", 'exchange' => 'Nasdaq',
                'source_url' => 'https://example.com/', 'reference_known_at' => now(),
            ]);
            DB::table('sharia_assessments')->insert([
                'security_id' => $security, 'methodology_version_id' => $policy, 'status' => 'pass',
                'evaluated_at' => now()->subDay(), 'expires_at' => now()->addDay(),
                'reviewed_at' => now(), 'review_reference' => 'test review', 'evidence' => '{}',
            ]);
            $filing = DB::table('filings')->insertGetId([
                'issuer_id' => $issuer, 'accession' => "000010000{$i}-26-000001", 'form_type' => '10-K',
                'filed_date' => $end->addDays(30)->toDateString(), 'report_date' => $end->toDateString(), 'source_url' => 'https://example.com/',
            ]);
            DB::table('financial_facts')->insert([
                'issuer_id' => $issuer, 'filing_id' => $filing, 'taxonomy' => 'us-gaap', 'source_tag' => 'EarningsPerShareDiluted',
                'metric_code' => 'diluted_eps', 'unit' => 'USD/shares', 'period_start' => $end->subYear()->addDay()->toDateString(),
                'period_end' => $end->toDateString(), 'value' => 2, 'recorded_at' => now(),
                'source_url' => 'https://example.com/', 'content_hash' => hash('sha256', "eps{$i}"),
            ]);
            $bars = [];
            for ($date = $end; $date <= $priceDay; $date = $date->addDay()) {
                if ($date->isWeekend() && $date != $priceDay) {
                    continue;
                }
                $bars[] = [
                    'security_id' => $security, 'session_date' => $date->toDateString(), 'provider' => 'tiingo',
                    'open' => 10, 'high' => 11, 'low' => 9, 'close' => 10, 'volume' => 100, 'split_factor' => 1,
                    'known_at' => now(), 'source_url' => 'https://example.com/', 'revision' => 1,
                    'content_hash' => hash('sha256', "{$i}-".$date->toDateString()),
                ];
            }
            DB::table('price_bars')->insert($bars);
        }

        Http::fake(['*/v1/relative-pe' => Http::response(['method' => 'relative-pe-annual-v1', 'fair_value' => '20', 'peer_median_pe' => '10', 'peer_count' => 5])]);
        $publisher = app(RelativeValuationPublisher::class);
        $this->assertSame(6, $publisher->refresh());
        $this->assertSame(0, $publisher->refresh());
        Http::assertSentCount(6);
        $this->assertDatabaseCount('valuation_runs', 6);
        $this->assertCount(6, app(OpportunityRanker::class)->top());
        config(['research.max_share_price_usd' => '10']);
        $this->assertSame([], app(OpportunityRanker::class)->top());
        config(['research.max_share_price_usd' => '10.01']);
        $this->assertCount(6, app(OpportunityRanker::class)->top());
        config(['research.max_share_price_usd' => '50']);
        DB::table('securities')->where('ticker', 'TEST6')->update(['active' => false]);
        $this->assertSame([], app(OpportunityRanker::class)->top());
    }
}
