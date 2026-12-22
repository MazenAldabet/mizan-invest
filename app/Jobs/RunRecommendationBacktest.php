<?php

namespace App\Jobs;

use App\Domain\Recommendations\RecommendationBacktest;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Throwable;

class RunRecommendationBacktest implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 120;

    public function __construct(public int $backtestId) {}

    public function handle(RecommendationBacktest $backtest): void
    {
        $run = DB::table('recommendation_backtests')->where('id', $this->backtestId)->first();
        if (! $run || $run->status !== 'pending') {
            return;
        }
        DB::table('recommendation_backtests')->where('id', $run->id)->update(['status' => 'running', 'updated_at' => now()]);
        $result = $backtest->run($run->from_date, $run->to_date, $run->strategy, $run->policy, $run->through_date);
        DB::table('recommendation_backtests')->where('id', $run->id)->update(['status' => 'completed', 'result' => json_encode($result, JSON_THROW_ON_ERROR), 'updated_at' => now()]);
    }

    public function failed(?Throwable $exception): void
    {
        DB::table('recommendation_backtests')->where('id', $this->backtestId)->where('status', '!=', 'completed')->update(['status' => 'failed', 'updated_at' => now()]);
    }
}
