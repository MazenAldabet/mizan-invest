<?php

namespace App\Domain\MarketData;

use Illuminate\Support\Facades\DB;
use RuntimeException;

class SecReferenceImporter
{
    public function __construct(private SecClient $client) {}

    /**
     * @param  list<string>  $symbols
     * @return array{matched: array<string, int>, rejected: array<string, string>}
     */
    public function import(array $symbols, bool $strict = true): array
    {
        $payload = $this->client->reference();
        if (($payload['fields'] ?? null) !== ['cik', 'name', 'ticker', 'exchange'] || ! is_array($payload['data'] ?? null)) {
            throw new RuntimeException('Unexpected SEC reference data schema.');
        }

        $symbols = array_values(array_unique(array_map('strtoupper', $symbols)));
        $requested = array_fill_keys($symbols, true);
        $rowsBySymbol = [];

        foreach ($payload['data'] as $row) {
            if (! is_array($row) || count($row) !== 4 || ! is_string($row[2])) {
                continue;
            }
            $ticker = strtoupper($row[2]);
            if (isset($requested[$ticker])) {
                $rowsBySymbol[$ticker][] = $row;
            }
        }

        $accepted = [];
        $rejected = [];
        foreach ($symbols as $symbol) {
            $rows = $rowsBySymbol[$symbol] ?? [];
            $distinct = collect($rows)->unique(fn ($row) => json_encode($row))->values();

            if ($distinct->count() !== 1) {
                $rejected[$symbol] = $distinct->isEmpty() ? 'not_found' : 'ambiguous';

                continue;
            }
            [$cik, $name, $ticker, $exchange] = $distinct->first();
            if (! in_array($exchange, ['NYSE', 'Nasdaq', 'NYSE American'], true)) {
                $rejected[$symbol] = 'unsupported_exchange';

                continue;
            }
            if (! preg_match('/^\d{1,10}$/D', (string) $cik) || ! is_string($name) || trim($name) === '') {
                $rejected[$symbol] = 'invalid_reference';

                continue;
            }
            $accepted[$symbol] = [str_pad((string) $cik, 10, '0', STR_PAD_LEFT), $name, $exchange];
        }

        if ($strict && $rejected !== []) {
            throw new RuntimeException('SEC candidates could not be resolved: '.implode(', ', array_keys($rejected)));
        }

        $matched = DB::transaction(function () use ($accepted): array {
            $matched = [];
            $now = now();
            foreach ($accepted as $ticker => [$cik, $name, $exchange]) {
                DB::table('issuers')->upsert(
                    [['cik' => $cik, 'legal_name' => $name, 'created_at' => $now, 'updated_at' => $now]],
                    ['cik'], ['legal_name', 'updated_at'],
                );
                $issuerId = DB::table('issuers')->where('cik', $cik)->value('id');

                DB::table('securities')->upsert([[
                    'issuer_id' => $issuerId,
                    'ticker' => $ticker,
                    'exchange' => $exchange,
                    'source_url' => SecClient::REFERENCE_URL,
                    'reference_known_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]], ['issuer_id', 'exchange', 'ticker'], ['source_url', 'reference_known_at', 'updated_at']);

                $matched[$ticker] = (int) DB::table('securities')
                    ->where(['issuer_id' => $issuerId, 'exchange' => $exchange, 'ticker' => $ticker])
                    ->value('id');
            }

            return $matched;
        });

        return ['matched' => $matched, 'rejected' => $rejected];
    }
}
