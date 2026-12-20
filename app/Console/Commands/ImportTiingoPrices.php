<?php

namespace App\Console\Commands;

use App\Domain\MarketData\TiingoPriceImporter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ImportTiingoPrices extends Command
{
    protected $signature = 'market:import-tiingo {symbol} {--start= : YYYY-MM-DD} {--end= : YYYY-MM-DD}';

    protected $description = 'Import Tiingo daily prices for a uniquely identified candidate';

    public function handle(TiingoPriceImporter $importer): int
    {
        $dates = Validator::make([
            'start' => $this->option('start') ?? now()->subDays(7)->toDateString(),
            'end' => $this->option('end') ?? now()->subDay()->toDateString(),
        ], [
            'start' => ['required', 'date_format:Y-m-d', 'before_or_equal:end'],
            'end' => ['required', 'date_format:Y-m-d', 'before:today'],
        ])->validate();

        $symbol = strtoupper($this->argument('symbol'));
        $matched = DB::table('securities')->where('ticker', $symbol)->where('active', true)->get(['id', 'ticker']);
        if ($matched->count() !== 1) {
            $this->error('Import a uniquely identified SEC candidate first.');

            return self::FAILURE;
        }

        $security = $matched->first();
        $count = $importer->import($security->id, $security->ticker, $dates['start'], $dates['end']);
        $this->info("Stored {$count} new Tiingo price observations.");

        return self::SUCCESS;
    }
}
