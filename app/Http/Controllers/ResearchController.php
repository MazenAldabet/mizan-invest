<?php

namespace App\Http\Controllers;

use App\Domain\Compliance\EligibleSecurities;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ResearchController extends Controller
{
    public function dashboard(EligibleSecurities $eligibility): Response
    {
        return Inertia::render('dashboard', [
            'summary' => [
                'candidates' => DB::table('securities')->where('active', true)->count(),
                'eligible' => $eligibility->query()->count(),
                'priceObservations' => DB::table('price_bars')->count(),
                'policy' => config('research.sharia_policy'),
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
        ]);
    }
}
