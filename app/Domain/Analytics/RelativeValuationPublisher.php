<?php

namespace App\Domain\Analytics;

use App\Domain\Compliance\EligibleSecurities;
use App\Domain\MarketData\FinancialStatementReader;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class RelativeValuationPublisher
{
    public function __construct(
        private EligibleSecurities $eligibility,
        private FinancialStatementReader $statements,
        private AnalyticsClient $analytics,
    ) {}

    public function refresh(): int
    {
        $today = now()->toImmutable();
        $eligible = $this->eligibility->query()->whereNotNull('issuer.sic_code')
            ->orderBy('security.ticker')->get(['security.id', 'security.ticker', 'issuer.id as issuer_id', 'issuer.sic_code']);

        $observations = [];
        foreach ($eligible as $security) {
            if (DB::table('securities')->where('issuer_id', $security->issuer_id)->where('active', true)->count() !== 1) {
                continue;
            }
            $statement = $this->statements->latest($security->issuer_id);
            $price = DB::table('price_bars')->where('security_id', $security->id)->where('provider', 'tiingo')
                ->orderByDesc('session_date')->orderByDesc('revision')->first();
            if ($statement === null || $price === null
                || $statement['period_end'] < $today->subMonths(18)->toDateString()
                || $price->session_date < $today->subDays(7)->toDateString()
                || $price->session_date < $statement['period_end']) {
                continue;
            }
            $eps = null;
            foreach ($statement['lines'] as $line) {
                if ($line['code'] === 'diluted_eps') {
                    $eps = $line['value'];
                    break;
                }
            }
            if (! is_string($eps) || ! is_numeric($eps) || (float) $eps <= 0 || (float) $price->close <= 0) {
                continue;
            }

            // Raw current prices and reported EPS must have a compatible share basis.
            // Require coverage back to the fiscal year end and abstain on any observed split.
            $history = DB::table('price_bars')->where('security_id', $security->id)->where('provider', 'tiingo');
            $firstDate = (clone $history)->min('session_date');
            $sincePeriod = (clone $history)->whereBetween('session_date', [$statement['period_end'], $price->session_date]);
            $currentPriceDay = CarbonImmutable::parse($price->session_date);
            $periodEnd = CarbonImmutable::parse($statement['period_end']);
            $expectedWeekdays = (int) $periodEnd->diffInWeekdays($currentPriceDay);
            $observedDays = (clone $sincePeriod)->distinct()->count('session_date');
            if ($firstDate === null || $firstDate > $periodEnd->addDays(7)->toDateString()
                || $observedDays < (int) floor($expectedWeekdays * 0.85)
                || (clone $sincePeriod)->where(function ($query) {
                    $query->whereNull('split_factor')->orWhere('split_factor', '!=', 1);
                })->exists()) {
                continue;
            }

            $observations[] = [
                'security_id' => $security->id, 'issuer_id' => $security->issuer_id, 'ticker' => $security->ticker,
                'sic' => $security->sic_code, 'price' => (string) $price->close, 'price_date' => $price->session_date,
                'price_id' => $price->id, 'eps' => $eps, 'filing' => $statement['accession'],
                'filing_url' => $statement['source_url'],
            ];
        }

        $published = 0;
        foreach ($observations as $target) {
            $peers = collect($observations)->where('sic', $target['sic'])
                ->where('issuer_id', '!=', $target['issuer_id'])->where('price_date', $target['price_date'])
                ->unique('issuer_id')->values()->all();
            if (count($peers) < 5) {
                continue;
            }
            $inputs = ['target_eps' => $target['eps'], 'peers' => array_map(fn ($peer) => ['price' => $peer['price'], 'eps' => $peer['eps']], $peers)];
            $manifest = ['target' => $target, 'peers' => $peers, 'method' => 'relative-pe-annual-v1', 'policy' => config('research.sharia_policy')];
            $hash = hash('sha256', json_encode($manifest, JSON_THROW_ON_ERROR));
            $key = ['security_id' => $target['security_id'], 'method' => 'relative-pe-annual-v1', 'input_hash' => $hash];
            if (DB::table('valuation_runs')->where($key)->exists()) {
                continue;
            }

            $result = $this->analytics->evaluateRelativePe($inputs);
            $sources = array_map(fn ($row) => ['url' => $row['filing_url'], 'reference' => $row['ticker'].' SEC filing '.$row['filing']], [$target, ...$peers]);

            $published += DB::table('valuation_runs')->insertOrIgnore([[
                ...$key,
                'as_of' => $target['price_date'],
                'inputs' => json_encode($manifest, JSON_THROW_ON_ERROR),
                'sources' => json_encode($sources, JSON_THROW_ON_ERROR),
                'result' => json_encode($result, JSON_THROW_ON_ERROR),
                'estimated_at' => now(),
            ]]);
        }

        return $published;
    }
}
