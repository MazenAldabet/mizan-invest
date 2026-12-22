<?php

namespace App\Console\Commands;

use App\Domain\Recommendations\RecommendationBacktest;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class BacktestRecommendations extends Command
{
    protected $signature = 'recommendations:backtest {from} {to} {strategy=short}';

    protected $description = 'Replay archived daily recommendations using only observations known by the requested end date';

    public function handle(RecommendationBacktest $backtest): int
    {
        $data = ['from' => $this->argument('from'), 'to' => $this->argument('to'), 'strategy' => $this->argument('strategy')];
        $validation = Validator::make($data, ['from' => 'required|date_format:Y-m-d|before_or_equal:to', 'to' => 'required|date_format:Y-m-d|before_or_equal:today', 'strategy' => 'required|in:short,long']);
        if ($validation->fails() || ! config('research.sharia_policy')) {
            $this->error('Select a Sharia policy and valid date range and strategy.');

            return self::FAILURE;
        }
        $this->line(json_encode($backtest->run($data['from'], $data['to'], $data['strategy'], config('research.sharia_policy')), JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT));

        return self::SUCCESS;
    }
}
