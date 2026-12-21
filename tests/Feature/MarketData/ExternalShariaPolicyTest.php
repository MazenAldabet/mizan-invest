<?php

namespace Tests\Feature\MarketData;

use App\Domain\Compliance\SpusExternalEligibility;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ExternalShariaPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_external_holdings_policy_is_explicit_current_and_revocable(): void
    {
        $issuer = DB::table('issuers')->insertGetId(['cik' => '0000100001', 'legal_name' => 'Fixture Company']);
        $security = DB::table('securities')->insertGetId([
            'issuer_id' => $issuer, 'ticker' => 'TEST', 'exchange' => 'Nasdaq',
            'source_url' => 'https://example.com/', 'reference_known_at' => now(),
        ]);
        $snapshot = DB::table('candidate_snapshots')->insertGetId([
            'source' => 'SPUS', 'as_of' => now()->subDay()->toDateString(), 'source_url' => 'https://example.com/',
            'content_hash' => str_repeat('a', 64), 'source_rows' => 1, 'excluded_rows' => 0, 'observed_at' => now(),
        ]);
        DB::table('candidate_memberships')->insert([
            'candidate_snapshot_id' => $snapshot, 'security_id' => $security, 'source_ticker' => 'TEST',
            'position' => 1, 'match_status' => 'matched',
        ]);

        $this->actingAs(User::factory()->create());
        config(['research.sharia_policy' => null]);
        $this->get(route('screener'))->assertInertia(fn (Assert $page) => $page->where('stocks.total', 0));

        config(['research.sharia_policy' => SpusExternalEligibility::VERSION]);
        $this->get(route('screener'))->assertInertia(fn (Assert $page) => $page->where('externalPolicy', true)->where('stocks.total', 1));
        $this->get(route('stock', $security))->assertInertia(fn (Assert $page) => $page->where('eligibilityEvidence.source', 'SPUS disclosed holdings'));
        $this->assertDatabaseCount('sharia_assessments', 0);

        $this->travel(9)->days();
        $this->get(route('screener'))->assertInertia(fn (Assert $page) => $page->where('stocks.total', 0));
        $this->get(route('stock', $security))->assertNotFound();
        $this->travelBack();

        DB::table('candidate_snapshots')->insert([
            'source' => 'SPUS', 'as_of' => now()->toDateString(), 'source_url' => 'https://example.com/',
            'content_hash' => str_repeat('b', 64), 'source_rows' => 1, 'excluded_rows' => 0, 'observed_at' => now(),
        ]);
        $this->get(route('screener'))->assertInertia(fn (Assert $page) => $page->where('stocks.total', 0));
        $this->get(route('stock', $security))->assertNotFound();
    }
}
