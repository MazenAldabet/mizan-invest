<?php

namespace App\Domain\MarketData;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

class TiingoPriceImporter
{
    public function __construct(private TiingoClient $client) {}

    public function import(int $securityId, string $ticker, string $start, string $end): int
    {
        $rows = $this->client->dailyPrices($ticker, $start, $end);
        $now = now();
        $observations = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                throw new RuntimeException('Invalid Tiingo price observation.');
            }
            $validated = Validator::make($row, [
                'date' => ['required', 'string', 'date', 'regex:/^\d{4}-\d{2}-\d{2}T/'],
                'open' => ['required', 'numeric', 'gt:0'],
                'high' => ['required', 'numeric', 'gte:open', 'gte:close', 'gte:low'],
                'low' => ['required', 'numeric', 'gt:0', 'lte:open', 'lte:close'],
                'close' => ['required', 'numeric', 'gt:0'],
                'volume' => ['required', 'integer', 'min:0'],
                'adjClose' => ['nullable', 'numeric', 'gt:0'],
                'divCash' => ['nullable', 'numeric', 'min:0'],
                'splitFactor' => ['nullable', 'numeric', 'gt:0'],
            ])->validate();

            $date = substr($validated['date'], 0, 10);
            if ($date < $start || $date > $end) {
                throw new RuntimeException('Tiingo returned a session outside the requested range.');
            }

            $values = [
                'security_id' => $securityId,
                'session_date' => $date,
                'provider' => 'tiingo',
                'open' => $validated['open'],
                'high' => $validated['high'],
                'low' => $validated['low'],
                'close' => $validated['close'],
                'volume' => $validated['volume'],
                'adjusted_close' => $validated['adjClose'] ?? null,
                'dividend' => $validated['divCash'] ?? null,
                'split_factor' => $validated['splitFactor'] ?? null,
            ];

            $observations[] = [
                ...$values,
                'known_at' => $now,
                'source_url' => $this->client->sourceUrl($ticker),
                'content_hash' => hash('sha256', json_encode($values, JSON_THROW_ON_ERROR)),
            ];
        }

        return DB::transaction(function () use ($observations, $securityId): int {
            DB::table('securities')->where('id', $securityId)->lockForUpdate()->first();
            $inserted = 0;
            foreach ($observations as $observation) {
                $latest = DB::table('price_bars')
                    ->where('security_id', $observation['security_id'])
                    ->where('session_date', $observation['session_date'])
                    ->where('provider', $observation['provider'])
                    ->orderByDesc('revision')
                    ->first(['revision', 'content_hash']);

                if ($latest?->content_hash === $observation['content_hash']) {
                    continue;
                }

                DB::table('price_bars')->insert([
                    ...$observation,
                    'revision' => ($latest->revision ?? 0) + 1,
                ]);
                $inserted++;
            }

            return $inserted;
        });
    }
}
