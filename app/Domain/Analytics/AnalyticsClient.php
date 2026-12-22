<?php

namespace App\Domain\Analytics;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class AnalyticsClient
{
    public const SHARIA_VERSION = 'provisional-sharia-v1';

    /** @param array<string, string|null> $inputs
     * @return array<string, mixed>
     */
    public function evaluateSharia(array $inputs): array
    {
        $result = $this->request('/v1/sharia', $inputs);

        if (($result['method'] ?? null) !== self::SHARIA_VERSION
            || ! in_array($result['status'] ?? null, ['pass', 'fail', 'unknown'], true)
            || ($result['requires_review'] ?? null) !== true || ! is_array($result['checks'] ?? null)) {
            throw new RuntimeException('Unexpected analytics assessment result.');
        }
        $expected = ['activity', 'nonpermitted_income', 'debt', 'cash_and_interest_securities', 'receivables'];
        $statuses = [];
        foreach ($expected as $key) {
            $checkStatus = $result['checks'][$key]['status'] ?? null;
            if (! in_array($checkStatus, ['pass', 'fail', 'unknown'], true)) {
                throw new RuntimeException('Incomplete analytics assessment result.');
            }
            $statuses[] = $checkStatus;
        }
        $overall = in_array('fail', $statuses, true) ? 'fail' : (in_array('unknown', $statuses, true) ? 'unknown' : 'pass');
        if ($overall !== $result['status']) {
            throw new RuntimeException('Inconsistent analytics assessment result.');
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $inputs
     * @return array<string, mixed>
     */
    public function evaluateDcf(array $inputs): array
    {
        $result = $this->request('/v1/dcf', $inputs);
        if (($result['method'] ?? null) !== 'fcff-v1') {
            throw new RuntimeException('Unexpected DCF calculation version.');
        }
        foreach (['enterprise_value', 'equity_value', 'fair_value', 'discounted_terminal_value'] as $field) {
            if (! is_string($result[$field] ?? null) || ! is_numeric($result[$field])) {
                throw new RuntimeException('Invalid DCF calculation result.');
            }
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $inputs
     * @return array<string, mixed>
     */
    public function evaluateRelativePe(array $inputs): array
    {
        $result = $this->request('/v1/relative-pe', $inputs);
        if (($result['method'] ?? null) !== 'relative-pe-annual-v1'
            || ! is_string($result['fair_value'] ?? null) || ! is_numeric($result['fair_value'])
            || ! is_string($result['peer_median_pe'] ?? null) || ! is_numeric($result['peer_median_pe'])
            || ($result['peer_count'] ?? null) !== count($inputs['peers'])) {
            throw new RuntimeException('Invalid relative valuation result.');
        }

        return $result;
    }

    /** @param array<string, mixed> $inputs
     * @return array<string, mixed>
     */
    public function recommendations(array $inputs): array
    {
        $result = $this->request('/v1/recommendations', $inputs);
        if (($result['method'] ?? null) !== 'recommendation-v1' || ! is_array($result['signals'] ?? null)) {
            throw new RuntimeException('Invalid recommendation calculation.');
        }
        foreach ($result['signals'] as $signal) {
            if (! in_array($signal['strategy'] ?? null, ['short', 'long'], true)
                || ! is_bool($signal['qualifies'] ?? null)
                || ! is_numeric($signal['score'] ?? null) || $signal['score'] < 0 || $signal['score'] > 100
                || ! is_numeric($signal['stop_distance'] ?? null) || $signal['stop_distance'] <= 0 || $signal['stop_distance'] >= 1
                || ! is_array($signal['metrics'] ?? null) || ! is_array($signal['components'] ?? null)) {
                throw new RuntimeException('Invalid recommendation signal.');
            }
        }

        return $result;
    }

    /** @param array<string, mixed> $inputs
     * @return array<string, mixed>
     */
    public function simulateRecommendation(array $inputs): array
    {
        $result = $this->request('/v1/recommendations/simulate', $inputs);
        if (($result['method'] ?? null) !== 'recommendation-v1'
            || ! in_array($result['status'] ?? null, ['pending', 'open', 'completed'], true)
            || ($result['status'] !== 'pending' && ! is_numeric($result['net_return'] ?? null))) {
            throw new RuntimeException('Invalid recommendation simulation.');
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $inputs
     * @return array<string, mixed>
     */
    private function request(string $path, array $inputs): array
    {
        $token = config('research.analytics_token');
        if (! is_string($token) || $token === '') {
            throw new RuntimeException('Analytics credentials are not configured.');
        }

        $response = Http::withToken($token)->acceptJson()->connectTimeout(5)->timeout(25)
            ->post(rtrim((string) config('research.analytics_url'), '/').$path, $inputs);
        if (! $response->successful()) {
            throw new RuntimeException('Analytics returned HTTP '.$response->status().'.');
        }
        $result = $response->json();
        if (! is_array($result)) {
            throw new RuntimeException('Unexpected analytics calculation response.');
        }

        return $result;
    }
}
