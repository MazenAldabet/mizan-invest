<?php

namespace App\Console\Commands;

use App\Domain\MarketData\SecFinancialFactsImporter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ImportSecFinancials extends Command
{
    protected $signature = 'market:import-financials {symbol}';

    protected $description = 'Import reported SEC financial facts for an identified candidate';

    public function handle(SecFinancialFactsImporter $importer): int
    {
        $matches = DB::table('securities as security')->join('issuers as issuer', 'security.issuer_id', '=', 'issuer.id')
            ->where('security.ticker', strtoupper($this->argument('symbol')))->where('security.active', true)
            ->get(['issuer.id', 'issuer.cik']);

        if ($matches->count() !== 1) {
            $this->error('Import a uniquely identified SEC candidate first.');

            return self::FAILURE;
        }

        try {
            $issuer = $matches->first();
            $added = $importer->import($issuer->id, $issuer->cik);
            $this->info("Stored {$added} new SEC financial facts.");

            return self::SUCCESS;
        } catch (RuntimeException $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }
    }
}
