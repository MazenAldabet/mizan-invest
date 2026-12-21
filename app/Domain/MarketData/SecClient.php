<?php

namespace App\Domain\MarketData;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class SecClient
{
    public const REFERENCE_URL = 'https://www.sec.gov/files/company_tickers_exchange.json';

    public function companyFactsUrl(string $cik): string
    {
        return 'https://data.sec.gov/api/xbrl/companyfacts/CIK'.$this->validateCik($cik).'.json';
    }

    public function submissionsUrl(string $cik): string
    {
        return 'https://data.sec.gov/submissions/CIK'.$this->validateCik($cik).'.json';
    }

    /** @return array<string, mixed> */
    public function reference(): array
    {
        return $this->getJson(self::REFERENCE_URL);
    }

    /** @return array<string, mixed> */
    public function companyFacts(string $cik): array
    {
        return $this->getJson($this->companyFactsUrl($cik));
    }

    /** @return array<string, mixed> */
    public function submissions(string $cik): array
    {
        return $this->getJson($this->submissionsUrl($cik));
    }

    private function validateCik(string $cik): string
    {
        if (! preg_match('/^\d{10}$/D', $cik)) {
            throw new RuntimeException('Invalid SEC issuer identifier.');
        }

        return $cik;
    }

    /** @return array<string, mixed> */
    private function getJson(string $url): array
    {
        $agent = config('research.sec_user_agent');
        if (! is_string($agent) || ! str_contains($agent, '@')) {
            throw new RuntimeException('Set SEC_USER_AGENT to an application name and contact email.');
        }

        Cache::lock('sec:rate-lock', 5)->block(3, function (): void {
            $now = microtime(true);
            $requests = array_values(array_filter(Cache::get('sec:recent-requests', []), fn ($time): bool => $time > $now - 1));
            if (count($requests) >= 5) {
                throw new ProviderQuotaExceeded('SEC request budget temporarily exhausted.', 2);
            }
            $requests[] = $now;
            Cache::put('sec:recent-requests', $requests, 2);
        });

        $response = Http::acceptJson()
            ->withHeaders(['User-Agent' => $agent])
            ->connectTimeout(10)->timeout(60)->get($url);

        if ($response->status() === 429) {
            throw new ProviderQuotaExceeded('SEC returned a rate-limit response.', 60);
        }
        if (! $response->successful()) {
            throw new RuntimeException('SEC returned HTTP '.$response->status().'.');
        }

        $data = $response->json();
        if (! is_array($data) || array_is_list($data)) {
            throw new RuntimeException('Unexpected SEC JSON response.');
        }

        return $data;
    }
}
