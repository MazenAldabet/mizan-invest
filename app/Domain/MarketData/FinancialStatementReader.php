<?php

namespace App\Domain\MarketData;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class FinancialStatementReader
{
    /**
     * Select the most recent dated filing and compatible reported facts.
     * Missing entries remain null; quarterly cumulative facts are not presented
     * as standalone quarters.
     *
     * @return array<string, mixed>|null
     */
    public function latest(int $issuerId, bool $quarterly = false, ?CarbonImmutable $cutoff = null): ?array
    {
        $filing = DB::table('filings')->where('issuer_id', $issuerId)
            ->whereIn('form_type', $quarterly ? ['10-Q', '10-Q/A'] : ['10-K', '10-K/A'])
            ->whereNotNull('report_date')
            ->when($cutoff, fn ($query) => $query->where('filed_date', '<=', $cutoff->toDateString())->where(fn ($query) => $query->whereNull('accepted_at')->orWhere('accepted_at', '<=', $cutoff)))
            ->orderByDesc('report_date')->orderByDesc('filed_date')->orderByDesc('id')
            ->first();

        if ($filing === null) {
            return null;
        }

        $facts = DB::table('financial_facts')->where('filing_id', $filing->id)
            ->where('period_end', $filing->report_date)->when($cutoff, fn ($query) => $query->where('recorded_at', '<=', $cutoff))->orderByDesc('id')->get()->groupBy('metric_code');

        $lines = [];
        foreach (FinancialConcepts::definitions() as $code => $definition) {
            $alternatives = $facts->get($code, collect())->filter(function ($fact) use ($definition, $quarterly): bool {
                if ($definition['kind'] === 'balance') {
                    return $fact->period_start === null;
                }
                if ($fact->period_start === null) {
                    return false;
                }

                $duration = (int) CarbonImmutable::parse($fact->period_start)->diffInDays(CarbonImmutable::parse($fact->period_end));

                return $quarterly ? $duration >= 70 && $duration <= 110 : $duration >= 300 && $duration <= 400;
            });

            $chosen = null;
            foreach ($definition['tags'] as $tag) {
                $matches = $alternatives->where('source_tag', $tag)->unique(
                    fn ($fact) => $fact->period_start.'|'.$fact->value,
                );
                if ($matches->isNotEmpty()) {
                    $chosen = $matches->count() === 1 ? $matches->first() : null;
                    break;
                }
            }

            $lines[] = [
                'code' => $code,
                'label' => $definition['label'],
                'unit' => $definition['unit'],
                'value' => $chosen !== null ? (string) $chosen->value : null,
                'source_tag' => $chosen->source_tag ?? null,
                'fact_id' => $chosen->id ?? null,
                'period_start' => $chosen->period_start ?? null,
                'period_end' => $chosen->period_end ?? null,
            ];
        }

        return [
            'form' => $filing->form_type,
            'period_end' => $filing->report_date,
            'filed_date' => $filing->filed_date,
            'accepted_at' => $filing->accepted_at,
            'accession' => $filing->accession,
            'source_url' => $filing->source_url,
            'lines' => $lines,
        ];
    }
}
