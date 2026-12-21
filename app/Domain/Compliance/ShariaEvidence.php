<?php

namespace App\Domain\Compliance;

use Illuminate\Support\Facades\Validator;
use RuntimeException;

class ShariaEvidence
{
    /**
     * @return array{inputs: array<string, string|null>, sources: array<string, mixed>, as_of: string}
     */
    public function read(string $file): array
    {
        if (! is_file($file) || ! is_readable($file) || filesize($file) > 1000000) {
            throw new RuntimeException('Supply a readable evidence JSON file smaller than one megabyte.');
        }

        $contents = file_get_contents($file);
        if ($contents === false) {
            throw new RuntimeException('Unable to read evidence file.');
        }
        $data = json_decode($contents, true);
        if (! is_array($data)) {
            throw new RuntimeException('Evidence must be a JSON object.');
        }

        $numericFields = ['nonpermitted_income', 'total_income', 'debt', 'cash_and_interest_securities', 'receivables', 'average_market_cap'];
        $rules = [
            'as_of' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'activity' => ['required', 'in:pass,fail,unknown'],
            'sources' => ['present', 'array'],
        ];
        foreach ($numericFields as $field) {
            $rules[$field] = ['present', 'nullable', 'string', 'regex:/^\d{1,28}(?:\.\d{1,10})?$/D'];
        }
        $validated = Validator::make($data, $rules)->validate();

        $fields = ['activity', ...$numericFields];
        $inputs = [];
        foreach ($fields as $field) {
            $value = $validated[$field];
            $inputs[$field] = $value;
            if ($value === null || $value === 'unknown') {
                continue;
            }

            $sources = $validated['sources'][$field] ?? null;
            if (! is_array($sources) || $sources === []) {
                throw new RuntimeException("Evidence source is required for {$field}.");
            }
            foreach ($sources as $source) {
                if (! is_array($source) || ! is_string($source['url'] ?? null)
                    || filter_var($source['url'], FILTER_VALIDATE_URL) === false
                    || parse_url($source['url'], PHP_URL_SCHEME) !== 'https'
                    || ! is_string($source['reference'] ?? null) || trim($source['reference']) === '') {
                    throw new RuntimeException("Invalid source URL or reference for {$field}.");
                }
            }
        }

        return ['inputs' => $inputs, 'sources' => $validated['sources'], 'as_of' => $validated['as_of']];
    }
}
