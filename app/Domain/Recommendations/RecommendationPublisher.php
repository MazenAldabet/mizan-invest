<?php

namespace App\Domain\Recommendations;

use App\Domain\Analytics\AnalyticsClient;
use App\Domain\Analytics\OpportunityRanker;
use App\Domain\Compliance\EligibleSecurities;
use App\Domain\Compliance\SpusExternalEligibility;
use App\Domain\MarketData\CurrentCandidateUniverse;
use App\Domain\MarketData\FinancialStatementReader;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class RecommendationPublisher
{
    public const VERSION = 'recommendation-v1';

    public function __construct(
        private EligibleSecurities $eligibility,
        private PriceHistory $history,
        private FinancialStatementReader $statements,
        private AnalyticsClient $analytics,
        private CurrentCandidateUniverse $universe,
    ) {}

    public function publish(): int
    {
        $now = now()->toImmutable();
        $day = $now->setTimezone('America/New_York')->toDateString();
        $policy = config('research.sharia_policy');
        if (! is_string($policy) || $policy === '') {
            return 0;
        }
        $eligibleQuery = $this->eligibility->query()->where('security.reference_known_at', '<=', $now);
        $columns = ['security.id', 'security.issuer_id', 'security.currency', 'assessment.evaluated_at', 'assessment.expires_at'];
        if ($policy !== SpusExternalEligibility::VERSION) {
            $columns[] = 'assessment.id as assessment_id';
        }
        $eligible = $eligibleQuery->get($columns);
        $ids = $eligible->pluck('id')->all();
        $snapshot = $policy === SpusExternalEligibility::VERSION ? $this->universe->snapshot()->first() : null;
        $published = 0;
        foreach ($eligible as $security) {
            $history = $this->history->read($security->id, $now, $now->subDays(400)->toDateString(), 253);
            if ($history === null || count($history['bars']) < 121) {
                continue;
            }
            $last = $history['bars'][array_key_last($history['bars'])];
            if ($last['date'] < $now->subDays(7)->toDateString()
                || $security->currency !== 'USD' || ! SharePriceLimit::allows((string) $last['close'])) {
                continue;
            }
            $existing = DB::table('stock_recommendations')->where('security_id', $security->id)->where('method', self::VERSION)
                ->where('policy', $policy)->where('price_date', $last['date'])->pluck('strategy')->all();
            if (count($existing) === 2) {
                continue;
            }
            $valuation = DB::table('valuation_runs')->where('security_id', $security->id)->where('estimated_at', '<=', $now)
                ->whereBetween('as_of', [$now->subDays(30)->toDateString(), $last['date']])
                ->where(fn ($q) => $q->where('method', 'fcff-v1')->orWhere(fn ($q) => $q->where('method', 'relative-pe-annual-v1')->where('as_of', $last['date'])))
                ->orderByRaw("CASE WHEN method = 'fcff-v1' THEN 0 ELSE 1 END")->orderByDesc('as_of')->orderByDesc('id')->first();
            if ($valuation?->method === 'relative-pe-annual-v1' && ! OpportunityRanker::currentPeerEvidence($valuation->inputs, $ids)) {
                $valuation = null;
            }
            $fairValue = $valuation ? json_decode($valuation->result, true)['fair_value'] ?? null : null;
            if (! is_numeric($fairValue) || (float) $fairValue <= 0) {
                $fairValue = null;
            }
            $statement = $this->statements->latest($security->issuer_id, cutoff: $now);
            $fundamentals = null;
            if ($statement && $statement['filed_date'] <= $day && $statement['period_end'] >= $now->subMonths(18)->toDateString() && ($statement['accepted_at'] === null || CarbonImmutable::parse($statement['accepted_at'])->lessThanOrEqualTo($now))) {
                $required = ['revenue', 'operating_income', 'operating_cash_flow', 'capex', 'assets', 'liabilities'];
                $values = array_column($statement['lines'], 'value', 'code');
                $fundamentals = array_intersect_key($values, array_flip($required));
                if (count(array_filter($fundamentals, fn ($v) => is_numeric($v))) !== count($required)) {
                    $fundamentals = null;
                }
            }
            if (in_array('short', $existing, true) && ($fairValue === null || $fundamentals === null || count($history['bars']) < 253)) {
                continue;
            }
            $result = $this->analytics->recommendations(['bars' => $history['bars'], 'fair_value' => $fairValue, 'fundamentals' => $fundamentals]);
            foreach ($result['signals'] as $signal) {
                if (in_array($signal['strategy'], $existing, true)
                    || ($signal['strategy'] === 'long' && ($fairValue === null || $fundamentals === null || count($history['bars']) < 253))) {
                    continue;
                }
                $evidence = ['price_ids' => $history['ids'], 'max_share_price_usd' => SharePriceLimit::configured(), 'observation_cutoff' => $now->toIso8601String(), 'policy' => $policy, 'eligibility_date' => $security->evaluated_at,
                    'eligibility_expires' => $security->expires_at, 'assessment_id' => $security->assessment_id ?? null, 'source_snapshot_id' => $snapshot?->id,
                    'valuation_id' => $valuation?->id, 'filing' => $statement['accession'] ?? null, 'filing_url' => $statement['source_url'] ?? null,
                    'fundamentals' => $fundamentals, 'financial_fact_ids' => $fundamentals !== null ? array_intersect_key(array_column($statement['lines'], 'fact_id', 'code'), $fundamentals) : [], 'price_source' => 'Tiingo'];
                // Eligibility is checked again immediately before publishing.
                if (! $this->eligibility->query()->where('security.id', $security->id)->exists()
                    || ($snapshot && $this->universe->snapshot()->value('id') !== $snapshot->id)) {
                    break;
                }
                $publishedAt = now();
                $published += DB::table('stock_recommendations')->insertOrIgnore([
                    'security_id' => $security->id, 'strategy' => $signal['strategy'], 'method' => self::VERSION, 'policy' => $policy,
                    'signal_date' => $publishedAt->setTimezone('America/New_York')->toDateString(), 'price_date' => $last['date'], 'published_at' => $publishedAt,
                    'score' => $signal['score'], 'price' => $last['close'], 'qualifies' => $signal['qualifies'],
                    'evidence' => json_encode($evidence, JSON_THROW_ON_ERROR), 'result' => json_encode($signal, JSON_THROW_ON_ERROR),
                ]);
            }
        }

        return $published;
    }
}
