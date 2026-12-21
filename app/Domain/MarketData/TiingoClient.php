<?php

namespace App\Domain\MarketData;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class TiingoClient
{
    public function __construct(private TiingoRequestBudget $budget) {}

    /** @return list<mixed> */
    public function dailyPrices(string $ticker, string $start, string $end): array
    {
        $token = config('research.tiingo.token');
        if (! is_string($token) || $token === '') {
            throw new RuntimeException('Set TIINGO_API_TOKEN before requesting data.');
        }

        $ticker = strtoupper($ticker);
        $requestId = $this->budget->reserve($ticker);

        $response = Http::acceptJson()
            ->withToken($token, 'Token')
            ->connectTimeout(10)
            ->timeout(30)
            ->get($this->sourceUrl($ticker), [
                'startDate' => $start,
                'endDate' => $end,
                'resampleFreq' => 'daily',
            ]);

        $this->budget->finish($requestId, strlen($response->body()));
        if ($response->status() === 429) {
            throw new ProviderQuotaExceeded('Tiingo returned a rate-limit response.', 3600);
        }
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
}
