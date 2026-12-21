<?php

namespace App\Domain\Compliance;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class EligibleSecurities
{
    public function query(): Builder
    {
        if (config('research.sharia_policy') === SpusExternalEligibility::VERSION) {
            return app(SpusExternalEligibility::class)->query();
        }

        $now = now();

        return DB::table('securities as security')
            ->join('issuers as issuer', 'issuer.id', '=', 'security.issuer_id')
            ->join('sharia_assessments as assessment', 'assessment.security_id', '=', 'security.id')
            ->join('methodology_versions as methodology', 'methodology.id', '=', 'assessment.methodology_version_id')
            ->where('security.active', true)
            ->where('methodology.family', 'sharia')
            ->where('methodology.version', config('research.sharia_policy'))
            ->where('methodology.status', 'approved')
            ->where('methodology.approved_at', '<=', $now)
            ->where('methodology.effective_at', '<=', $now)
            ->whereNotNull('methodology.review_reference')
            ->where('assessment.status', 'pass')
            ->where('assessment.evaluated_at', '<=', $now)
            ->where('assessment.expires_at', '>', $now)
            ->where('assessment.reviewed_at', '<=', $now)
            ->whereNotNull('assessment.review_reference')
            ->whereNotExists(function (Builder $newer) use ($now): void {
                $newer->selectRaw('1')
                    ->from('sharia_assessments as later')
                    ->whereColumn('later.security_id', 'assessment.security_id')
                    ->whereColumn('later.methodology_version_id', 'assessment.methodology_version_id')
                    ->where('later.evaluated_at', '<=', $now)
                    ->where(function (Builder $order): void {
                        $order->whereColumn('later.evaluated_at', '>', 'assessment.evaluated_at')
                            ->orWhere(function (Builder $tie): void {
                                $tie->whereColumn('later.evaluated_at', 'assessment.evaluated_at')
                                    ->whereColumn('later.id', '>', 'assessment.id');
                            });
                    });
            });
    }
}
