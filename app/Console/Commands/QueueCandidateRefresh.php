<?php

namespace App\Console\Commands;

use App\Domain\MarketData\CandidateRefreshDispatcher;
use Illuminate\Console\Command;

class QueueCandidateRefresh extends Command
{
    protected $signature = 'market:queue-candidates {--limit= : Maximum candidates from the published snapshot (1–400)} {--dataset=all : all, prices or financials}';

    protected $description = 'Queue market data and SEC facts for the current SPUS candidate cohort';

    public function handle(CandidateRefreshDispatcher $dispatcher): int
    {
        $limit = filter_var($this->option('limit') ?? config('research.refresh_cohort_limit'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 400],
        ]);
        $dataset = $this->option('dataset');
        if ($limit === false || ! in_array($dataset, ['all', 'prices', 'financials'], true)) {
            $this->error('Choose a limit from 1 to 400 and dataset all, prices or financials.');

            return self::FAILURE;
        }

        $count = $dispatcher->dispatch($limit, $dataset);
        if ($count === 0) {
            $this->error('No matched SPUS candidates. Run market:import-spus first.');

            return self::FAILURE;
        }

        $this->info('Submitted refresh requests for '.$count.' sourced stock candidates.');

        return self::SUCCESS;
    }
}
