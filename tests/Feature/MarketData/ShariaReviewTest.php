<?php

namespace Tests\Feature\MarketData;

use App\Domain\Analytics\AnalyticsClient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ShariaReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_provisional_assessment_requires_approved_policy_and_review_before_publication(): void
    {
        config(['research.analytics_token' => 'fixture-token', 'research.sharia_policy' => AnalyticsClient::SHARIA_VERSION]);
        $issuerId = DB::table('issuers')->insertGetId(['cik' => '0000100001', 'legal_name' => 'Fixture Company']);
        $securityId = DB::table('securities')->insertGetId([
            'issuer_id' => $issuerId, 'ticker' => 'TEST', 'exchange' => 'Nasdaq',
            'source_url' => 'https://www.sec.gov/', 'reference_known_at' => now(),
        ]);
        $snapshotId = DB::table('candidate_snapshots')->insertGetId([
            'source' => 'SPUS', 'as_of' => now()->toDateString(), 'source_url' => 'https://example.com/',
            'content_hash' => str_repeat('a', 64), 'source_rows' => 1, 'excluded_rows' => 0, 'observed_at' => now(),
        ]);
        DB::table('candidate_memberships')->insert([
            'candidate_snapshot_id' => $snapshotId, 'security_id' => $securityId,
            'source_ticker' => 'TEST', 'position' => 1, 'match_status' => 'matched',
        ]);

        $checks = array_fill_keys(['activity', 'nonpermitted_income', 'debt', 'cash_and_interest_securities', 'receivables'], ['status' => 'pass']);
        Http::fake([
            '*/v1/sharia' => Http::response([
                'method' => AnalyticsClient::SHARIA_VERSION,
                'status' => 'pass', 'requires_review' => true, 'checks' => $checks,
            ]),
            '*/v1/dcf' => Http::response([
                'method' => 'fcff-v1', 'fair_value' => '10.78', 'equity_value' => '107.77',
                'enterprise_value' => '122.77', 'discounted_terminal_value' => '84.86',
            ]),
        ]);

        $values = ['activity' => 'pass', 'nonpermitted_income' => '1', 'total_income' => '100', 'debt' => '20', 'cash_and_interest_securities' => '10', 'receivables' => '10', 'average_market_cap' => '100'];
        $evidence = ['as_of' => now()->toDateString(), ...$values, 'sources' => array_fill_keys(array_keys($values), [['url' => 'https://example.com/fixture', 'reference' => 'Synthetic test evidence']])];
        $file = tempnam(sys_get_temp_dir(), 'mizan-evidence-');
        file_put_contents($file, json_encode($evidence, JSON_THROW_ON_ERROR));

        try {
            $this->artisan('sharia:evaluate', ['symbol' => 'TEST', 'evidence' => $file])->assertSuccessful();
        } finally {
            unlink($file);
        }

        $id = DB::table('sharia_assessments')->value('id');
        $this->actingAs(User::factory()->create())->get(route('screener'))->assertInertia(fn (Assert $page) => $page->where('stocks.total', 0));
        $this->artisan('sharia:review', ['assessment' => $id, '--review-reference' => 'Fixture reviewer'])->assertFailed();

        $this->artisan('sharia:register-policy', ['--approve-with' => 'Fixture policy review'])->assertSuccessful();
        $this->get(route('screener'))->assertInertia(fn (Assert $page) => $page->where('stocks.total', 0));
        $this->artisan('sharia:review', ['assessment' => $id, '--review-reference' => 'Fixture reviewer'])->assertSuccessful();

        $this->get(route('screener'))->assertInertia(fn (Assert $page) => $page->where('stocks.total', 1));
        $this->get(route('stock', $securityId))->assertInertia(fn (Assert $page) => $page->component('stock')->where('stock.ticker', 'TEST'));
        $this->assertDatabaseCount('sharia_assessments', 2);

        $assumptions = [
            'as_of' => now()->toDateString(),
            'sources' => [['url' => 'https://example.com/fixture', 'reference' => 'Synthetic valuation assumptions']],
            'inputs' => [
                'cash_flows' => ['10', '10', '10', '10', '10'],
                'terminal_cash_flow' => '10.25', 'wacc' => '0.10', 'terminal_growth' => '0.025',
                'nonoperating_assets' => '5', 'debt' => '20', 'other_claims' => '0', 'diluted_shares' => '10',
            ],
        ];
        $valuationFile = tempnam(sys_get_temp_dir(), 'mizan-dcf-');
        file_put_contents($valuationFile, json_encode($assumptions, JSON_THROW_ON_ERROR));
        try {
            $this->artisan('valuation:dcf', ['symbol' => 'TEST', 'assumptions' => $valuationFile])->assertSuccessful();
            $this->artisan('valuation:dcf', ['symbol' => 'TEST', 'assumptions' => $valuationFile])->assertSuccessful();
        } finally {
            unlink($valuationFile);
        }
        $this->assertDatabaseCount('valuation_runs', 1);
        DB::table('price_bars')->insert([
            'security_id' => $securityId, 'session_date' => now()->subDay()->toDateString(),
            'provider' => 'tiingo', 'open' => 8, 'high' => 9, 'low' => 7, 'close' => 8, 'volume' => 100,
            'source_url' => 'https://example.com/fixture', 'known_at' => now(), 'revision' => 1,
            'content_hash' => str_repeat('b', 64),
        ]);
        $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
            ->has('opportunities', 1)->where('opportunities.0.ticker', 'TEST'));

        $this->get(route('stock', $securityId))->assertInertia(fn (Assert $page) => $page->where('valuation.result.fair_value', '10.78'));
    }
}
