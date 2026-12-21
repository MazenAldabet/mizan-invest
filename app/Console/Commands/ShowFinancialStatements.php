<?php

namespace App\Console\Commands;

use App\Domain\MarketData\FinancialStatementReader;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ShowFinancialStatements extends Command
{
    protected $signature = 'market:statements {symbol} {--quarterly}';

    protected $description = 'Inspect the latest reported SEC statement facts and their filing provenance';

    public function handle(FinancialStatementReader $reader): int
    {
        $securities = DB::table('securities')->where('ticker', strtoupper($this->argument('symbol')))
            ->where('active', true)->get(['issuer_id']);
        if ($securities->count() !== 1) {
            $this->error('Select a uniquely identified candidate.');

            return self::FAILURE;
        }

        $statement = $reader->latest($securities->first()->issuer_id, (bool) $this->option('quarterly'));
        if ($statement === null) {
            $this->error('No dated filing available; import SEC financials first.');

            return self::FAILURE;
        }

        $this->info($statement['form'].' | '.$statement['period_end'].' | '.$statement['accession']);
        $this->line($statement['source_url']);
        $this->table(['Metric', 'Reported value', 'Unit', 'SEC tag'], array_map(fn ($line) => [
            $line['label'], $line['value'] ?? 'Unavailable', $line['unit'], $line['source_tag'] ?? '—',
        ], $statement['lines']));

        return self::SUCCESS;
    }
}
