<?php

namespace App\Console\Commands;

use App\Domain\Recommendations\RecommendationDiscovery;
use App\Domain\Recommendations\RecommendationPerformance;
use App\Domain\Recommendations\RecommendationPublisher;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class RefreshRecommendations extends Command
{
    protected $signature = 'recommendations:refresh';

    protected $description = 'Publish daily research signals and update simulated recommendation performance';

    public function handle(RecommendationPublisher $publisher, RecommendationPerformance $performance, RecommendationDiscovery $discovery): int
    {
        $refreshed = Cache::lock('recommendation-refresh', 3600)->get(function () use ($publisher, $performance, $discovery): void {
            $this->info('Published '.$publisher->publish().' daily signals.');
            $this->info('Updated '.$performance->refresh().' recommendation outcomes.');
            foreach (['long', 'short'] as $strategy) {
                $coverage = $discovery->latest($strategy)['coverage'];
                $this->line("{$strategy}: {$coverage['qualified']} qualified out of {$coverage['affordable']} affordable stocks ({$coverage['evaluated']} currently scored).");
            }
        });

        if ($refreshed === false) {
            $this->info('A recommendation refresh is already running.');
        }

        return self::SUCCESS;
    }
}
