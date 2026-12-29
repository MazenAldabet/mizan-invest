<?php

namespace App\Domain\Trading;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use stdClass;

class PaperDesk
{
    public function __construct(
        private PaperRisk $risk,
        private PaperUniverse $universe,
        private BrokerInterface $broker,
    ) {}

    /** @param array<string, int> $policy */
    public function open(int $owner, int $workspace, array $policy): void
    {
        DB::transaction(function () use ($owner, $workspace, $policy): void {
            $this->lockOwner($owner, $workspace);
            if (DB::table('paper_accounts')->where('workspace_id', $workspace)->exists()) {
                throw ValidationException::withMessages(['capital' => 'This workspace already has a paper account.']);
            }
            $now = now();
            $capital = $policy['capital'];
            DB::table('paper_accounts')->insert([
                'workspace_id' => $workspace, 'owner_id' => $owner, 'policy' => json_encode($policy, JSON_THROW_ON_ERROR),
                'sharia_policy' => config('research.sharia_policy') ?? '', 'cash' => $capital, 'equity' => $capital,
                'peak' => $capital, 'daily_open' => $capital, 'weekly_open' => $capital,
                'session_date' => $now->setTimezone('America/New_York')->toDateString(), 'created_at' => $now, 'updated_at' => $now,
            ]);
        });
    }

    /** @param array<string, mixed> $input */
    public function execute(int $owner, int $accountId, string $action, ?int $orderId, array $input): string
    {
        return DB::transaction(function () use ($owner, $accountId, $action, $orderId, $input): string {
            $account = DB::table('paper_accounts')->where('id', $accountId)->where('owner_id', $owner)->lockForUpdate()->first();
            abort_unless($account !== null, 403);
            $this->lockOwner($owner, $account->workspace_id);
            $digest = hash('sha256', json_encode([$action, $orderId, $input], JSON_THROW_ON_ERROR));
            $previous = DB::table('paper_events')->where('paper_account_id', $accountId)->where('request_id', $input['request_id'])->first();
            if ($previous) {
                abort_unless(hash_equals($previous->digest, $digest), 409, 'Request ID already belongs to different terms.');

                return $previous->reason;
            }
            $now = now()->toImmutable();
            $orders = DB::table('paper_orders')->where('paper_account_id', $accountId)
                ->whereIn('status', ['open', 'partial', 'pending'])->orderBy('id')->get()->all();
            $orders = array_values($orders);
            $order = null;
            if ($orderId !== null) {
                $order = DB::table('paper_orders')->where('paper_account_id', $accountId)->where('id', $orderId)->first();
                abort_unless($order !== null, 404);
                foreach ($orders as $active) {
                    if ($active->id === $order->id) {
                        $order = $active;
                    }
                }
            }
            $policy = json_decode($account->policy, true, 512, JSON_THROW_ON_ERROR);
            $cashBefore = $account->cash;
            $details = ['method' => 'paper-v1', 'input' => $input, 'policy' => $policy, 'sharia_policy' => $account->sharia_policy];
            $reason = $this->process($account, $orders, $order, $action, $input, $policy, $now, $details);
            $details['equity'] = $account->equity;
            $details['cash'] = $account->cash;
            $details['epoch'] = $account->epoch;
            $details['halted'] = $account->halted;
            $details['order'] = $order;
            DB::table('paper_events')->insert([
                'paper_account_id' => $accountId, 'actor_id' => $owner, 'paper_order_id' => $order->id ?? null,
                'request_id' => $input['request_id'], 'digest' => $digest, 'action' => $action, 'reason' => $reason,
                'cash_delta' => $account->cash - $cashBefore, 'evidence' => json_encode($details, JSON_THROW_ON_ERROR),
                'created_at' => $now,
            ]);

            return $reason;
        }, 3);
    }

    private function lockOwner(int $owner, int $workspace): void
    {
        $membership = DB::table('workspaces as w')->join('memberships as m', 'w.id', '=', 'm.workspace_id')
            ->where('w.id', $workspace)->where('w.owner_user_id', $owner)->where('m.user_id', $owner)
            ->where('m.role', 'owner')->lockForUpdate()->first(['w.id']);
        abort_unless($membership !== null, 403);
    }

