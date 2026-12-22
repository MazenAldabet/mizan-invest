<?php

namespace App\Http\Controllers;

use App\Domain\Analytics\OpportunityRanker;
use App\Domain\Compliance\EligibleSecurities;
use App\Domain\Compliance\SpusExternalEligibility;
use App\Domain\MarketData\CurrentCandidateUniverse;
use App\Domain\MarketData\FinancialStatementReader;
use App\Domain\Recommendations\SharePriceLimit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ResearchController extends Controller
{
    public function dashboard(EligibleSecurities $eligibility, CurrentCandidateUniverse $universe, OpportunityRanker $ranker): Response
    {
        $snapshot = $universe->snapshot()->first();
        $sync = DB::table('data_sync_statuses')->select('dataset', 'status')->selectRaw('count(*) as total')
            ->groupBy('dataset', 'status')->get();

        return Inertia::render('dashboard', [
            'opportunities' => $ranker->top(),
            'maxSharePrice' => SharePriceLimit::configured(),
            'message' => session('status'),
            'summary' => [
                'candidates' => DB::table('securities')->where('active', true)->count(),
                'eligible' => $eligibility->query()->count(),
                'priceObservations' => DB::table('price_bars')->count(),
                'financialObservations' => DB::table('financial_facts')->count(),
                'sourcedCandidates' => $universe->securities()->count(),
                'snapshot' => $snapshot ? [
                    'source' => $snapshot->source,
                    'asOf' => $snapshot->as_of,
                    'sourceRows' => $snapshot->source_rows,
                    'excludedRows' => $snapshot->excluded_rows,
                ] : null,
                'sync' => $sync,
                'policy' => config('research.sharia_policy'),
                'externalPolicy' => config('research.sharia_policy') === SpusExternalEligibility::VERSION,
            ],
        ]);
    }

    public function screener(Request $request, EligibleSecurities $eligibility): Response
    {
        $search = trim($request->validate(['q' => ['nullable', 'string', 'max:80']])['q'] ?? '');

        $stocks = $eligibility->query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($filter) use ($search) {
                    $filter->whereRaw('LOWER(security.ticker) LIKE ?', ['%'.strtolower($search).'%'])
                        ->orWhereRaw('LOWER(issuer.legal_name) LIKE ?', ['%'.strtolower($search).'%']);
                });
            })
            ->select('security.id', 'security.ticker', 'security.exchange', 'issuer.legal_name as name', 'assessment.evaluated_at', 'assessment.expires_at')
            ->orderBy('security.ticker')
            ->orderBy('security.id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('screener', [
            'stocks' => $stocks,
            'search' => $search,
            'policy' => config('research.sharia_policy'),
            'externalPolicy' => config('research.sharia_policy') === SpusExternalEligibility::VERSION,
        ]);
    }

    public function stock(string $security, EligibleSecurities $eligibility, FinancialStatementReader $statements): Response
    {
        // The same eligibility query protects direct detail URLs as well as the screener.
        $stock = $eligibility->query()->where('security.id', $security)
            ->first(['security.id', 'security.ticker', 'security.exchange', 'issuer.id as issuer_id',
                'issuer.legal_name as name', 'assessment.evaluated_at', 'assessment.expires_at',
                'methodology.version as policy']);
        abort_if($stock === null, 404);

        $price = DB::table('price_bars')->where('security_id', $stock->id)
            ->orderByDesc('session_date')->orderByDesc('revision')->first(['close', 'session_date', 'provider', 'source_url']);

        $now = now()->toImmutable();
        $valuation = DB::table('valuation_runs')->where('security_id', $stock->id)
            ->where('estimated_at', '<=', $now)
            ->whereBetween('as_of', [$now->subDays(30)->toDateString(), $now->toDateString()])
            ->where(function ($query) use ($price) {
                $query->where('method', 'fcff-v1')
                    ->orWhere(fn ($relative) => $relative->where('method', 'relative-pe-annual-v1')->where('as_of', $price->session_date ?? null));
            })
            ->orderByRaw("CASE WHEN method = 'fcff-v1' THEN 0 ELSE 1 END")
            ->orderByDesc('as_of')->orderByDesc('id')->first();

        if ($valuation?->method === 'relative-pe-annual-v1'
            && ! OpportunityRanker::currentPeerEvidence($valuation->inputs, $eligibility->query()->pluck('security.id')->all())) {
            $valuation = null;
        }

        return Inertia::render('stock', [
            'stock' => $stock,
            'eligibilityEvidence' => $stock->policy === SpusExternalEligibility::VERSION ? [
                'source' => 'SPUS disclosed holdings',
                'source_url' => SpusExternalEligibility::ISSUER_URL,
                'certificate_url' => SpusExternalEligibility::CERTIFICATE_URL,
                'as_of' => DB::table('candidate_snapshots')->where('source', 'SPUS')->orderByDesc('as_of')->orderByDesc('id')->value('as_of'),
            ] : null,
            'price' => $price ? [...(array) $price, 'close' => (string) $price->close] : null,
            'annual' => $statements->latest($stock->issuer_id),
            'quarterly' => $statements->latest($stock->issuer_id, true),
            'valuation' => $valuation ? [
                'method' => $valuation->method,
                'asOf' => $valuation->as_of,
                'inputs' => json_decode($valuation->inputs, true),
                'sources' => json_decode($valuation->sources, true),
                'result' => json_decode($valuation->result, true),
            ] : null,
        ]);
    }
}
