<?php

namespace App\Domain\MarketData;

use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SecFinancialFactsImporter
{
    private const FORMS = ['10-K', '10-K/A', '10-Q', '10-Q/A'];

    public function __construct(private SecClient $client) {}

    public function import(int $issuerId, string $cik): int
    {
        $facts = $this->client->companyFacts($cik);
        $submissions = $this->client->submissions($cik);
        if (str_pad((string) ($facts['cik'] ?? ''), 10, '0', STR_PAD_LEFT) !== $cik
            || str_pad((string) ($submissions['cik'] ?? ''), 10, '0', STR_PAD_LEFT) !== $cik
            || ! is_array($facts['facts'] ?? null)) {
            throw new RuntimeException('SEC response does not match the requested issuer.');
        }

        $recent = $submissions['filings']['recent'] ?? [];
        $filingMetadata = [];
        foreach ($recent['accessionNumber'] ?? [] as $index => $accession) {
            $acceptance = $recent['acceptanceDateTime'][$index] ?? null;
            $filingMetadata[$accession] = [
                'report_date' => $this->validDate($recent['reportDate'][$index] ?? null),
                'accepted_at' => is_string($acceptance) && preg_match('/(?:Z|[+-]\d{2}:\d{2})$/D', $acceptance)
                    ? CarbonImmutable::parse($acceptance)->utc()->toDateTimeString()
                    : null,
            ];
        }

        $observations = [];
        $filings = [];
        $cutoff = now()->subYears(8)->toDateString();
        $now = now();
        $sourceUrl = $this->client->companyFactsUrl($cik);

        foreach (FinancialConcepts::definitions() as $code => $definition) {
            foreach ($definition['tags'] as $tag) {
                foreach (['us-gaap', 'dei'] as $taxonomy) {
                    $rows = $facts['facts'][$taxonomy][$tag]['units'][$definition['unit']] ?? [];
                    foreach ($rows as $row) {
                        if (! is_array($row) || ! in_array($row['form'] ?? null, self::FORMS, true)) {
                            continue;
                        }

                        $end = $this->validDate($row['end'] ?? null);
                        $start = $this->validDate($row['start'] ?? null);
                        $filed = $this->validDate($row['filed'] ?? null);
                        $accession = $row['accn'] ?? '';
                        $value = $row['val'] ?? null;
                        if ($end === null || $end < $cutoff || $filed === null || $filed > $now->toDateString() || $end > $filed
                            || ! is_string($accession) || ! preg_match('/^\d{10}-\d{2}-\d{6}$/D', $accession)
                            || ! is_numeric($value) || ! is_finite((float) $value)
                            || ($definition['kind'] === 'flow' && ($start === null || $start > $end))
                            || ($definition['kind'] === 'balance' && $start !== null)) {
                            continue;
                        }

                        $filing = [
                            'issuer_id' => $issuerId,
                            'accession' => $accession,
                            'form_type' => $row['form'],
                            'filed_date' => $filed,
                            'report_date' => $filingMetadata[$accession]['report_date'] ?? null,
                            'accepted_at' => $filingMetadata[$accession]['accepted_at'] ?? null,
                            'source_url' => 'https://www.sec.gov/Archives/edgar/data/'.ltrim($cik, '0').'/'.str_replace('-', '', $accession).'/'.$accession.'-index.html',
                        ];
                        $filings[$accession] = $filing;

                        $fact = [
                            'issuer_id' => $issuerId,
                            'taxonomy' => $taxonomy,
                            'source_tag' => $tag,
                            'metric_code' => $code,
                            'unit' => $definition['unit'],
                            'period_start' => $start,
                            'period_end' => $end,
                            'value' => (string) $value,
                            'fiscal_year' => is_int($row['fy'] ?? null) && $row['fy'] >= 1900 && $row['fy'] <= 2200 ? $row['fy'] : null,
                            'fiscal_period' => in_array($row['fp'] ?? null, ['FY', 'Q1', 'Q2', 'Q3', 'Q4'], true) ? $row['fp'] : null,
                            'frame' => is_string($row['frame'] ?? null) ? substr($row['frame'], 0, 30) : null,
                            'source_url' => $sourceUrl,
                        ];
                        $hash = hash('sha256', json_encode([...$fact, 'accession' => $accession], JSON_THROW_ON_ERROR));
                        $observations[$hash] = [...$fact, 'accession' => $accession, 'recorded_at' => $now, 'content_hash' => $hash];
                    }
                }
            }
        }

        if ($observations === []) {
            throw new RuntimeException('No usable SEC financial observations found for this issuer.');
        }

        $sic = (string) ($submissions['sic'] ?? '');
        $description = $submissions['sicDescription'] ?? null;

        return DB::transaction(function () use ($issuerId, $filings, $observations, $sic, $description): int {
            DB::table('issuers')->where('id', $issuerId)->lockForUpdate()->first();
            if (preg_match('/^\d{4}$/D', $sic) && $sic !== '0000') {
                DB::table('issuers')->where('id', $issuerId)->update([
                    'sic_code' => $sic,
                    'sic_description' => is_string($description) ? substr($description, 0, 255) : null,
                ]);
            }
            foreach ($filings as $filing) {
                DB::table('filings')->insertOrIgnore([$filing]);
                $metadata = array_filter([
                    'accepted_at' => $filing['accepted_at'],
                    'report_date' => $filing['report_date'],
                ], fn ($value) => $value !== null);

                foreach ($metadata as $column => $value) {
                    DB::table('filings')->where('issuer_id', $issuerId)
                        ->where('accession', $filing['accession'])->whereNull($column)->update([$column => $value]);
                }
            }
            $ids = DB::table('filings')->where('issuer_id', $issuerId)->pluck('id', 'accession');
            $rows = [];
            foreach ($observations as $fact) {
                $filingId = $ids[$fact['accession']] ?? null;
                if ($filingId === null) {
                    throw new RuntimeException('SEC fact references an unresolved filing.');
                }
                unset($fact['accession']);
                $rows[] = [...$fact, 'filing_id' => $filingId];
            }

            $inserted = 0;
            foreach (array_chunk($rows, 150) as $chunk) {
                $inserted += DB::table('financial_facts')->insertOrIgnore($chunk);
            }

            return $inserted;
        });
    }

    private function validDate(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value ? $value : null;
    }
}
