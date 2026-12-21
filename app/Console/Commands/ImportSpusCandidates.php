<?php

namespace App\Console\Commands;

use App\Domain\MarketData\SpusCandidateImporter;
use App\Domain\MarketData\SpusHoldings;
use Illuminate\Console\Command;
use RuntimeException;

class ImportSpusCandidates extends Command
{
    protected $signature = 'market:import-spus {--dry-run : Read and validate the holdings without changing the database}';

    protected $description = 'Import the official SPUS holdings as dated research candidates, without granting Sharia eligibility';

    public function handle(SpusHoldings $holdings, SpusCandidateImporter $importer): int
    {
        try {
            if ($this->option('dry-run')) {
                $snapshot = $holdings->fetch();
                $this->info("SPUS snapshot {$snapshot['date']}: {$snapshot['source_rows']} rows, {$snapshot['excluded_rows']} excluded.");
                $this->info(count($snapshot['symbols']).' candidate symbols; no database changes.');

                return self::SUCCESS;
            }

            $result = $importer->import();
            $this->info("SPUS snapshot {$result['date']}: {$result['source_rows']} rows, {$result['excluded_rows']} excluded.");
            $this->info("{$result['matched']} linked securities; {$result['unresolved']} unresolved. No Sharia eligibility granted.");

            return self::SUCCESS;
        } catch (RuntimeException $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }
    }
}
