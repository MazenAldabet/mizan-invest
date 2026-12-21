<?php

namespace App\Console\Commands;

use App\Domain\Analytics\RelativeValuationPublisher;
use Illuminate\Console\Command;

class RefreshRelativeValuations extends Command
{
    protected $signature = 'valuation:refresh-relative';

    protected $description = 'Estimate comparable annual P/E values for reviewed eligible stocks with complete peer data';

    public function handle(RelativeValuationPublisher $publisher): int
    {
        $count = $publisher->refresh();
        $this->info("Published {$count} new eligible relative-valuation estimates.");

        return self::SUCCESS;
    }
}
