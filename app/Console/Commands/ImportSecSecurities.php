<?php

namespace App\Console\Commands;

use App\Domain\MarketData\SecReferenceImporter;
use Illuminate\Console\Command;
use RuntimeException;

class ImportSecSecurities extends Command
{
    protected $signature = 'market:import-sec {symbols* : Explicit SEC ticker candidates}';

    protected $description = 'Import selected SEC reference candidates without assigning Sharia eligibility';

    public function handle(SecReferenceImporter $importer): int
    {
        try {
            $result = $importer->import(array_values($this->argument('symbols')));
        } catch (RuntimeException $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }

        $this->info('Imported '.count($result['matched']).' candidate references. Sharia eligibility is pending review.');

        return self::SUCCESS;
    }
}
