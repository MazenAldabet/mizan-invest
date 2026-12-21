<?php

namespace App\Domain\MarketData;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class SpusCandidateImporter
{
    public function __construct(private SpusHoldings $holdings, private SecReferenceImporter $referenceImporter) {}

    /** @return array{date: string, source_rows: int, excluded_rows: int, matched: int, unresolved: int} */
    public function import(): array
    {
        DB::table('source_sync_statuses')->upsert([[
            'source' => 'SPUS', 'status' => 'running', 'last_attempt_at' => now(), 'error' => null,
        ]], ['source'], ['status', 'last_attempt_at', 'error']);

        try {
            $snapshot = $this->holdings->fetch();
            $key = ['source' => 'SPUS', 'as_of' => $snapshot['date'], 'content_hash' => $snapshot['hash']];
            $existingId = DB::table('candidate_snapshots')->where($key)->value('id');
            $existingUnresolved = $existingId && DB::table('candidate_memberships')->where('candidate_snapshot_id', $existingId)->whereNull('security_id')->exists();
            if (! $existingId || $existingUnresolved) {
                $result = $this->referenceImporter->import(array_column($snapshot['symbols'], 'lookup'), strict: false);
                DB::transaction(function () use ($snapshot, $key, $result): void {
                    DB::table('candidate_snapshots')->insertOrIgnore([[
                        ...$key,
                        'source_url' => SpusHoldings::SOURCE_URL,
                        'source_rows' => $snapshot['source_rows'],
                        'excluded_rows' => $snapshot['excluded_rows'],
                        'observed_at' => now(),
                    ]]);
                    $snapshotId = DB::table('candidate_snapshots')->where($key)->value('id');
                    foreach ($snapshot['symbols'] as $index => $symbol) {
                        $securityId = $result['matched'][$symbol['lookup']] ?? null;
                        $identity = ['candidate_snapshot_id' => $snapshotId, 'source_ticker' => $symbol['source']];
                        $status = $securityId !== null ? 'matched' : ($result['rejected'][$symbol['lookup']] ?? 'unresolved');
                        DB::table('candidate_memberships')->insertOrIgnore([[
                            ...$identity,
                            'security_id' => $securityId,
                            'position' => $index + 1,
                            'match_status' => $status,
                        ]]);
                        if ($securityId !== null) {
                            DB::table('candidate_memberships')->where($identity)->whereNull('security_id')
                                ->update(['security_id' => $securityId, 'match_status' => 'matched']);
                        }
                    }
                });
            }

            $snapshotId = DB::table('candidate_snapshots')->where($key)->value('id');
            if ($snapshotId === null) {
                throw new RuntimeException('Candidate snapshot could not be persisted.');
            }
            $members = DB::table('candidate_memberships')->where('candidate_snapshot_id', $snapshotId);
            DB::table('source_sync_statuses')->where('source', 'SPUS')->update(['status' => 'succeeded', 'last_success_at' => now(), 'error' => null]);

            return [
                'date' => $snapshot['date'],
                'source_rows' => $snapshot['source_rows'],
                'excluded_rows' => $snapshot['excluded_rows'],
                'matched' => (clone $members)->whereNotNull('security_id')->count(),
                'unresolved' => (clone $members)->whereNull('security_id')->count(),
            ];
        } catch (Throwable $error) {
            DB::table('source_sync_statuses')->where('source', 'SPUS')->update([
                'status' => 'failed',
                'error' => 'Holdings refresh failed; see worker logs.',
            ]);

            throw $error;
        }
    }
}