    /** @param list<stdClass> $orders
     * @param  array<string, mixed>  $input
     * @param  array<string, int>  $policy
     * @param  array<string, mixed>  $details
     */
    private function process(stdClass $account, array $orders, ?stdClass &$order, string $action, array $input, array $policy, CarbonImmutable $now, array &$details): string
    {
        if ($action === 'stop') {
            $this->halt($account, $orders, $details);

            return 'Emergency stop latched. Pending units cancelled.';
        }
        if ($account->epoch !== $input['epoch']) {
            return 'Account changed. Reload before submitting another action.';
        }
        if ($order && ! $order->filled && ! $order->remaining) {
            return 'Order already finished';
        }
        if ($action === 'cancel' && $order) {
            if (! $order->remaining) {
                return 'No pending units to cancel';
            }
            $order->remaining = 0;
            $this->saveOrder($order);

            return 'Pending units cancelled';
        }
        if ($action === 'amend' && $order?->status !== 'pending') {
            return 'Only unfilled pending orders can be amended';
        }
        if ($action === 'buy' && $account->halted) {
            return 'Account halted';
        }
        $observed = CarbonImmutable::parse($input['observed_at']);
        if ($observed->greaterThan($now) || $observed->addSeconds($policy['quote_ttl_seconds'])->lessThan($now)
            || ($order && $observed->lessThanOrEqualTo(CarbonImmutable::parse($order->observed_at)))) {
            return 'Stale, future or repeated scenario quote';
        }
        if (! $input['session_open']) {
            return 'Scenario session is closed';
        }
        if ($action === 'buy' && DB::table('paper_orders')->where('paper_account_id', $account->id)
            ->where('security_id', $input['security_id'])->where('observed_at', '>=', $input['observed_at'])->exists()) {
            return 'Repeated or out-of-order scenario quote';
        }
        if ($action === 'close' && ! $order?->filled) {
            return 'No position to close';
        }
        if (! $this->reconciled($account, $orders, $policy['capital'])) {
            $this->halt($account, $orders, $details);

            return 'Ledger mismatch. Account halted.';
        }
        $market = $now->setTimezone('America/New_York');
        $session = CarbonImmutable::parse($account->session_date, 'America/New_York');
        if ($session->toDateString() !== $market->toDateString()) {
            $account->daily_open = $account->equity;
            if ($session->startOfWeek()->toDateString() !== $market->startOfWeek()->toDateString()) {
                $account->weekly_open = $account->equity;
            }
            $account->session_date = $market->toDateString();
        }
        if ($order && $action !== 'amend') {
            $order->mark = $input['bid'];
            $order->observed_at = $input['observed_at'];
        }
        $account->equity = $this->equity($account, $orders);
        $account->peak = max($account->peak, $account->equity);
        if ($reason = $this->risk->lossLimit($account, $policy)) {
            $this->halt($account, $orders, $details);
            $details['halt_reason'] = $reason;
        }
        $exit = $order && $order->filled && ($action === 'close' || $order->closing
            || $input['bid'] <= $order->stop_cents || $input['bid'] >= $order->target_cents);
        if ($exit) {
            $details['exit_trigger'] = $action === 'close' ? 'manual' : ($order->closing ? 'continuation' : ($input['bid'] <= $order->stop_cents ? 'stop' : 'target'));
            $order->closing = true;
            $order->remaining = 0;
            $reason = $this->fill($account, $order, $input, $policy, true, $details, $now);
        } elseif ($action === 'buy' || $order?->remaining) {
            $intent = $order ?? (object) [
                'id' => null, 'security_id' => $input['security_id'], 'quantity' => $input['quantity'],
                'filled' => 0, 'remaining' => $input['quantity'], 'limit_cents' => $input['limit'],
                'stop_cents' => $input['stop'], 'target_cents' => $input['target'], 'mark' => $input['bid'],
                'observed_at' => $input['observed_at'], 'cost' => 0, 'realized' => 0, 'closing' => false,
                'paper_account_id' => $account->id,
            ];
            if ($action === 'amend') {
                $intent = clone $order;
                $intent->limit_cents = $input['limit'];
                $intent->stop_cents = $input['stop'];
                $intent->target_cents = $input['target'];
                $intent->mark = $input['bid'];
                $intent->observed_at = $input['observed_at'];
            }
            $screen = $this->universe->candidates()->where('security.id', $intent->security_id)->first();
            $details['screen'] = $screen;
            $reason = ! $screen || $screen->policy !== $account->sharia_policy
                ? 'Current eligibility or affordable research price unavailable'
                : $this->risk->entry($account, $policy, $intent, $input, $order ? $orders : [...$orders, $intent], $now);
            if ($reason === null) {
                if (! $order) {
                    $order = $intent;
                    $orders[] = $order;
                }
                if ($action === 'amend') {
                    $details['previous_terms'] = clone $order;
                    foreach (['limit_cents', 'stop_cents', 'target_cents', 'mark', 'observed_at'] as $field) {
                        $order->{$field} = $intent->{$field};
                    }
                }
                $reason = $this->fill($account, $order, $input, $policy, false, $details, $now);
                if ($action === 'amend') {
                    $reason = 'Order amended. '.$reason;
                }
            } elseif ($order && $action !== 'amend') {
                $order->remaining = 0;
            }
        } else {
            $reason = $details['halt_reason'] ?? 'Position marked';
        }
        if ($order) {
            $this->saveOrder($order);
        }
        $account->equity = $this->equity($account, $orders);
        $account->peak = max($account->peak, $account->equity);
        $breach = $this->risk->lossLimit($account, $policy) ?? $this->risk->exposureLimit($orders, $policy);
        if (! $account->halted && $breach) {
            $details['halt_reason'] = $breach;
            $this->halt($account, $orders, $details);
            $reason .= '. '.$breach.'. Account halted.';
        }
        $this->saveAccount($account);

        return $reason;
    }

