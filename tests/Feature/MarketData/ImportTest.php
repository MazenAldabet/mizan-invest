<?php

namespace Tests\Feature\MarketData;

use App\Domain\MarketData\TiingoClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_sec_and_tiingo_imports_are_repeatable_and_preserve_price_revisions(): void
    {
        config(['research.sec_user_agent' => 'Test example@example.com', 'research.tiingo.token' => 'test-token']);

        $price = [
            'date' => '2025-01-02T00:00:00.000Z',
            'open' => 10, 'high' => 12, 'low' => 9, 'close' => 11, 'volume' => 100,
            'adjClose' => 11, 'divCash' => 0, 'splitFactor' => 1,
        ];
        Http::fake([
            'www.sec.gov/*' => Http::response([
                'fields' => ['cik', 'name', 'ticker', 'exchange'],
                'data' => [[100001, 'Test Company', 'TEST', 'Nasdaq']],
            ]),
            'api.tiingo.com/*' => Http::sequence()
                ->push([$price])
                ->push([$price])
                ->push([array_replace($price, ['close' => 12])])
                ->push([$price]),
        ]);

        $this->artisan('market:import-sec', ['symbols' => ['TEST']])->assertSuccessful();
        $this->artisan('market:import-sec', ['symbols' => ['TEST']])->assertSuccessful();
        $this->assertDatabaseCount('securities', 1);

        $arguments = ['symbol' => 'TEST', '--start' => '2025-01-01', '--end' => '2025-01-03'];
        $this->artisan('market:import-tiingo', $arguments)->assertSuccessful();
        $this->artisan('market:import-tiingo', $arguments)->assertSuccessful();
        $this->assertDatabaseCount('price_bars', 1);
        $this->artisan('market:import-tiingo', $arguments)->assertSuccessful();
        $this->assertDatabaseCount('price_bars', 2);
        $this->artisan('market:import-tiingo', $arguments)->assertSuccessful();
        $this->assertDatabaseCount('price_bars', 3);
        $this->assertDatabaseCount('sharia_assessments', 0);
        $this->assertSame('tiingo', DB::table('price_bars')->oldest('id')->value('provider'));
    }

    public function test_tiingo_budget_prevents_a_second_http_request(): void
    {
        config(['research.tiingo.token' => 'test-token', 'research.tiingo.hourly_limit' => 1]);
        Http::fake(['api.tiingo.com/*' => Http::response([])]);
        $client = app(TiingoClient::class);
        $client->dailyPrices('TEST', '2025-01-01', '2025-01-03');

        try {
            $client->dailyPrices('TEST', '2025-01-01', '2025-01-03');
            $this->fail('Expected a quota exception.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('budget exhausted', $exception->getMessage());
        }

        Http::assertSentCount(1);
    }

    public function test_tiingo_budget_reserves_unique_symbols_and_allows_repeated_existing_symbols(): void
    {
        config(['research.tiingo.token' => 'test-token', 'research.tiingo.monthly_symbol_limit' => 1]);
        Http::fake(['api.tiingo.com/*' => Http::response([])]);
        $client = app(TiingoClient::class);
        $client->dailyPrices('TEST', '2025-01-01', '2025-01-03');
        $client->dailyPrices('TEST', '2025-01-02', '2025-01-03');

        try {
            $client->dailyPrices('OTHER', '2025-01-01', '2025-01-03');
            $this->fail('Expected the monthly distinct-symbol quota to apply.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('unique-symbol budget exhausted', $exception->getMessage());
        }
        Http::assertSentCount(2);
        $this->assertDatabaseCount('provider_requests', 2);
    }
}
