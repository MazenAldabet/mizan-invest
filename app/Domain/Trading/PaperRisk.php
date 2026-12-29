<?php

namespace App\Domain\Trading;

use App\Domain\Recommendations\SharePriceLimit;
use Carbon\CarbonImmutable;
use stdClass;

class PaperRisk
{
    /** @param array<string, int> $policy */
    public function lossLimit(stdClass $account, array $policy): ?string
    {
        if ($account->peak - $account->equity >= $policy['max_drawdown']) {
            return 'Maximum drawdown reached';
        }
        if ($account->weekly_open - $account->equity >= $policy['max_weekly_loss']) {
            return 'Weekly loss limit reached';
        }
        if ($account->daily_open - $account->equity >= $policy['max_daily_loss']) {
            return 'Daily loss limit reached';
        }

        return null;
    }

    /** @param array<string, int> $policy
     * @param  array<string, mixed>  $quote
     * @param  list<stdClass>  $orders
     */
    public function entry(stdClass $account, array $policy, stdClass $intent, array $quote, array $orders, CarbonImmutable $now): ?string
    {
        if ($account->halted || $this->lossLimit($account, $policy)) {
            return 'Account halted';
        }
        if ($account->cooldown_until && $now->lessThan(CarbonImmutable::parse($account->cooldown_until))) {
            return 'Loss cooldown active';
        }
        if (! $quote['news_clear'] || ! $quote['session_open']) {
            return 'Scenario session or news restriction';
        }
        $maxCents = max($intent->limit_cents, $quote['ask']);
        if ($maxCents >= 5000 || ! SharePriceLimit::allows(sprintf('%d.%02d', intdiv($maxCents, 100), $maxCents % 100))) {
            return 'Entry must be below the price ceiling';
        }
        if ($quote['liquidity'] < $policy['min_liquidity']) {
            return 'Insufficient scenario liquidity';
        }
        if (($quote['ask'] - $quote['bid']) * 20000 > ($quote['ask'] + $quote['bid']) * $policy['max_spread_bps']) {
            return 'Spread exceeds limit';
        }
        if ($intent->stop_cents >= min($quote['bid'], $intent->limit_cents) || $intent->target_cents <= max($quote['ask'], $intent->limit_cents)) {
            return 'Invalid stop or target for this quote';
        }
        $units = $intent->filled + $intent->remaining;
        $price = $intent->limit_cents;
        $cost = $intent->cost + $intent->remaining * $price;
        // Reserve the maximum rounding cost even if each share fills separately.
        $fee = $intent->remaining * SimulatedBroker::fee($price, $policy['fee_bps']);
        $stop = intdiv($intent->stop_cents * (10000 - $policy['slippage_bps']), 10000);
        $target = intdiv($intent->target_cents * (10000 - $policy['slippage_bps']), 10000);
        $loss = $cost - $units * $stop + $fee + $units * SimulatedBroker::fee($stop, $policy['fee_bps']);
        $reward = $units * $target - $cost - $fee - $units * SimulatedBroker::fee($target, $policy['fee_bps']);
        if ($stop <= 0 || $reward <= 0 || $loss <= 0 || $reward * 10000 < $loss * $policy['min_reward_bps']) {
            return 'Net reward-to-risk below minimum';
        }
        if ($loss > $policy['max_trade_loss']) {
            return 'Risk per trade exceeded';
        }
        $reserved = $committedLoss = 0;
        foreach ($orders as $index => $order) {
            if ($order->filled + $order->remaining === 0) {
                continue;
            }
            if ($order->id !== $intent->id && $order->security_id === $intent->security_id) {
                return 'Existing position or pending order';
            }
            if ($order->id === $intent->id) {
                $order = $orders[$index] = $intent;
            }
            if ($order->closing) {
                return 'Complete the outstanding exit before new entries';
            }
            if ($order->filled && $now->greaterThan(CarbonImmutable::parse($order->observed_at)->addSeconds($policy['quote_ttl_seconds']))) {
                return 'Refresh all open position marks first';
            }
            $value = $order->filled * $order->mark;
            $pending = $order->remaining * $order->limit_cents;
            $pendingFee = $order->remaining * SimulatedBroker::fee($order->limit_cents, $policy['fee_bps']);
            $reserved += $pending + $pendingFee;
            $protective = intdiv($order->stop_cents * (10000 - $policy['slippage_bps']), 10000);
            $exitValue = ($order->filled + $order->remaining) * $protective;
            $committedLoss += max(0, $value + $pending - $exitValue)
                + $pendingFee + ($order->filled + $order->remaining) * SimulatedBroker::fee($protective, $policy['fee_bps']);
        }
        if ($breach = $this->exposureLimit($orders, $policy)) {
            return $breach;
        }
        if ($reserved + $policy['buffer'] > $account->cash) {
            return 'Insufficient settled paper cash';
        }
        if ($committedLoss > min(
            $policy['max_daily_loss'] + $account->equity - $account->daily_open,
            $policy['max_weekly_loss'] + $account->equity - $account->weekly_open,
            $policy['max_drawdown'] + $account->equity - $account->peak
        )) {
            return 'Remaining loss budget exceeded';
        }

        return null;
    }

    /** @param list<stdClass> $orders
     * @param  array<string, int>  $policy
     */
    public function exposureLimit(array $orders, array $policy): ?string
    {
        $exposure = $positions = 0;
        foreach ($orders as $order) {
            if ($order->filled + $order->remaining === 0) {
                continue;
            }
            $positions++;
            $unitCost = $order->limit_cents + SimulatedBroker::fee($order->limit_cents, $policy['fee_bps']);
            $value = max($order->cost, $order->filled * $order->mark) + $order->remaining * $unitCost;
            if ($value > $policy['max_instrument']) {
                return 'Instrument exposure exceeded';
            }
            $exposure += $value;
        }
        if ($positions > $policy['max_positions'] || $exposure > min($policy['max_portfolio'], $policy['max_correlated'])) {
            return 'Position count or aggregate exposure exceeded';
        }

        return null;
    }
}
