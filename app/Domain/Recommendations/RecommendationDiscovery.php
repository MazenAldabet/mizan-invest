<?php

namespace App\Domain\Recommendations;

use App\Domain\Analytics\OpportunityRanker;
use App\Domain\Compliance\EligibleSecurities;
use Illuminate\Support\Facades\DB;

class RecommendationDiscovery
{
    public function __construct(private EligibleSecurities $eligibility) {}

    /** @return array<string, mixed> */
    public function latest(string $strategy): array
    {
        $now = now();
        $policy = config('research.sharia_policy');
        $eligibleIds = $this->eligibility->query()->pluck('security.id')->all();
        $current = DB::table('stock_recommendations')->where('policy', $policy)->where('strategy', $strategy)
            ->where('method', RecommendationPublisher::VERSION)->where('published_at', '<=', $now)
            ->where('price_date', '>=', $now->subDays(7)->toDateString())->select('stock_recommendations.*')
            ->selectRaw('ROW_NUMBER() OVER (PARTITION BY security_id ORDER BY price_date DESC, id DESC) as row_rank');
        $marketTime = $now->setTimezone('America/New_York');
        $lastSession = $marketTime->hour < 16 ? $marketTime->subDay()->toDateString() : $marketTime->toDateString();
        $quotes = DB::table('price_bars')->where('provider', 'tiingo')->where('known_at', '<=', $now)->where('session_date', '<=', $lastSession)
            ->select('id', 'security_id', 'session_date', 'close')
            ->selectRaw('ROW_NUMBER() OVER (PARTITION BY security_id ORDER BY session_date DESC, revision DESC, id DESC) as latest_rank');
        $rows = $this->eligibility->query()
            ->joinSub($quotes, 'quote', fn ($join) => $join->on('quote.security_id', '=', 'security.id')->where('quote.latest_rank', 1))
            ->leftJoinSub($current, 'r', fn ($join) => $join->on('r.security_id', '=', 'security.id')->on('r.price_date', '=', 'quote.session_date')->where('r.row_rank', 1))
            ->leftJoin('recommendation_explanations as x', 'x.stock_recommendation_id', '=', 'r.id')
            ->where('security.currency', 'USD')->where('quote.session_date', '>=', $now->subDays(7)->toDateString())
            ->orderByRaw('CASE WHEN r.score IS NULL THEN 1 ELSE 0 END')->orderByDesc('r.score')->orderBy('security.ticker')
            ->get(['r.id', 'security.id as security_id', 'security.ticker', 'issuer.legal_name as name', 'quote.close as price', 'r.score',
                'quote.session_date as price_date', 'r.signal_date', 'r.evidence', 'r.result', 'r.qualifies', 'quote.id as latest_price_id', 'x.result as explanation']);
        $affordable = $rows->filter(fn ($row) => SharePriceLimit::allows((string) $row->price));
        $signals = [];
        $watch = [];
        $evaluated = 0;
        foreach ($affordable as $row) {
            $evidence = $row->evidence ? json_decode($row->evidence, true) : [];
            $result = $row->result ? json_decode($row->result, true) : null;
            $priceIds = $evidence['price_ids'] ?? [];
            $currentEvidence = $row->id !== null && $priceIds !== [] && (int) end($priceIds) === (int) $row->latest_price_id;
            if ($currentEvidence && $strategy === 'long') {
                $valuation = DB::table('valuation_runs')->where('id', $evidence['valuation_id'] ?? null)->first(['method', 'inputs']);
                $currentEvidence = $valuation && ($valuation->method === 'fcff-v1' || OpportunityRanker::currentPeerEvidence($valuation->inputs, $eligibleIds));
            }
            if ($currentEvidence && $result) {
                $evaluated++;
                if ($row->qualifies) {
                    $signals[] = [...(array) $row, 'price' => (string) $row->price, 'score' => (string) $row->score,
                        'result' => $result, 'evidence' => $evidence, 'explanation' => $row->explanation ? json_decode($row->explanation, true) : null];

                    continue;
                }
            }
            $watch[] = [
                'security_id' => $row->security_id, 'ticker' => $row->ticker, 'name' => $row->name,
                'price' => (string) $row->price, 'price_date' => $row->price_date,
                'score' => $currentEvidence && $result ? (string) $row->score : null,
                'risk' => $currentEvidence && $result ? ($result['metrics']['risk'] ?? null) : null,
                'reasons' => $this->reasons($strategy, $currentEvidence ? $result : null, $row->id !== null),
            ];
        }

        // Rows with a current validated score are useful first, followed by unscored candidates.
        usort($watch, fn ($a, $b) => (($b['score'] !== null) <=> ($a['score'] !== null)) ?: ((float) $b['score'] <=> (float) $a['score']) ?: strcmp($a['ticker'], $b['ticker']));

        return ['signals' => array_slice($signals, 0, 20), 'watch' => $watch,
            'coverage' => ['eligible' => count($eligibleIds), 'freshPrices' => $rows->count(), 'affordable' => $affordable->count(),
                'evaluated' => $evaluated, 'qualified' => count($signals)]];
    }

    /** @param array<string, mixed>|null $signal
     * @return list<string>
     */
    private function reasons(string $strategy, ?array $signal, bool $hadSignal): array
    {
        if ($signal === null) {
            if ($hadSignal) {
                return ['Price or valuation evidence changed; waiting for a current evaluation.'];
            }

            return [$strategy === 'long' ? 'Waiting for a valid fair value, annual financials or sufficient daily history.' : 'Waiting for sufficient daily price and corporate-action history.'];
        }
        $metrics = $signal['metrics'] ?? [];
        $reasons = [];
        if (($metrics['risk'] ?? null) === 'high') {
            $reasons[] = 'High risk: elevated volatility or drawdown.';
        }
        if (isset($metrics['liquidity']) && $metrics['liquidity'] < 1000000) {
            $reasons[] = 'Median daily dollar volume below $1 million.';
        }
        if (($signal['score'] ?? 0) < 65) {
            $reasons[] = 'Score below 65.';
        }
        if ($strategy === 'short' && (($metrics['momentum20'] ?? 0) <= 0 || ($metrics['momentum60'] ?? 0) <= 0 || ($metrics['trend60'] ?? 0) <= 0)) {
            $reasons[] = 'Momentum or trend below the positive threshold.';
        }
        if ($strategy === 'long' && isset($metrics['margin_of_safety']) && $metrics['margin_of_safety'] < 0.15) {
            $reasons[] = 'Margin of safety below 15%.';
        }
        if ($strategy === 'long' && (isset($metrics['operating_margin'], $metrics['fcf_margin']) && ($metrics['operating_margin'] <= 0 || $metrics['fcf_margin'] <= 0))) {
            $reasons[] = 'Operating income or free cash flow is nonpositive.';
        }

        return $reasons ?: ['One or more strategy requirements were not met.'];
    }
}
