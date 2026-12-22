<?php

namespace App\Domain\Recommendations;

use App\Domain\Analytics\AnalyticsClient;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class RecommendationPerformance
{
    public function __construct(private PriceHistory $history, private AnalyticsClient $analytics) {}

    /** @return array{result: array<string, mixed>, price_ids: list<int>} */
    public function replay(\stdClass $signal, CarbonImmutable $cutoff, ?string $maxPrice = null): array
    {
        $start = CarbonImmutable::parse($signal->signal_date)->addDay();
        $limit = $signal->strategy === 'short' ? 21 : 253;
        $history = $this->history->read($signal->security_id, $cutoff, $start->toDateString(), $limit, false);
        if ($history === null || ($history['bars'] !== [] && $history['bars'][0]['date'] > $start->addDays(7)->toDateString())) {
            return ['result' => ['status' => 'unavailable', 'reason' => 'incomplete price history'], 'price_ids' => []];
        }
        if ($history['bars'] === []) {
            $status = $cutoff->greaterThan($start->addDays(7)) ? 'unavailable' : 'pending';

            return ['result' => ['status' => $status], 'price_ids' => []];
        }
        $evidence = json_decode($signal->evidence, true);
        $maxPrice ??= $evidence['max_share_price_usd'] ?? SharePriceLimit::configured();
        $first = $history['bars'][0];
        if (! SharePriceLimit::allows((string) $first['close'], $maxPrice)) {
            return ['result' => ['status' => 'skipped', 'reason' => 'next-session close exceeds the exclusive share-price limit',
                'observed_close' => $first['close'], 'observed_date' => $first['date'], 'max_share_price_usd' => $maxPrice], 'price_ids' => [$history['ids'][0]]];
        }
        $inputs = json_decode($signal->result, true);
        $result = $this->analytics->simulateRecommendation(['bars' => $history['bars'], 'strategy' => $signal->strategy, 'stop_distance' => $inputs['stop_distance']]);
        $priceIds = array_slice($history['ids'], 0, ($result['sessions'] ?? 0) + 1);

        return ['result' => $result, 'price_ids' => $priceIds];
    }

    /** @param iterable<array<string, mixed>> $outcomes
     * @return array{completed: int, win_rate: string|null, mean_net_return: string|null}
     */
    public static function summarize(iterable $outcomes): array
    {
        $completed = 0;
        $wins = 0;
        $sum = '0';
        foreach ($outcomes as $outcome) {
            if (($outcome['status'] ?? null) !== 'completed') {
                continue;
            }
            $return = (string) ($outcome['net_return'] ?? '');
            if (! is_numeric($return) || ! preg_match('/^-?(?:\d+(?:\.\d+)?|\.\d+)$/D', $return)) {
                throw new \RuntimeException('Invalid completed return.');
            }
            $completed++;
            $sum = bcadd($sum, $return, 12);
            $wins += bccomp($return, '0', 12) > 0 ? 1 : 0;
        }

        return ['completed' => $completed, 'win_rate' => $completed ? bcdiv((string) $wins, (string) $completed, 8) : null,
            'mean_net_return' => $completed ? bcdiv($sum, (string) $completed, 8) : null];
    }

    public function refresh(): int
    {
        $now = now()->toImmutable();
        $count = 0;
        DB::table('stock_recommendations as r')->leftJoin('recommendation_outcomes as o', 'o.stock_recommendation_id', '=', 'r.id')
            ->where('r.qualifies', true)->where(fn ($q) => $q->whereNull('o.status')->orWhereNotIn('o.status', ['completed', 'skipped']))
            ->where('r.signal_date', '<', $now->setTimezone('America/New_York')->toDateString())
            ->where(fn ($q) => $q->whereNull('o.evaluated_at')->orWhere(fn ($q) => $q->whereIn('o.status', ['pending', 'open'])->where('o.evaluated_at', '<=', $now->subDay()))->orWhereExists(fn ($bars) => $bars->selectRaw('1')->from('price_bars as newer_price')->whereColumn('newer_price.security_id', 'r.security_id')->where('newer_price.provider', 'tiingo')->whereColumn('newer_price.session_date', '>', 'r.signal_date')->whereColumn('newer_price.known_at', '>', 'o.evaluated_at')->where('newer_price.known_at', '<=', $now)))
            ->select('r.*')->orderBy('r.id')->chunkById(100, function ($rows) use ($now, &$count): void {
                foreach ($rows as $row) {
                    $replay = $this->replay($row, $now);
                    DB::table('recommendation_outcomes')->updateOrInsert(['stock_recommendation_id' => $row->id], [
                        'status' => $replay['result']['status'], 'result' => json_encode($replay['result'], JSON_THROW_ON_ERROR),
                        'price_ids' => json_encode($replay['price_ids'], JSON_THROW_ON_ERROR), 'evaluated_at' => $now,
                    ]);
                    $count++;
                }
            }, 'r.id', 'id');

        return $count;
    }
}
