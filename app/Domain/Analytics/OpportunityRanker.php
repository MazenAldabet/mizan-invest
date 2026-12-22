<?php

namespace App\Domain\Analytics;

use App\Domain\Compliance\EligibleSecurities;
use App\Domain\Recommendations\SharePriceLimit;
use Illuminate\Support\Facades\DB;

class OpportunityRanker
{
    public function __construct(private EligibleSecurities $eligibility) {}

    /** @return list<array<string, mixed>> */
    public function top(): array
    {
        $now = now()->toImmutable();
        $prices = DB::table('price_bars')->where('provider', 'tiingo')
            ->where('known_at', '<=', $now)
            ->whereBetween('session_date', [$now->subDays(7)->toDateString(), $now->toDateString()])
            ->select('security_id', 'close', 'session_date')
            ->selectRaw('ROW_NUMBER() OVER (PARTITION BY security_id ORDER BY session_date DESC, revision DESC, id DESC) as row_rank');

        $valuations = DB::table('valuation_runs')->where('estimated_at', '<=', $now)
            ->whereBetween('as_of', [$now->subDays(30)->toDateString(), $now->toDateString()])
            ->whereIn('method', ['fcff-v1', 'relative-pe-annual-v1'])
            ->select('security_id', 'as_of', 'method', 'result', 'inputs')
            ->selectRaw("ROW_NUMBER() OVER (PARTITION BY security_id ORDER BY CASE WHEN method = 'fcff-v1' THEN 0 ELSE 1 END, as_of DESC, id DESC) as row_rank");

        $rows = $this->eligibility->query()
            ->joinSub($prices, 'current_price', fn ($join) => $join->on('current_price.security_id', '=', 'security.id')->where('current_price.row_rank', 1))
            ->where('security.currency', 'USD')
            ->where('current_price.close', '<', SharePriceLimit::configured())
            ->joinSub($valuations, 'estimate', fn ($join) => $join->on('estimate.security_id', '=', 'security.id')->where('estimate.row_rank', 1))
            ->where(function ($query) {
                $query->where('estimate.method', 'fcff-v1')
                    ->orWhereColumn('estimate.as_of', 'current_price.session_date');
            })
            ->get([
                'security.id', 'security.ticker', 'issuer.legal_name as name', 'current_price.close',
                'current_price.session_date', 'estimate.as_of', 'estimate.method', 'estimate.result', 'estimate.inputs',
            ]);

        $eligibleIds = $this->eligibility->query()->pluck('security.id')->all();
        $opportunities = [];
        foreach ($rows as $row) {
            if ($row->method === 'relative-pe-annual-v1' && ! self::currentPeerEvidence($row->inputs, $eligibleIds)) {
                continue;
            }
            $valuation = json_decode($row->result, true);
            $fairValue = $valuation['fair_value'] ?? null;
            $price = (string) $row->close;
            if (! is_string($fairValue) || ! is_numeric($fairValue) || ! is_numeric($price) || ! preg_match('/^\d+(?:\.\d+)?$/D', $fairValue)
                || ! preg_match('/^\d+(?:\.\d+)?$/D', $price)
                || bccomp($fairValue, '0', 8) <= 0 || bccomp($price, '0', 8) <= 0) {
                continue;
            }

            $margin = bcdiv(bcsub($fairValue, $price, 12), $fairValue, 10);
            if (bccomp($margin, '0.15', 10) < 0) {
                continue;
            }
            $opportunities[] = [
                'id' => $row->id,
                'ticker' => $row->ticker,
                'name' => $row->name,
                'price' => $price,
                'priceDate' => $row->session_date,
                'fairValue' => $fairValue,
                'asOf' => $row->as_of,
                'margin' => $margin,
                'method' => $row->method,
                'peerCount' => $valuation['peer_count'] ?? null,
            ];
        }

        usort($opportunities, fn ($a, $b) => bccomp($b['margin'], $a['margin'], 10) ?: strcmp($a['ticker'], $b['ticker']));

        return array_slice($opportunities, 0, 20);
    }

    /** @param array<int, mixed> $eligibleIds */
    public static function currentPeerEvidence(string $inputs, array $eligibleIds): bool
    {
        $manifest = json_decode($inputs, true);
        if (($manifest['policy'] ?? null) !== config('research.sharia_policy') || count($manifest['peers'] ?? []) < 5) {
            return false;
        }

        $peerIds = array_column($manifest['peers'], 'security_id');

        return count($peerIds) === count($manifest['peers']) && array_diff($peerIds, $eligibleIds) === [];
    }
}
