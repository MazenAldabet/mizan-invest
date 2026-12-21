<?php

namespace App\Jobs;

use App\Domain\MarketData\CurrentCandidateUniverse;
use App\Domain\MarketData\ProviderQuotaExceeded;
use App\Domain\MarketData\SecFinancialFactsImporter;
use App\Domain\MarketData\TiingoPriceImporter;
use DateTimeInterface;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class RefreshCandidateData implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 0;

    public int $maxExceptions = 3;

    public int $timeout = 150;

    public int $uniqueFor = 172800;

    public function __construct(public int $securityId, public string $dataset) {}

    public function uniqueId(): string
    {
        return $this->securityId.':'.$this->dataset;
    }

    public function retryUntil(): DateTimeInterface
    {
        return now()->addHours(47);
    }

    /** @return list<int> */
    public function backoff(): array
    {
        return [60, 300, 900];
    }

    public function handle(
        CurrentCandidateUniverse $universe,
        TiingoPriceImporter $prices,
        SecFinancialFactsImporter $financials,
    ): void {
        $security = $universe->securities()->where('security.id', $this->securityId)
            ->first(['security.id', 'security.ticker', 'issuer.id as issuer_id', 'issuer.cik']);
        if ($security === null) {
            return;
        }
        $identity = ['security_id' => $this->securityId, 'dataset' => $this->dataset];
        $priorSuccess = DB::table('data_sync_statuses')->where($identity)->value('last_success_at');

        DB::table('data_sync_statuses')->upsert([[
            ...$identity,
            'status' => 'running',
            'last_attempt_at' => now(),
            'error' => null,
        ]], ['security_id', 'dataset'], ['status', 'last_attempt_at', 'error']);

        try {
            $count = match ($this->dataset) {
                'prices' => $this->importPrices($prices, $security->ticker, $priorSuccess !== null),
                'financials' => $financials->import($security->issuer_id, $security->cik),
                default => throw new RuntimeException('Unsupported candidate dataset.'),
            };
            DB::table('data_sync_statuses')->where($identity)->update([
                'status' => 'succeeded',
                'last_success_at' => now(),
                'rows_added' => $count,
                'error' => null,
            ]);
        } catch (ProviderQuotaExceeded $error) {
            DB::table('data_sync_statuses')->where($identity)->update([
                'status' => 'deferred',
                'error' => $error->getMessage(),
            ]);

            $this->release($error->retryAfter);
        } catch (Throwable $error) {
            DB::table('data_sync_statuses')->where($identity)->update([
                'status' => 'failed',
                'error' => 'Data synchronization failed; see worker logs.',
            ]);

            throw $error;
        }
    }

    private function importPrices(TiingoPriceImporter $importer, string $ticker, bool $previouslySynced): int
    {
        $now = now('America/New_York')->toImmutable();
        $end = $now->hour >= 21 ? $now : $now->subDay();
        $latest = DB::table('price_bars')->where('security_id', $this->securityId)->max('session_date');

        // Backfill three years once, then overlap recent days to pick up revisions.
        $start = $previouslySynced && is_string($latest)
            ? min($end->subDays(7)->toDateString(), $latest)
            : $end->subYears(3)->subDays(7)->toDateString();

        $count = $importer->import($this->securityId, str_replace('.', '-', $ticker), $start, $end->toDateString());
        if ($count === 0 && $latest === null) {
            throw new RuntimeException('No Tiingo price observations available for this candidate.');
        }

        return $count;
    }
}
