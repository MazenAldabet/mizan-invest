<?php

namespace App\Domain\Compliance;

use App\Domain\MarketData\CurrentCandidateUniverse;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * An opt-in external screening policy based on the issuer's disclosed holdings.
 * It deliberately represents external fund screening evidence separately from
 * Mizan's own independently reviewed financial-ratio assessments.
 */
class SpusExternalEligibility
{
    public const VERSION = 'spus-external-v1';

    public const CERTIFICATE_URL = 'https://sp-funds.com/fund-upload/fund_files-421583347936-SPUS-Certificate-of-Sharia-Accreditation-2020-Signed.pdf';

    public const ISSUER_URL = 'https://www.sp-funds.com/SPUS/';

    public function __construct(private CurrentCandidateUniverse $universe) {}

    public function query(): Builder
    {
        $now = now()->toImmutable();
        $snapshot = $this->universe->snapshot()->first();
        $sourceDate = $snapshot ? CarbonImmutable::parse($snapshot->as_of)->startOfDay() : $now->subDays(8);
        $expires = $sourceDate->addDays(8);

        $members = DB::table('candidate_memberships')
            ->where('candidate_snapshot_id', $snapshot->id ?? 0)
            ->where('match_status', 'matched')->whereNotNull('security_id')
            ->select('security_id')->distinct()
            ->selectRaw('? as evaluated_at, ? as expires_at', [
                $snapshot->observed_at ?? $now->toDateTimeString(),
                $expires->toDateTimeString(),
            ]);

        $method = DB::query()->selectRaw('? as version', [self::VERSION]);

        $query = DB::table('securities as security')
            ->join('issuers as issuer', 'issuer.id', '=', 'security.issuer_id')
            ->joinSub($members, 'assessment', fn ($join) => $join->on('assessment.security_id', '=', 'security.id'))
            ->crossJoinSub($method, 'methodology')
            ->where('security.active', true);

        // Fail closed on stale, future-dated, absent, or never-observed evidence.
        if ($snapshot === null || $sourceDate->greaterThan($now) || $expires->lessThanOrEqualTo($now)
            || CarbonImmutable::parse($snapshot->observed_at)->greaterThan($now)) {
            $query->whereRaw('1 = 0');
        }

        return $query;
    }
}
