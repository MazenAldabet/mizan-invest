<?php

namespace App\Http\Controllers;

use App\Domain\MarketData\CandidateRefreshDispatcher;
use App\Domain\MarketData\CurrentCandidateUniverse;
use App\Jobs\RefreshSpusSnapshot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class MarketDataController extends Controller
{
    public function index(CurrentCandidateUniverse $universe, Request $request): Response
    {
        $snapshot = $universe->snapshot()->first();
        $candidates = DB::table('candidate_memberships as candidate')
            ->leftJoin('securities as security', 'security.id', '=', 'candidate.security_id')
            ->leftJoin('issuers as issuer', 'issuer.id', '=', 'security.issuer_id')
            ->leftJoin('data_sync_statuses as prices', function ($join) {
                $join->on('prices.security_id', '=', 'security.id')->where('prices.dataset', 'prices');
            })
            ->leftJoin('data_sync_statuses as financials', function ($join) {
                $join->on('financials.security_id', '=', 'security.id')->where('financials.dataset', 'financials');
            })
            ->where('candidate.candidate_snapshot_id', $snapshot->id ?? null)
            ->select('candidate.source_ticker as ticker', 'issuer.legal_name as name', 'candidate.match_status',
                'prices.status as prices_status', 'prices.last_success_at as prices_at',
                'financials.status as financials_status', 'financials.last_success_at as financials_at')
            ->orderBy('candidate.position')
            ->paginate(25);

        return Inertia::render('data', [
            'snapshot' => $snapshot ? [
                'asOf' => $snapshot->as_of, 'source' => $snapshot->source,
                'sourceRows' => $snapshot->source_rows, 'excludedRows' => $snapshot->excluded_rows,
            ] : null,
            'candidates' => $candidates,
            'sourceStatus' => DB::table('source_sync_statuses')->where('source', 'SPUS')->first(['status', 'last_attempt_at', 'last_success_at', 'error']),
            'defaultLimit' => config('research.refresh_cohort_limit'),
            'message' => $request->session()->get('status'),
        ]);
    }

    public function run(): RedirectResponse
    {
        $limit = max(1, min(400, (int) config('research.refresh_cohort_limit')));
        RefreshSpusSnapshot::dispatch($limit);

        return redirect()->route('dashboard')->with('status', 'Research refresh submitted. Stock data will be collected in the background.');
    }

    public function snapshot(): RedirectResponse
    {
        RefreshSpusSnapshot::dispatch();

        return redirect()->route('data.index')->with('status', 'Holdings refresh submitted. Reload to check progress.');
    }

    public function refresh(Request $request, CandidateRefreshDispatcher $dispatcher): RedirectResponse
    {
        $validated = $request->validate(['limit' => ['required', 'integer', 'min:1', 'max:400']]);
        $count = $dispatcher->dispatch((int) $validated['limit']);

        return redirect()->route('data.index')->with('status', $count > 0
            ? "Refresh requests submitted for {$count} candidates."
            : 'Import the holdings snapshot before requesting financial data.');
    }
}
