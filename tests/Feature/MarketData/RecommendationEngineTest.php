<?php

namespace Tests\Feature\MarketData;

use App\Domain\Compliance\SpusExternalEligibility;
use App\Domain\Recommendations\RecommendationBacktest;
use App\Domain\Recommendations\RecommendationPerformance;
use App\Domain\Recommendations\RecommendationPublisher;
use App\Domain\Recommendations\SharePriceLimit;
use App\Jobs\RunRecommendationBacktest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RecommendationEngineTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_price_limit_is_exclusive(): void
    {
        config(['research.max_share_price_usd' => '50']);
        $this->assertTrue(SharePriceLimit::allows('49.99'));
        $this->assertFalse(SharePriceLimit::allows('50.00'));
        $this->assertFalse(SharePriceLimit::allows('50.01'));
    }

    public function test_publication_is_idempotent_sharia_gated_and_performance_uses_future_sessions(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 22)->setTime(23, 0));
        config(['research.sharia_policy' => SpusExternalEligibility::VERSION, 'research.analytics_token' => 'fixture']);
        $user = User::factory()->create();
        config(['research.operator_email' => $user->email]);
        $this->actingAs($user);
        $issuer = DB::table('issuers')->insertGetId(['cik' => '0000100001', 'legal_name' => 'Fixture']);
        $security = DB::table('securities')->insertGetId(['issuer_id' => $issuer, 'ticker' => 'TEST', 'exchange' => 'Nasdaq', 'source_url' => 'https://example.com', 'reference_known_at' => now()->subDay()]);
        $snapshot = DB::table('candidate_snapshots')->insertGetId(['source' => 'SPUS', 'as_of' => now()->toDateString(), 'source_url' => 'https://example.com', 'content_hash' => str_repeat('a', 64), 'source_rows' => 1, 'excluded_rows' => 0, 'observed_at' => now()]);
        DB::table('candidate_memberships')->insert(['candidate_snapshot_id' => $snapshot, 'security_id' => $security, 'source_ticker' => 'TEST', 'position' => 1, 'match_status' => 'matched']);
        for ($date = now()->subDays(180); $date < now(); $date = $date->addDay()) {
            if (! $date->isWeekend()) {
                $this->price($security, $date->toDateString());
            }
        }
        // A future session must not be visible at the publication cutoff.
        $this->price($security, now()->addDay()->toDateString());
        Http::fake([
            '*/v1/recommendations' => Http::response(['method' => 'recommendation-v1', 'signals' => [['strategy' => 'short', 'score' => '79.5', 'qualifies' => true, 'stop_distance' => '.05', 'max_allocation' => '.05', 'metrics' => ['risk' => 'lower'], 'components' => ['momentum20' => ['score' => '80', 'weight' => 35], 'stability' => ['score' => '90', 'weight' => 20]], 'horizon' => 20]]]),
            '*/v1/recommendations/simulate' => Http::response(['method' => 'recommendation-v1', 'status' => 'open', 'net_return' => '-.003', 'sessions' => 0]),
        ]);
        $publisher = app(RecommendationPublisher::class);
        config(['research.max_share_price_usd' => '10']);
        $this->assertSame(0, $publisher->publish());
        config(['research.max_share_price_usd' => '50']);
        $this->assertSame(1, $publisher->publish());
        $this->assertSame(0, $publisher->publish());
        $this->assertDatabaseCount('stock_recommendations', 1);
        $this->get(route('recommendations.index', ['strategy' => 'short']))->assertInertia(fn (Assert $page) => $page->has('signals', 1)->where('signals.0.ticker', 'TEST'));
        $this->get(route('recommendations.index', ['strategy' => 'long']))->assertInertia(fn (Assert $page) => $page->has('signals', 0)->has('watch', 1)->where('watch.0.ticker', 'TEST')->where('watch.0.score', null)->where('coverage.affordable', 1));
        DB::table('stock_recommendations')->update(['qualifies' => false]);
        $this->get(route('recommendations.index', ['strategy' => 'short']))->assertInertia(fn (Assert $page) => $page->has('signals', 0)->has('watch', 1)->where('watch.0.score', fn ($score) => (float) $score === 79.5)->where('coverage.evaluated', 1)->where('coverage.qualified', 0));
        DB::table('stock_recommendations')->update(['qualifies' => true]);
        config(['research.max_share_price_usd' => '10']);
        $this->get(route('recommendations.index', ['strategy' => 'short']))->assertInertia(fn (Assert $page) => $page->has('signals', 0)->has('history', 0));
        config(['research.max_share_price_usd' => '50']);
        config(['research.openai_key' => 'test-api-key', 'research.openai_model' => 'test-model']);
        Http::fake(['https://api.openai.com/v1/responses' => Http::response(['status' => 'completed', 'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => json_encode(['primary_factor' => 'momentum20', 'secondary_factor' => 'stability', 'primary_risk' => 'volatility'])]]]]])]);
        $id = DB::table('stock_recommendations')->value('id');
        $this->post(route('recommendations.explain', $id))->assertRedirect();
        $this->assertDatabaseHas('recommendation_explanations', ['stock_recommendation_id' => $id, 'model' => 'test-model']);
        $this->post(route('recommendations.explain', $id))->assertRedirect();
        $this->assertDatabaseCount('recommendation_explanations', 1);
        $this->assertSame(0, app(RecommendationPerformance::class)->refresh());
        $this->travel(1)->days();
        $this->assertSame(1, app(RecommendationPerformance::class)->refresh());
        $this->assertDatabaseHas('recommendation_outcomes', ['status' => 'open']);
        $stored = DB::table('stock_recommendations')->first();
        $skip = app(RecommendationPerformance::class)->replay($stored, now()->toImmutable(), '10');
        $this->assertSame('skipped', $skip['result']['status']);
        $this->assertSame('10', $skip['result']['max_share_price_usd']);
        $result = app(RecommendationBacktest::class)->run('2026-12-22', '2026-12-22', 'short', SpusExternalEligibility::VERSION, '2026-12-23');
        $this->assertSame(1, $result['signals']);
        config(['research.max_share_price_usd' => '10']);
        $excluded = app(RecommendationBacktest::class)->run('2026-12-22', '2026-12-22', 'short', SpusExternalEligibility::VERSION, '2026-12-23');
        $this->assertSame(0, $excluded['signals']);
        config(['research.max_share_price_usd' => '50']);
        $early = app(RecommendationBacktest::class)->run('2026-12-22', '2026-12-22', 'short', SpusExternalEligibility::VERSION);
        $this->assertSame('pending', $early['trades'][0]['result']['status']);
        $this->assertSame(0, $result['completed']);
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/simulate') && $request['bars'][0]['date'] === '2026-12-23');
        DB::table('securities')->where('id', $security)->update(['active' => false]);
        $this->get(route('recommendations.index', ['strategy' => 'short']))->assertInertia(fn (Assert $page) => $page->has('signals', 0)->has('history', 1));
        Queue::fake();
        $this->post(route('recommendations.backtest'), ['strategy' => 'short', 'from' => '2026-12-22', 'to' => '2026-12-22', 'through' => '2026-12-23'])->assertRedirect();
        Queue::assertPushed(RunRecommendationBacktest::class);
        $runId = DB::table('recommendation_backtests')->value('id');
        (new RunRecommendationBacktest($runId))->handle(app(RecommendationBacktest::class));
        $this->assertDatabaseHas('recommendation_backtests', ['id' => $runId, 'status' => 'completed']);
        $this->get(route('recommendations.index', ['strategy' => 'short']))->assertInertia(fn (Assert $page) => $page->where('backtest.status', 'completed'));
        $this->actingAs(User::factory()->create())->get(route('recommendations.index', ['strategy' => 'short']))->assertInertia(fn (Assert $page) => $page->where('backtest', null));
        $this->actingAs(User::factory()->create())->post(route('recommendations.backtest'), ['strategy' => 'short', 'from' => '2026-12-22', 'to' => '2026-12-22', 'through' => '2026-12-23'])->assertForbidden();
    }

    private function price(int $security, string $date): void
    {
        DB::table('price_bars')->insert(['security_id' => $security, 'provider' => 'tiingo', 'session_date' => $date,
            'open' => 10, 'high' => 11, 'low' => 9, 'close' => 10, 'volume' => 1000000, 'split_factor' => 1, 'dividend' => 0,
            'known_at' => now(), 'source_url' => 'https://example.com', 'revision' => 1, 'content_hash' => hash('sha256', $date)]);
    }
}