    /** @param array<string, mixed> $quote
     * @param  array<string, int>  $policy
     * @param  array<string, mixed>  $details
     */
    private function fill(stdClass $account, stdClass $order, array $quote, array $policy, bool $exit, array &$details, CarbonImmutable $now): string
    {
        $fill = $this->broker->fill($order, $quote, $policy, $exit);
        $details['fill'] = $fill;
        $details['fill']['side'] = $exit ? 'sell' : 'buy';
        $units = $fill['units'];
        if (! $units) {
            return $exit ? 'Exit pending. Slippage leaves no positive execution price.' : 'Pending limit order';
        }
        $gross = $units * $fill['price'];
        if (! $exit) {
            $order->cost += $gross + $fill['fee'];
            $account->cash -= $gross + $fill['fee'];
            $order->remaining -= $units;
            $order->filled += $units;

            return $order->remaining ? 'Partial paper entry' : 'Paper entry filled';
        }
        $basis = intdiv($order->cost * $units, $order->filled);
        $order->cost -= $basis;
        $order->filled -= $units;
        $account->cash += $gross - $fill['fee'];
        $order->realized += $gross - $fill['fee'] - $basis;
        if ($order->filled) {
            return 'Partial paper exit';
        }
        $account->losses = $order->realized < 0 ? $account->losses + 1 : 0;
        if ($account->losses >= $policy['max_losses']) {
            $account->cooldown_until = $now->addMinutes($policy['cooldown_minutes']);
        }

        return 'Paper position closed';
    }

    /** @param list<stdClass> $orders */
    private function reconciled(stdClass $account, array $orders, int $capital): bool
    {
        $events = DB::table('paper_events')->where('paper_account_id', $account->id);
        $cash = $capital + (int) (clone $events)->sum('cash_delta');
        if ($cash !== (int) $account->cash || (int) $account->equity !== $this->equity($account, $orders)) {
            return false;
        }
        $closedProfit = (int) DB::table('paper_orders')->where('paper_account_id', $account->id)
            ->where('status', 'closed')->sum('realized');
        $openBasis = array_sum(array_map(fn ($order) => $order->cost - $order->realized, $orders));
        if ($cash + $openBasis - $closedProfit !== $capital) {
            return false;
        }
        foreach ($orders as $order) {
            $held = 0;
            foreach ((clone $events)->where('paper_order_id', $order->id)->pluck('evidence') as $evidence) {
                $fill = json_decode($evidence, true, 512, JSON_THROW_ON_ERROR)['fill'] ?? null;
                if ($fill) {
                    $held += $fill['side'] === 'buy' ? $fill['units'] : -$fill['units'];
                }
            }
            if ($held !== (int) $order->filled) {
                return false;
            }
        }

        return true;
    }

    /** @param list<stdClass> $orders */
    private function equity(stdClass $account, array $orders): int
    {
        return $account->cash + array_sum(array_map(fn ($order) => $order->mark * $order->filled, $orders));
    }

    /** @param list<stdClass> $orders
     * @param  array<string, mixed>  $details
     */
    private function halt(stdClass $account, array $orders, array &$details): void
    {
        if (! $account->halted) {
            $account->halted = true;
            $account->epoch++;
        }
        foreach ($orders as $order) {
            if ($order->remaining) {
                $order->remaining = 0;
                $this->saveOrder($order);
                $details['cancelled'][] = $order->id;
            }
        }
        $this->saveAccount($account);
    }

    private function saveAccount(stdClass $account): void
    {
        $account->updated_at = now();
        DB::table('paper_accounts')->where('id', $account->id)->update((array) $account);
    }

    private function saveOrder(stdClass $order): void
    {
        $order->status = $order->filled ? ($order->remaining ? 'partial' : 'open')
            : ($order->remaining ? 'pending' : ($order->closing ? 'closed' : 'cancelled'));
        $order->updated_at = now();
        if ($order->id === null) {
            $order->created_at = now();
            $data = (array) $order;
            unset($data['id']);
            $order->id = DB::table('paper_orders')->insertGetId($data);
        } else {
            DB::table('paper_orders')->where('id', $order->id)->update((array) $order);
        }
    }
}
