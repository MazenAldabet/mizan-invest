<?php

namespace App\Domain\MarketData;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class TiingoClient
{
    /** @return list<mixed> */
    public function dailyPrices(string $ticker, string $start, string $end): array
    {
        $token = config('research.tiingo.token');
        if (! is_string($token) || $token === '') {
            throw new RuntimeException('Set TIINGO_API_TOKEN before requesting data.');
        }

        $this->reserveRequest();

        $response = Http::acceptJson()
            ->withToken($token, 'Token')
            ->connectTimeout(10)
            ->timeout(30)
            ->get($this->sourceUrl($ticker), [
                'startDate' => $start,
                'endDate' => $end,
                'resampleFreq' => 'daily',
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Tiingo returned HTTP '.$response->status().'.');
        }

        $data = $response->json();
        if (! is_array($data) || ! array_is_list($data)) {
            throw new RuntimeException('Unexpected Tiingo price response.');
        }

        return $data;
    }

    public function sourceUrl(string $ticker): string
    {
        return 'https://api.tiingo.com/tiingo/daily/'.rawurlencode($ticker).'/prices';
    }

    private function reserveRequest(): void
    {
        Cache::lock('tiingo:request-budget-lock', 10)->block(5, function (): void {
            $now = now()->getTimestamp();
            $requests = array_values(array_filter(
                Cache::get('tiingo:requests', []),
                fn (int $time): bool => $time > $now - 86400,
            ));
            $hourly = count(array_filter($requests, fn (int $time): bool => $time > $now - 3600));

            if ($hourly >= config('research.tiingo.hourly_limit') || count($requests) >= config('research.tiingo.daily_limit')) {
                throw new RuntimeException('Tiingo request budget exhausted. Try again later.');
            }

            $requests[] = $now;
            Cache::put('tiingo:requests', $requests, now()->addDay());
        });
    }
}
