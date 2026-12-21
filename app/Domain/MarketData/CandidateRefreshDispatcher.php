<?php

namespace App\Domain\MarketData;

use App\Jobs\RefreshCandidateData;

class CandidateRefreshDispatcher
{
    public function __construct(private CurrentCandidateUniverse $universe) {}

    public function dispatch(int $limit, string $dataset = 'all'): int
    {
        $candidates = $this->universe->securities()->orderBy('candidate.position')->limit($limit)->get(['security.id']);
        foreach ($candidates as $candidate) {
            foreach ($dataset === 'all' ? ['prices', 'financials'] : [$dataset] as $source) {
                RefreshCandidateData::dispatch($candidate->id, $source);
            }
        }

        return $candidates->count();
    }
}
