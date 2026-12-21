<?php

namespace App\Domain\MarketData;

use DateTimeImmutable;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class SpusHoldings
{
    public const SOURCE_URL = 'https://www.sp-funds.com/wp-content/uploads/data/TidalFG_Holdings_SPUS.csv';

    /**
     * @return array{date: string, hash: string, source_rows: int, excluded_rows: int, symbols: list<array{source: string, lookup: string}>}
     */
    public function fetch(): array
    {
        $response = Http::accept('text/csv')->connectTimeout(10)->timeout(45)->get(self::SOURCE_URL);
        if (! $response->successful()) {
            throw new RuntimeException('SPUS holdings returned HTTP '.$response->status().'.');
        }

        return $this->parse($response->body());
    }

    /**
     * @return array{date: string, hash: string, source_rows: int, excluded_rows: int, symbols: list<array{source: string, lookup: string}>}
     */
    public function parse(string $csv): array
    {
        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            throw new RuntimeException('Could not read holdings snapshot.');
        }

        try {
            fwrite($stream, $csv);
            rewind($stream);
            $header = fgetcsv($stream, escape: '');
            if ($header === false) {
                throw new RuntimeException('Empty SPUS holdings snapshot.');
            }
            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
            $columns = array_flip($header);
            foreach (['Date', 'Account', 'StockTicker', 'CUSIP', 'Price'] as $required) {
                if (! isset($columns[$required])) {
                    throw new RuntimeException('Unexpected SPUS holdings CSV header.');
                }
            }

            $date = null;
            $symbols = [];
            $seen = [];
            $sourceRows = 0;
            $excluded = 0;
            while (($row = fgetcsv($stream, escape: '')) !== false) {
                if ($row === [null]) {
                    continue;
                }
                if (count($row) !== count($header) || $row[$columns['Account']] !== 'SPUS') {
                    throw new RuntimeException('Malformed or unexpected holding in SPUS snapshot.');
                }

                $sourceRows++;
                $rawDate = (string) $row[$columns['Date']];
                $parsed = DateTimeImmutable::createFromFormat('!m/d/Y', $rawDate);
                if ($parsed === false || $parsed->format('m/d/Y') !== $rawDate) {
                    throw new RuntimeException('Invalid SPUS holdings date.');
                }
                $rowDate = $parsed->format('Y-m-d');
                if ($date !== null && $date !== $rowDate) {
                    throw new RuntimeException('SPUS response contains multiple holdings dates.');
                }
                $date = $rowDate;

                $ticker = strtoupper(trim((string) $row[$columns['StockTicker']]));
                $cusip = trim((string) $row[$columns['CUSIP']]);
                $price = $row[$columns['Price']];
                if (! preg_match('/^[A-Z][A-Z0-9.\-]{0,9}$/D', $ticker)
                    || ! preg_match('/^[A-Z0-9]{9}$/D', $cusip)
                    || ! is_numeric($price) || (float) $price <= 0
                    || isset($seen[$ticker])) {
                    $excluded++;

                    continue;
                }

                $seen[$ticker] = true;
                $symbols[] = ['source' => $ticker, 'lookup' => str_replace('.', '-', $ticker)];
            }
        } finally {
            fclose($stream);
        }

        if ($date === null || $date > now()->toDateString() || $symbols === []) {
            throw new RuntimeException('No dated equity candidates in SPUS snapshot.');
        }

        return [
            'date' => $date,
            'hash' => hash('sha256', $csv),
            'source_rows' => $sourceRows,
            'excluded_rows' => $excluded,
            'symbols' => $symbols,
        ];
    }
}
