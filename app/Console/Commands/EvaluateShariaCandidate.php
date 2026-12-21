<?php

namespace App\Console\Commands;

use App\Domain\Analytics\AnalyticsClient;
use App\Domain\Compliance\ShariaEvidence;
use App\Domain\MarketData\CurrentCandidateUniverse;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class EvaluateShariaCandidate extends Command
{
    protected $signature = 'sharia:evaluate {symbol} {evidence : Local reviewed-source evidence JSON file}';

    protected $description = 'Calculate and record an unreviewed Sharia assessment using explicit sourced inputs';

    public function handle(CurrentCandidateUniverse $universe, ShariaEvidence $evidenceReader, AnalyticsClient $analytics): int
    {
        $matches = $universe->securities()->where('security.ticker', strtoupper($this->argument('symbol')))->get(['security.id']);
        if ($matches->count() !== 1) {
            $this->error('Select a matched security in the current SPUS candidate universe.');

            return self::FAILURE;
        }
        $securityId = $matches->first()->id;

        try {
            $evidence = $evidenceReader->read($this->argument('evidence'));
            $expires = CarbonImmutable::parse($evidence['as_of'])->startOfDay()->addDays(30);
            if ($expires->isPast()) {
                throw new RuntimeException('Evidence is stale; refresh its underlying source records.');
            }

            $calculation = $analytics->evaluateSharia($evidence['inputs']);
            $id = DB::transaction(function () use ($securityId, $evidence, $calculation, $expires): int {
                DB::table('securities')->where('id', $securityId)->lockForUpdate()->first();
                $key = ['family' => 'sharia', 'version' => AnalyticsClient::SHARIA_VERSION];
                DB::table('methodology_versions')->insertOrIgnore([[...$key, 'status' => 'draft']]);
                $methodologyId = DB::table('methodology_versions')->where($key)->value('id');

                return (int) DB::table('sharia_assessments')->insertGetId([
                    'security_id' => $securityId,
                    'methodology_version_id' => $methodologyId,
                    'status' => $calculation['status'],
                    'evaluated_at' => now(),
                    'expires_at' => $expires,
                    'evidence' => json_encode([...$evidence, 'calculation' => $calculation], JSON_THROW_ON_ERROR),
                ]);
            });

            $this->info("Assessment {$id}: {$calculation['status']}. Qualified review required before publication.");

            return self::SUCCESS;
        } catch (RuntimeException $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }
    }
}
