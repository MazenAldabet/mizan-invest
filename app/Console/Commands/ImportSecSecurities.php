<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ImportSecSecurities extends Command
{
    protected $signature = 'market:import-sec {symbols* : Explicit SEC ticker candidates}';

    protected $description = 'Import selected SEC reference candidates without assigning Sharia eligibility';

    public function handle(): int
    {
        $agent = config('research.sec_user_agent');
        if (! is_string($agent) || ! str_contains($agent, '@')) {
            $this->error('Set SEC_USER_AGENT to an application name and contact email.');

            return self::FAILURE;
        }

        $url = 'https://www.sec.gov/files/company_tickers_exchange.json';
        $response = Http::withHeaders(['User-Agent' => $agent])
            ->acceptJson()
            ->timeout(30)
            ->get($url);
        if (! $response->successful()) {
            $this->error('SEC returned HTTP '.$response->status().'.');

            return self::FAILURE;
        }

        $payload = $response->json();
        if (! is_array($payload) || ($payload['fields'] ?? null) !== ['cik', 'name', 'ticker', 'exchange'] || ! is_array($payload['data'] ?? null)) {
            throw new RuntimeException('Unexpected SEC reference data schema.');
        }

        $symbols = array_unique(array_map('strtoupper', $this->argument('symbols')));
        $rows = collect($payload['data'])
            ->filter(fn ($row) => is_array($row) && count($row) === 4 && in_array(strtoupper((string) $row[2]), $symbols, true))
            ->values();

        $found = $rows->map(fn ($row) => strtoupper((string) $row[2]))->all();
        $missing = array_diff($symbols, $found);
        if ($missing !== []) {
            $this->error('SEC candidates not found: '.implode(', ', $missing));

            return self::FAILURE;
        }

        DB::transaction(function () use ($rows, $url): void {
            foreach ($rows as [$cik, $name, $ticker, $exchange]) {
                if (! in_array($exchange, ['NYSE', 'Nasdaq', 'NYSE American'], true)) {
                    throw new RuntimeException("Unsupported exchange for {$ticker}.");
                }

                $now = now();
                $cik = str_pad((string) $cik, 10, '0', STR_PAD_LEFT);
                DB::table('issuers')->upsert(
                    [['cik' => $cik, 'legal_name' => $name, 'created_at' => $now, 'updated_at' => $now]],
                    ['cik'],
                    ['legal_name', 'updated_at'],
                );
                $issuerId = DB::table('issuers')->where('cik', $cik)->value('id');

                DB::table('securities')->upsert([[
                    'issuer_id' => $issuerId,
                    'ticker' => strtoupper((string) $ticker),
                    'exchange' => $exchange,
                    'source_url' => $url,
                    'reference_known_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]], ['issuer_id', 'exchange', 'ticker'], ['source_url', 'reference_known_at', 'updated_at']);
            }
        });

        $this->info("Imported {$rows->count()} candidate references. Sharia eligibility is pending review.");

        return self::SUCCESS;
    }
}
