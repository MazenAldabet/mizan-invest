<?php

namespace App\Console\Commands;

use App\Domain\Recommendations\RecommendationPerformance;
use App\Domain\Recommendations\RecommendationPublisher;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class RefreshRecommendations extends Command
{
    protected $signature = 'recommendations:refresh';

    protected $description = 'Publish daily research signals and update simulated recommendation performance';

    public function handle(RecommendationPublisher $publisher, RecommendationPerformance $performance): int
    {
        Cache::lock('recommendation-refresh', 3600)->get(function () use ($publisher, $performance): void {
            $this->info('Published '.$publisher->publish().' daily signals.');
            $this->info('Updated '.$performance->refresh().' recommendation outcomes.');
        });

        return self::SUCCESS;
    }
}
