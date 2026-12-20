<?php

namespace Tests\Feature\MarketData;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ScreenerTest extends TestCase
{
    use RefreshDatabase;

    public function test_screener_requires_authentication(): void
    {
        $this->get(route('screener'))->assertRedirect(route('login'));
    }

    public function test_only_current_reviewed_passes_under_selected_policy_are_visible(): void
    {
        config(['research.sharia_policy' => 'reviewed-test']);
        $policy = DB::table('methodology_versions')->insertGetId([
            'family' => 'sharia',
            'version' => 'reviewed-test',
            'status' => 'approved',
            'approved_at' => now()->subDays(2),
            'effective_at' => now()->subDay(),
            'review_reference' => 'test-only',
        ]);

        $eligible = $this->security('TESTA');
        $expired = $this->security('TESTB');
        $superseded = $this->security('TESTC');
        $unknown = $this->security('TESTD');
        $unreviewed = $this->security('TESTE');

        $this->assessment($eligible, $policy);
        $this->assessment($expired, $policy, ['expires_at' => now()->subSecond()]);
        $this->assessment($superseded, $policy);
        $this->assessment($superseded, $policy, ['status' => 'fail', 'evaluated_at' => now()]);
        $this->assessment($unreviewed, $policy, ['reviewed_at' => null]);

        $this->actingAs(User::factory()->create())
            ->get(route('screener'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('screener')
                ->where('stocks.total', 1)
                ->where('stocks.data.0.ticker', 'TESTA'));

        $this->get(route('screener', ['q' => 'TESTC']))
            ->assertInertia(fn (Assert $page) => $page->where('stocks.total', 0));

        config(['research.sharia_policy' => null]);
        $this->get(route('screener'))
            ->assertInertia(fn (Assert $page) => $page->where('stocks.total', 0));
    }

    private function security(string $ticker): int
    {
        $issuer = DB::table('issuers')->insertGetId(['cik' => (string) crc32($ticker), 'legal_name' => $ticker]);

        return DB::table('securities')->insertGetId([
            'issuer_id' => $issuer,
            'ticker' => $ticker,
            'exchange' => 'Nasdaq',
            'source_url' => 'https://www.sec.gov/',
            'reference_known_at' => now(),
        ]);
    }

    /** @param array<string, mixed> $overrides */
    private function assessment(int $security, int $policy, array $overrides = []): void
    {
        DB::table('sharia_assessments')->insert(array_replace([
            'security_id' => $security,
            'methodology_version_id' => $policy,
            'status' => 'pass',
            'evaluated_at' => now()->subMinute(),
            'expires_at' => now()->addDay(),
            'reviewed_at' => now(),
            'review_reference' => 'test-review',
            'evidence' => json_encode(['fixture' => true]),
        ], $overrides));
    }
}
