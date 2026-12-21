<?php

namespace App\Console\Commands;

use App\Domain\Analytics\AnalyticsClient;
use App\Domain\Compliance\EligibleSecurities;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

class EstimateDcfValuation extends Command
{
    protected $signature = 'valuation:dcf {symbol} {assumptions : Explicit sourced assumptions JSON file}';

    protected $description = 'Run a deterministic FCFF scenario for a currently reviewed Sharia-eligible security';

    public function handle(EligibleSecurities $eligibility, AnalyticsClient $analytics): int
    {
        $securities = $eligibility->query()->where('security.ticker', strtoupper($this->argument('symbol')))->get(['security.id']);
        if ($securities->count() !== 1) {
            $this->error('Select a currently Sharia-eligible stock with a unique identity.');

            return self::FAILURE;
        }
        $securityId = $securities->first()->id;

        try {
            $file = $this->argument('assumptions');
            if (! is_file($file) || ! is_readable($file) || filesize($file) > 1000000) {
                throw new RuntimeException('Supply a bounded local assumptions JSON file.');
            }
            $data = json_decode((string) file_get_contents($file), true);
            if (! is_array($data)) {
                throw new RuntimeException('DCF assumptions must be a JSON object.');
            }

            $decimal = ['required', 'string', 'regex:/^-?\d{1,28}(?:\.\d{1,10})?$/D'];
            $rules = [
                'as_of' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
                'sources' => ['required', 'array', 'min:1'],
                'sources.*.url' => ['required', 'url:https'],
                'sources.*.reference' => ['required', 'string', 'max:500'],
                'inputs' => ['required', 'array'],
                'inputs.cash_flows' => ['required', 'array', 'size:5'],
                'inputs.cash_flows.*' => $decimal,
            ];
            $numeric = ['terminal_cash_flow', 'wacc', 'terminal_growth', 'nonoperating_assets', 'debt', 'other_claims', 'diluted_shares'];
            foreach ($numeric as $field) {
                $rules['inputs.'.$field] = $decimal;
            }
            $validated = Validator::make($data, $rules)->validate();
            $inputs = ['cash_flows' => array_values($validated['inputs']['cash_flows'])];
            foreach ($numeric as $field) {
                $inputs[$field] = $validated['inputs'][$field];
            }

            $result = $analytics->evaluateDcf($inputs);
            $hash = hash('sha256', json_encode([
                'as_of' => $validated['as_of'],
                'inputs' => $inputs,
                'sources' => $validated['sources'],
            ], JSON_THROW_ON_ERROR));

            DB::table('valuation_runs')->insertOrIgnore([[
                'security_id' => $securityId,
                'method' => $result['method'],
                'as_of' => $validated['as_of'],
                'input_hash' => $hash,
                'inputs' => json_encode($inputs, JSON_THROW_ON_ERROR),
                'sources' => json_encode($validated['sources'], JSON_THROW_ON_ERROR),
                'result' => json_encode($result, JSON_THROW_ON_ERROR),
                'estimated_at' => now(),
            ]]);
            $this->info('Stored explicit FCFF fair-value scenario: '.$result['fair_value'].' USD per share.');

            return self::SUCCESS;
        } catch (RuntimeException $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }
    }
}
