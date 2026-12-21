<?php

namespace App\Console\Commands;

use App\Domain\Analytics\AnalyticsClient;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

class ReviewShariaAssessment extends Command
{
    protected $signature = 'sharia:review {assessment : Unreviewed assessment ID} {--review-reference= : Qualified reviewer and evidence reference}';

    protected $description = 'Record qualified review of the latest result under an explicitly approved policy';

    public function handle(): int
    {
        $reference = Validator::make(['review_reference' => $this->option('review-reference')], [
            'review_reference' => ['required', 'string', 'min:10', 'max:255'],
        ])->validate()['review_reference'];

        try {
            $id = DB::transaction(function () use ($reference): int {
                $assessment = DB::table('sharia_assessments')->where('id', $this->argument('assessment'))->first();
                if ($assessment === null || $assessment->reviewed_at !== null) {
                    throw new RuntimeException('Select an existing unreviewed assessment.');
                }
                DB::table('securities')->where('id', $assessment->security_id)->lockForUpdate()->first();

                $now = now();
                $method = DB::table('methodology_versions')->where('id', $assessment->methodology_version_id)
                    ->where('family', 'sharia')->where('version', AnalyticsClient::SHARIA_VERSION)
                    ->where('status', 'approved')->where('approved_at', '<=', $now)
                    ->where('effective_at', '<=', $now)->whereNotNull('review_reference')->first();
                $latest = DB::table('sharia_assessments')->where('security_id', $assessment->security_id)
                    ->where('methodology_version_id', $assessment->methodology_version_id)
                    ->orderByDesc('evaluated_at')->orderByDesc('id')->first();
                if ($method === null || (int) ($latest->id ?? 0) !== (int) $assessment->id || CarbonImmutable::parse($assessment->expires_at)->lessThanOrEqualTo($now)) {
                    throw new RuntimeException('The assessment must be current and its exact methodology approved.');
                }
                $payload = json_decode($assessment->evidence, true);
                if (($payload['calculation']['method'] ?? null) !== AnalyticsClient::SHARIA_VERSION
                    || ($payload['calculation']['status'] ?? null) !== $assessment->status) {
                    throw new RuntimeException('The assessment lacks a matching deterministic calculation.');
                }

                return (int) DB::table('sharia_assessments')->insertGetId([
                    'security_id' => $assessment->security_id,
                    'methodology_version_id' => $assessment->methodology_version_id,
                    'status' => $assessment->status,
                    'evaluated_at' => $assessment->evaluated_at,
                    'expires_at' => $assessment->expires_at,
                    'reviewed_at' => $now,
                    'review_reference' => $reference,
                    'evidence' => $assessment->evidence,
                ]);
            });

            $this->info("Recorded reviewed assessment {$id}.");

            return self::SUCCESS;
        } catch (RuntimeException $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }
    }
}
