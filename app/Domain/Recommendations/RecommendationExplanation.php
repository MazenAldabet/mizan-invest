<?php

namespace App\Domain\Recommendations;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class RecommendationExplanation
{
    public function generate(\stdClass $recommendation): void
    {
        $key = config('research.openai_key');
        $model = config('research.openai_model');
        if (! is_string($key) || $key === '' || ! is_string($model) || $model === '') {
            throw new RuntimeException('OpenAI interpretation is not configured.');
        }
        if (DB::table('recommendation_explanations')->where('stock_recommendation_id', $recommendation->id)->exists()) {
            return;
        }
        $generated = Cache::lock('recommendation-explanation:'.$recommendation->id, 45)->get(function () use ($recommendation, $key, $model): bool {
            if (DB::table('recommendation_explanations')->where('stock_recommendation_id', $recommendation->id)->exists()) {
                return true;
            }
            $this->requestExplanation($recommendation, $key, $model);

            return true;
        });
        if (! $generated) {
            throw new RuntimeException('AI interpretation is already in progress.');
        }
    }

    private function requestExplanation(\stdClass $recommendation, string $key, string $model): void
    {
        $signal = json_decode($recommendation->result, true, 512, JSON_THROW_ON_ERROR);
        $evidence = ['components' => $signal['components'], 'metrics' => $signal['metrics'], 'strategy' => $signal['strategy']];
        $codes = array_keys($signal['components']);
        $risks = ['volatility', 'drawdown', 'liquidity', 'model_uncertainty'];
        $schema = ['type' => 'object', 'additionalProperties' => false, 'properties' => [
            'primary_factor' => ['type' => 'string', 'enum' => $codes],
            'secondary_factor' => ['type' => 'string', 'enum' => $codes],
            'primary_risk' => ['type' => 'string', 'enum' => $risks],
        ], 'required' => ['primary_factor', 'secondary_factor', 'primary_risk']];
        $response = Http::withToken($key)->acceptJson()->connectTimeout(5)->timeout(30)->post('https://api.openai.com/v1/responses', [
            'model' => $model, 'store' => false, 'max_output_tokens' => 300,
            'instructions' => 'Interpret the supplied deterministic observations. Select the two most important distinct score components and the most relevant risk to review. Return only the permitted evidence identifiers. Do not infer prices, events, or facts. The score and eligibility are fixed.',
            'input' => json_encode($evidence, JSON_THROW_ON_ERROR),
            'text' => ['format' => ['type' => 'json_schema', 'name' => 'recommendation_evidence', 'strict' => true, 'schema' => $schema]],
        ]);
        if (! $response->successful() || $response->json('status') !== 'completed') {
            throw new RuntimeException('AI interpretation is temporarily unavailable.');
        }
        $text = '';
        foreach ($response->json('output', []) as $item) {
            if (($item['type'] ?? null) !== 'message') {
                continue;
            }
            foreach ($item['content'] ?? [] as $content) {
                if (($content['type'] ?? null) === 'output_text' && is_string($content['text'] ?? null)) {
                    $text = $content['text'];
                }
            }
        }
        $result = json_decode($text, true);
        if (! is_array($result) || ! in_array($result['primary_factor'] ?? null, $codes, true)
            || ! in_array($result['secondary_factor'] ?? null, $codes, true) || $result['primary_factor'] === $result['secondary_factor']
            || ! in_array($result['primary_risk'] ?? null, $risks, true)) {
            throw new RuntimeException('AI interpretation did not match the supplied evidence.');
        }
        DB::table('recommendation_explanations')->insertOrIgnore(['stock_recommendation_id' => $recommendation->id,
            'model' => $model, 'result' => json_encode(array_intersect_key($result, $schema['properties']), JSON_THROW_ON_ERROR), 'generated_at' => now()]);
    }
}
