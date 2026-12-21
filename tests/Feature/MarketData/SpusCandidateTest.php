<?php

namespace Tests\Feature\MarketData;

use App\Jobs\RefreshCandidateData;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SpusCandidateTest extends TestCase
{
    use RefreshDatabase;

    public function test_official_snapshot_excludes_cash_and_unresolved_assets_and_queues_only_matched_candidates(): void
    {
        config(['research.sec_user_agent' => 'Mizan test contact@example.com']);
        $date = now()->subDay()->format('m/d/Y');
        $csv = "Date,Account,StockTicker,CUSIP,Price\n{$date},SPUS,TEST,123456789,10\n{$date},SPUS,MISSING,223456789,12\n{$date},SPUS,Cash&Other,,1\n{$date},SPUS,TEST,123456789,10\n";
        Http::fake([
            'www.sp-funds.com/*' => Http::response($csv),
            'www.sec.gov/*' => Http::response([
                'fields' => ['cik', 'name', 'ticker', 'exchange'],
                'data' => [[100001, 'Test Company', 'TEST', 'Nasdaq']],
            ]),
        ]);

        $this->artisan('market:import-spus', ['--dry-run' => true])->assertSuccessful();
        $this->assertDatabaseCount('candidate_snapshots', 0);
        $this->artisan('market:import-spus')->assertSuccessful();
        $this->artisan('market:import-spus')->assertSuccessful();
        $this->assertDatabaseCount('candidate_snapshots', 1);
        $this->assertDatabaseCount('candidate_memberships', 2);
        $this->assertDatabaseHas('candidate_snapshots', ['source' => 'SPUS', 'source_rows' => 4, 'excluded_rows' => 2]);
        $this->assertDatabaseHas('candidate_memberships', ['source_ticker' => 'MISSING', 'match_status' => 'not_found', 'security_id' => null]);
        $this->assertDatabaseCount('sharia_assessments', 0);

        Queue::fake();
        $this->artisan('market:queue-candidates', ['--limit' => 10])->assertSuccessful();
        Queue::assertPushed(RefreshCandidateData::class, 2);

        $this->actingAs(User::factory()->create())->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->where('summary.sourcedCandidates', 1)->where('summary.eligible', 0));
        $this->get(route('screener'))->assertInertia(fn (Assert $page) => $page->where('stocks.total', 0));
    }

    public function test_price_refresh_job_persists_observations_and_status(): void
    {
        config(['research.sec_user_agent' => 'Mizan test contact@example.com', 'research.tiingo.token' => 'fixture-token']);
        $sourceDate = now()->subDay()->format('m/d/Y');
        $priceDate = now('America/New_York')->subDays(3)->toDateString();
        Http::fake([
            'www.sp-funds.com/*' => Http::response("Date,Account,StockTicker,CUSIP,Price\n{$sourceDate},SPUS,TEST,123456789,10\n"),
            'www.sec.gov/*' => Http::response(['fields' => ['cik', 'name', 'ticker', 'exchange'], 'data' => [[100001, 'Fixture', 'TEST', 'Nasdaq']]]),
            'api.tiingo.com/*' => Http::response([['date' => $priceDate.'T00:00:00Z', 'open' => 10, 'high' => 12, 'low' => 9, 'close' => 11, 'volume' => 100, 'splitFactor' => 1]]),
        ]);
        $this->artisan('market:import-spus')->assertSuccessful();
        $securityId = DB::table('securities')->value('id');
        $job = new RefreshCandidateData($securityId, 'prices');
        app()->call([$job, 'handle']);
        $this->assertDatabaseCount('price_bars', 1);
        $this->assertDatabaseHas('data_sync_statuses', ['security_id' => $securityId, 'dataset' => 'prices', 'status' => 'succeeded', 'rows_added' => 1]);
        app()->call([$job, 'handle']);
        $this->assertDatabaseCount('price_bars', 1);
        $this->assertDatabaseHas('data_sync_statuses', ['security_id' => $securityId, 'dataset' => 'prices', 'status' => 'succeeded', 'rows_added' => 0]);
    }
}
