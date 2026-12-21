<?php

namespace App\Domain\MarketData;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class CurrentCandidateUniverse
{
    public function snapshot(): Builder
    {
        return DB::table('candidate_snapshots')->where('source', 'SPUS')
            ->orderByDesc('as_of')->orderByDesc('id')->limit(1);
    }

    public function securities(): Builder
    {
        return DB::table('candidate_memberships as candidate')
            ->join('securities as security', 'security.id', '=', 'candidate.security_id')
            ->join('issuers as issuer', 'issuer.id', '=', 'security.issuer_id')
            ->where('candidate.candidate_snapshot_id', $this->snapshot()->select('id'))
            ->where('security.active', true);
    }
}
