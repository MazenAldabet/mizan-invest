<?php

namespace App\Domain\Recommendations;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class RecommendationBacktest
{
    public function __construct(private RecommendationPerformance $performance) {}

    /** @return array<string, mixed> */
    public function run(string $from, string $to, string $strategy, string $policy, ?string $through = null): array
    {
        $cutoff = CarbonImmutable::parse($through ?? $to, 'America/New_York')->endOfDay()->min(now()->toImmutable());
        $daily = DB::table('stock_recommendations as r')->join('securities as s', 's.id', '=', 'r.security_id')
            ->where('s.currency', 'USD')->where('r.policy', $policy)->where('r.strategy', $strategy)->where('r.method', RecommendationPublisher::VERSION)
            ->whereBetween('r.signal_date', [$from, $to])->where('r.published_at', '<=', $cutoff)
            ->select('r.*', 's.ticker')
            ->selectRaw('ROW_NUMBER() OVER (PARTITION BY r.security_id, r.signal_date ORDER BY r.price_date DESC, r.id DESC) as cohort_rank');
        $maxPrice = SharePriceLimit::configured();
        $signals = DB::query()->fromSub($daily, 'daily_signals')->where('cohort_rank', 1)->where('qualifies', true)
            ->where('price', '<', $maxPrice)
            ->orderBy('signal_date')->orderByDesc('score')->orderBy('id')->get();
        // Daily top five, selected using only scores published on that day.
        $signals = $signals->groupBy('signal_date')->flatMap(fn ($day) => $day->take(5))->values();
        $trades = [];
        foreach ($signals as $signal) {
            $replay = $this->performance->replay($signal, $cutoff, $maxPrice);
            $trades[] = ['id' => $signal->id, 'ticker' => $signal->ticker, 'signal_date' => $signal->signal_date, ...$replay];
        }
        $summary = RecommendationPerformance::summarize(array_column($trades, 'result'));

        return ['from' => $from, 'to' => $to, 'strategy' => $strategy, 'policy' => $policy, 'max_share_price_usd' => (string) $maxPrice, 'through' => $cutoff->toDateString(), 'signals' => count($signals), ...$summary, 'trades' => $trades];
    }
}
