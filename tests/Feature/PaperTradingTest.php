<?php

namespace Tests\Feature;

use App\Domain\Compliance\SpusExternalEligibility;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PaperTradingTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private int $security;

    private int $snapshot;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->travelTo(now()->setDate(2026, 12, 22)->setTime(21, 30));
        $this->owner = User::factory()->create();
        $workspace = Workspace::create(['name' => 'Paper', 'owner_user_id' => $this->owner->id]);
        $workspace->members()->attach($this->owner->id, ['role' => 'owner']);
        config(['research.operator_email' => $this->owner->email, 'research.sharia_policy' => SpusExternalEligibility::VERSION]);
        $this->actingAs($this->owner);
        $issuer = DB::table('issuers')->insertGetId(['cik' => '0000100001', 'legal_name' => 'Fixture']);
        $this->security = DB::table('securities')->insertGetId([
            'issuer_id' => $issuer, 'ticker' => 'TEST', 'exchange' => 'Nasdaq',
            'source_url' => 'https://example.com', 'reference_known_at' => now()->subDay(),
        ]);
        $this->snapshot = DB::table('candidate_snapshots')->insertGetId([
            'source' => 'SPUS', 'as_of' => now()->toDateString(), 'observed_at' => now(), 'source_url' => 'https://example.com',
            'content_hash' => str_repeat('a', 64), 'source_rows' => 1, 'excluded_rows' => 0,
        ]);
        DB::table('candidate_memberships')->insert([
            'candidate_snapshot_id' => $this->snapshot, 'security_id' => $this->security,
            'source_ticker' => 'TEST', 'position' => 1, 'match_status' => 'matched',
        ]);
        $this->addPrice(20, 1);
    }

    private function addPrice(int $close, int $revision): void
    {
        DB::table('price_bars')->insert([
            'security_id' => $this->security, 'session_date' => now()->toDateString(), 'provider' => 'tiingo',
            'open' => $close, 'high' => $close, 'low' => $close, 'close' => $close, 'volume' => 10000,
            'revision' => $revision, 'source_url' => 'https://example.com', 'content_hash' => hash('sha256', (string) $revision),
            'known_at' => now(),
        ]);
    }

    /** @return array<string, int> */
    private function limits(): array
    {
        return [
            'capital' => 100000, 'buffer' => 10000, 'max_trade_loss' => 2500, 'max_daily_loss' => 3000,
            'max_weekly_loss' => 4000, 'max_drawdown' => 5000, 'max_positions' => 3,
            'max_instrument' => 30000, 'max_portfolio' => 70000, 'max_correlated' => 50000,
            'min_reward_bps' => 10000, 'max_spread_bps' => 100, 'slippage_bps' => 0, 'fee_bps' => 10,
            'min_liquidity' => 1, 'quote_ttl_seconds' => 60, 'max_losses' => 1, 'cooldown_minutes' => 60,
        ];
    }

    private function open(): void
    {
        $this->post('/trading/account', $this->limits())->assertRedirect('/trading')->assertSessionHasNoErrors();
    }

    private function orderUrl(string $action): string
    {
        $id = DB::table('paper_orders')->value('id');

        return "/trading/orders/{$id}/{$action}";
    }

    /** @return array<string, mixed> */
    private function quote(int $bid = 1999, int $liquidity = 10): array
    {
        return [
            'request_id' => (string) Str::uuid(), 'epoch' => 1, 'bid' => $bid, 'ask' => $bid + 1,
            'liquidity' => $liquidity, 'observed_at' => now()->format('Y-m-d\TH:i:s.v\Z'),
            'session_open' => true, 'news_clear' => true,
        ];
    }

    /** @return array<string, mixed> */
    private function buy(int $liquidity = 10): array
    {
        return $this->quote(1999, $liquidity) + [
            'security_id' => $this->security, 'quantity' => 10, 'limit' => 2000, 'stop' => 1800, 'target' => 2300,
        ];
    }

    public function test_owner_scope_and_validation(): void
    {
        $this->get('/trading')->assertInertia(fn (Assert $page) => $page->component('trading')->where('account', null));
        $this->post('/trading/account', array_replace($this->limits(), ['max_trade_loss' => 4000]))->assertSessionHasErrors('max_trade_loss');
        $this->open();
        $this->post('/trading/account', $this->limits())->assertSessionHasErrors('capital');
        $this->post('/trading/orders', array_replace($this->buy(), ['limit' => 5000]))->assertSessionHasErrors('limit');
        $this->post('/trading/orders', array_replace($this->buy(), ['session_open' => null]))->assertSessionHasErrors('session_open');
        $this->post('/trading/orders/1/execute')->assertNotFound();
        $this->delete(route('profile.destroy'), ['password' => 'password'])->assertSessionHasErrors('password');
        $this->actingAs(User::factory()->create())->get('/trading')->assertForbidden();
        $this->post('/trading/stop', $this->quote())->assertForbidden();
        $this->actingAs($this->owner);
        DB::table('memberships')->update(['role' => 'viewer']);
        $this->get('/trading')->assertForbidden();
    }

    public function test_partial_fills_and_replayed_request_preserve_accounting(): void
    {
        $this->open();
        $request = $this->buy(4);
        $this->post('/trading/orders', $request)->assertSessionHas('status', 'Partial paper entry');
        $this->post('/trading/orders', $request)->assertSessionHas('status', 'Partial paper entry');
        $this->post('/trading/orders', array_replace($request, ['quantity' => 9]))->assertStatus(409);
        $this->assertDatabaseCount('paper_events', 1);
        $this->get('/trading')->assertInertia(fn (Assert $page) => $page
            ->where('account.cash', 91992)->where('account.equity', 99988)->where('account.reserved', 12012)
            ->where('account.orders.0.status', 'partial')->where('account.orders.0.filled', 4)->has('candidates', 1));
        $this->travel(1)->seconds();
        $this->post($this->orderUrl('mark'), $this->quote())->assertSessionHas('status', 'Paper entry filled');
        $this->travel(1)->seconds();
        $this->post($this->orderUrl('mark'), $this->quote(2300, 3))->assertSessionHas('status', 'Partial paper exit');
        $this->travel(1)->seconds();
        $this->post($this->orderUrl('mark'), $this->quote(2200))->assertSessionHas('status', 'Paper position closed');
        $this->assertDatabaseHas('paper_orders', ['status' => 'closed', 'filled' => 0, 'remaining' => 0, 'cost' => 0, 'realized' => 2257]);
        $this->assertDatabaseHas('paper_accounts', ['cash' => 102257, 'equity' => 102257]);
        $this->assertEquals(2257, DB::table('paper_events')->sum('cash_delta'));
    }

    public function test_halt_cancels_pending_and_preserves_exit_across_requests(): void
    {
        $this->open();
        $this->post('/trading/orders', $this->buy(3))->assertSessionHas('status', 'Partial paper entry');
        $this->post('/trading/stop', $this->quote())->assertRedirect();
        $this->assertDatabaseHas('paper_accounts', ['halted' => true, 'epoch' => 2]);
        $this->assertDatabaseHas('paper_orders', ['filled' => 3, 'remaining' => 0, 'status' => 'open']);
        $this->travel(1)->seconds();
        $this->post('/trading/orders', array_replace($this->buy(), ['epoch' => 2]))->assertSessionHas('status', 'Account halted');
        $this->post($this->orderUrl('close'), array_replace($this->quote(), ['epoch' => 2]))->assertSessionHas('status', 'Paper position closed');
        $this->assertDatabaseHas('paper_accounts', ['halted' => true, 'epoch' => 2]);
        $this->assertDatabaseCount('paper_orders', 1);
    }

    public function test_stale_restricted_or_excessive_orders_cannot_reserve_cash(): void
    {
        $this->open();
        foreach ([
            ['observed_at' => now()->subMinutes(2)->format('Y-m-d\TH:i:s.v\Z')], ['observed_at' => now()->addMinute()->format('Y-m-d\TH:i:s.v\Z')],
            ['session_open' => false], ['news_clear' => false], ['ask' => 5000], ['ask' => 2040],
            ['quantity' => 20], ['target' => 2010], ['stop' => 1999], ['epoch' => 2],
        ] as $invalid) {
            $this->post('/trading/orders', array_replace($this->buy(), $invalid))->assertRedirect('/trading');
        }
        $this->addPrice(50, 2);
        $this->post('/trading/orders', $this->buy())->assertSessionHas('status', 'Current eligibility or affordable research price unavailable');
        $this->assertDatabaseCount('paper_orders', 0);
        $this->assertDatabaseHas('paper_accounts', ['cash' => 100000, 'equity' => 100000]);
        $this->assertDatabaseCount('paper_events', 11);
    }

    public function test_pending_order_loses_eligibility_before_fill(): void
    {
        $this->open();
        $this->post('/trading/orders', array_replace($this->buy(), ['ask' => 2001]))->assertSessionHas('status', 'Pending limit order');
        DB::table('candidate_memberships')->where('candidate_snapshot_id', $this->snapshot)->update(['match_status' => 'unresolved']);
        $this->travel(1)->seconds();
        $this->post($this->orderUrl('mark'), $this->quote())->assertRedirect();
        $this->assertDatabaseHas('paper_orders', ['status' => 'cancelled', 'filled' => 0, 'remaining' => 0]);
        $this->assertDatabaseHas('paper_accounts', ['cash' => 100000]);
    }

    public function test_gap_loss_latches_halt(): void
    {
        $this->open();
        $this->post('/trading/orders', $this->buy())->assertRedirect();
        $this->travel(1)->seconds();
        $this->post($this->orderUrl('mark'), $this->quote(1400))->assertRedirect();
        $this->assertDatabaseHas('paper_accounts', ['halted' => true, 'cash' => 93966]);
        $this->assertDatabaseHas('paper_orders', ['status' => 'closed', 'realized' => -6034]);
    }

    public function test_pending_amendments_are_validated_and_cancel_releases_reservation(): void
    {
        $this->open();
        $this->post('/trading/orders', array_replace($this->buy(), ['ask' => 2001]))->assertRedirect();
        $this->travel(1)->seconds();
        $amend = $this->quote() + ['limit' => 2001, 'stop' => 1800, 'target' => 2010];
        $this->post($this->orderUrl('amend'), $amend)->assertSessionHas('status', 'Net reward-to-risk below minimum');
        $this->assertDatabaseHas('paper_orders', ['status' => 'pending', 'limit_cents' => 2000, 'target_cents' => 2300]);
        $amend['target'] = 2400;
        $amend['request_id'] = (string) Str::uuid();
        $amend['ask'] = 2002;
        $this->post($this->orderUrl('amend'), $amend)->assertSessionHas('status', 'Order amended. Pending limit order');
        $this->assertDatabaseHas('paper_orders', ['limit_cents' => 2001, 'target_cents' => 2400]);
        $this->post($this->orderUrl('cancel'), $this->quote())->assertSessionHas('status', 'Pending units cancelled');
        $this->get('/trading')->assertInertia(fn (Assert $page) => $page->where('account.reserved', 0)->where('account.cash', 100000));
    }

    public function test_losing_exit_enforces_cooldown_and_repeated_quote_is_blocked(): void
    {
        $this->open();
        $this->post('/trading/orders', $this->buy())->assertRedirect();
        $this->post($this->orderUrl('mark'), $this->quote())->assertSessionHas('status', 'Stale, future or repeated scenario quote');
        $this->travel(1)->seconds();
        $this->post($this->orderUrl('close'), $this->quote(1950))->assertSessionHas('status', 'Paper position closed');
        $this->travel(1)->seconds();
        $this->post('/trading/orders', $this->buy())->assertSessionHas('status', 'Loss cooldown active');
        $this->assertDatabaseCount('paper_orders', 1);
        $this->travel(61)->minutes();
        $this->post('/trading/orders', $this->buy())->assertSessionHas('status', 'Paper entry filled');
    }

    public function test_quantity_mismatch_halts_even_when_the_marked_value_is_unchanged(): void
    {
        $this->open();
        $this->post('/trading/orders', $this->buy())->assertRedirect();
        DB::table('paper_orders')->update(['filled' => 5, 'mark' => 3998]);
        $this->travel(1)->seconds();
        $this->post($this->orderUrl('mark'), $this->quote())->assertSessionHas('status', 'Ledger mismatch. Account halted.');
        $this->assertDatabaseHas('paper_accounts', ['halted' => true]);
    }

    public function test_exposure_breach_on_mark_halts_without_automatic_liquidation(): void
    {
        $this->post('/trading/account', array_replace($this->limits(), ['max_instrument' => 20500]))->assertRedirect();
        $this->post('/trading/orders', $this->buy())->assertRedirect();
        $this->travel(1)->seconds();
        $this->post($this->orderUrl('mark'), $this->quote(2100))->assertRedirect();
        $this->assertDatabaseHas('paper_accounts', ['halted' => true]);
        $this->assertDatabaseHas('paper_orders', ['filled' => 10, 'status' => 'open']);
    }

    public function test_corrupt_cash_halts_before_any_fill(): void
    {
        $this->open();
        DB::table('paper_accounts')->update(['cash' => 90000]);
        $this->post('/trading/orders', $this->buy())->assertSessionHas('status', 'Ledger mismatch. Account halted.');
        $this->assertDatabaseCount('paper_orders', 0);
        $this->assertDatabaseHas('paper_accounts', ['halted' => true]);
    }
}
