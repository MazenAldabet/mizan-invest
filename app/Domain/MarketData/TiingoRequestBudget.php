<?php

namespace App\Domain\MarketData;

use Illuminate\Support\Facades\DB;

class TiingoRequestBudget
{
    public function reserve(string $ticker): int
    {
        return DB::transaction(function () use ($ticker): int {
            DB::table('provider_budget_locks')->insertOrIgnore(['provider' => 'tiingo']);
            DB::table('provider_budget_locks')->where('provider', 'tiingo')->lockForUpdate()->first();

            $now = now()->toImmutable();
            $history = DB::table('provider_requests')->where('provider', 'tiingo');

            if ((clone $history)->where('requested_at', '>', $now->subHour())->count() >= config('research.tiingo.hourly_limit')) {
                throw new ProviderQuotaExceeded('Tiingo request budget exhausted for this hour.', 3600);
            }
            if ((clone $history)->where('requested_at', '>', $now->subDay())->count() >= config('research.tiingo.daily_limit')) {
                throw new ProviderQuotaExceeded('Tiingo request budget exhausted for today.', 86400);
            }

            // A rolling 31-day budget is deliberately conservative relative to calendar-month limits.
            $month = (clone $history)->where('requested_at', '>', $now->subDays(31));
            $knownSymbol = (clone $month)->where('symbol', $ticker)->exists();
            if (! $knownSymbol && (clone $month)->distinct()->count('symbol') >= config('research.tiingo.monthly_symbol_limit')) {
                throw new ProviderQuotaExceeded('Tiingo unique-symbol budget exhausted.', 86400);
            }

            $reserved = (int) config('research.tiingo.request_reserve_bytes');
            if ((int) (clone $month)->sum('response_bytes') + $reserved > config('research.tiingo.monthly_byte_limit')) {
                throw new ProviderQuotaExceeded('Tiingo estimated bandwidth budget exhausted.', 86400);
            }

            return (int) DB::table('provider_requests')->insertGetId([
                'provider' => 'tiingo',
                'symbol' => $ticker,
                'requested_at' => $now,
                'response_bytes' => $reserved,
            ]);
        });
    }

    public function finish(int $requestId, int $bytes): void
    {
        DB::table('provider_requests')->where('provider', 'tiingo')->where('id', $requestId)
            ->update(['response_bytes' => max(1024, $bytes)]);
    }
}
