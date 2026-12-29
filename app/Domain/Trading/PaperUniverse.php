<?php

namespace App\Domain\Trading;

use App\Domain\Compliance\EligibleSecurities;
use App\Domain\Compliance\SpusExternalEligibility;
use App\Domain\Recommendations\PriceHistory;
use App\Domain\Recommendations\SharePriceLimit;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class PaperUniverse
{
    public function __construct(private EligibleSecurities $eligibility, private PriceHistory $history) {}

    public function candidates(): Builder
    {
        $now = now();
        $quotes = $this->history->latestQuotes($now->toImmutable());

        return $this->eligibility->query()
            ->joinSub($quotes, 'quote', fn ($join) => $join->on('quote.security_id', '=', 'security.id')->where('quote.latest_rank', 1))
            ->where('security.currency', 'USD')->where('security.reference_known_at', '<=', $now)
            ->where('quote.session_date', '>=', $now->subDays(7)->toDateString())
            ->where('quote.close', '>', 0)->where('quote.close', '<', '50')->where('quote.close', '<', SharePriceLimit::configured())
            ->select('security.id', 'security.ticker', 'quote.close', 'quote.session_date as date', 'quote.id as price_id',
                'assessment.evaluated_at', 'assessment.expires_at', 'methodology.version as policy')
            ->addSelect(config('research.sharia_policy') === SpusExternalEligibility::VERSION
                ? DB::raw('(select id from candidate_snapshots where source = \'SPUS\' order by as_of desc, id desc limit 1) as screening_id')
                : 'assessment.id as screening_id');
    }
}
