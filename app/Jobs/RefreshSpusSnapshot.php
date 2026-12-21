<?php

namespace App\Jobs;

use App\Domain\MarketData\CandidateRefreshDispatcher;
use App\Domain\MarketData\SpusCandidateImporter;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RefreshSpusSnapshot implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 150;

    public int $uniqueFor = 900;

    public function __construct(public ?int $refreshLimit = null) {}

    public function uniqueId(): string
    {
        return $this->refreshLimit === null ? 'snapshot-only' : 'research-refresh';
    }

    /** @return list<int> */
    public function backoff(): array
    {
        return [30, 120, 300];
    }

    public function handle(SpusCandidateImporter $importer, CandidateRefreshDispatcher $dispatcher): void
    {
        $importer->import();
        if ($this->refreshLimit !== null) {
            $dispatcher->dispatch($this->refreshLimit);
        }
    }
}
