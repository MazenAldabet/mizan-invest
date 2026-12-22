<?php

namespace App\Http\Controllers;

use App\Domain\Analytics\OpportunityRanker;
use App\Domain\Compliance\EligibleSecurities;
use App\Domain\Recommendations\RecommendationExplanation;
use App\Domain\Recommendations\RecommendationPerformance;
use App\Domain\Recommendations\RecommendationPublisher;
use App\Domain\Recommendations\SharePriceLimit;
use App\Jobs\RunRecommendationBacktest;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class RecommendationController extends Controller
{
    public function index(Request $request, EligibleSecurities $eligibility): Response
    {
        $strategy = $request->validate(['strategy' => 'nullable|in:short,long'])['strategy'] ?? 'long';
        $policy = config('research.sharia_policy');
        $maxPrice = SharePriceLimit::configured();
        $current = DB::table('stock_recommendations')->where('policy', $policy)->where('strategy', $strategy)
            ->where('method', RecommendationPublisher::VERSION)->where('published_at', '<=', now())
            ->where('price_date', '>=', now()->subDays(7)->toDateString())->select('stock_recommendations.*')
            ->selectRaw('ROW_NUMBER() OVER (PARTITION BY security_id ORDER BY price_date DESC, id DESC) as row_rank');
        $eligibleIds = $eligibility->query()->pluck('security.id')->all();
        $marketTime = now()->setTimezone('America/New_York');
        $lastSession = $marketTime->hour < 16 ? $marketTime->subDay()->toDateString() : $marketTime->toDateString();
        $latestQuotes = DB::table('price_bars')->where('provider', 'tiingo')->where('known_at', '<=', now())->where('session_date', '<=', $lastSession)->select('id', 'security_id', 'session_date')->selectRaw('ROW_NUMBER() OVER (PARTITION BY security_id ORDER BY session_date DESC, revision DESC, id DESC) as latest_rank');
        $signals = $eligibility->query()->joinSub($current, 'r', fn ($join) => $join->on('r.security_id', '=', 'security.id')->where('r.row_rank', 1))
            ->joinSub($latestQuotes, 'quote', fn ($join) => $join->on('quote.security_id', '=', 'security.id')->on('quote.session_date', '=', 'r.price_date')->where('quote.latest_rank', 1))
            ->leftJoin('recommendation_explanations as x', 'x.stock_recommendation_id', '=', 'r.id')
            ->where('security.currency', 'USD')->where('r.price', '<', $maxPrice)
            ->where('r.qualifies', true)->orderByDesc('r.score')->orderBy('security.id')
            ->get(['r.id', 'r.security_id', 'security.ticker', 'issuer.legal_name as name', 'r.price', 'r.score', 'r.price_date', 'r.signal_date', 'r.evidence', 'r.result', 'quote.id as latest_price_id', 'x.result as explanation'])
            ->filter(function ($row) use ($eligibleIds, $strategy) {
                $evidence = json_decode($row->evidence, true);
                $priceIds = $evidence['price_ids'] ?? [];
                if ($priceIds === [] || (int) end($priceIds) !== (int) $row->latest_price_id) {
                    return false;
                }
                if ($strategy === 'short') {
                    return true;
                }
                $valuationId = $evidence['valuation_id'] ?? null;
                $valuation = DB::table('valuation_runs')->where('id', $valuationId)->first(['method', 'inputs']);

                return $valuation && ($valuation->method === 'fcff-v1' || OpportunityRanker::currentPeerEvidence($valuation->inputs, $eligibleIds));
            })->take(20)->values()
            ->map(fn ($row) => [...(array) $row, 'price' => (string) $row->price, 'score' => (string) $row->score,
                'result' => json_decode($row->result, true), 'evidence' => json_decode($row->evidence, true), 'explanation' => $row->explanation ? json_decode($row->explanation, true) : null]);
        $archive = DB::table('stock_recommendations as r')->join('securities as s', 's.id', '=', 'r.security_id')
            ->leftJoin('recommendation_outcomes as o', 'o.stock_recommendation_id', '=', 'r.id')
            ->where('r.method', RecommendationPublisher::VERSION)->where('r.policy', $policy)->where('r.strategy', $strategy)->where('r.qualifies', true)
            ->where('s.currency', 'USD')->where('r.price', '<', $maxPrice);
        $completed = (clone $archive)->where('o.status', 'completed')->pluck('o.result')->map(fn ($value) => json_decode($value, true));
        $performance = RecommendationPerformance::summarize($completed);
        $history = (clone $archive)->orderByDesc('r.signal_date')->orderByDesc('r.id')->limit(30)
            ->get(['r.id', 's.ticker', 'r.signal_date', 'r.score', 'o.status', 'o.result'])->map(fn ($row) => [...(array) $row, 'result' => $row->result ? json_decode($row->result, true) : null]);
        $backtest = DB::table('recommendation_backtests')->where('user_id', $request->user()->id)->where('strategy', $strategy)->orderByDesc('id')->first();

        return Inertia::render('recommendations', [
            'strategy' => $strategy, 'policy' => $policy, 'maxSharePrice' => (string) $maxPrice, 'signals' => $signals, 'history' => $history,
            'performance' => ['published' => $archive->count(), 'completed' => $performance['completed'],
                'winRate' => $performance['win_rate'], 'meanReturn' => $performance['mean_net_return']],
            'backtest' => $backtest ? [...(array) $backtest, 'result' => $backtest->result ? json_decode($backtest->result, true) : null] : null,
            'aiEnabled' => (bool) config('research.openai_key') && (bool) config('research.openai_model'),
            'message' => session('status'),
        ]);
    }

    public function explain(string $recommendation, EligibleSecurities $eligibility, RecommendationExplanation $explanation): RedirectResponse
    {
        $signal = DB::table('stock_recommendations')->where('id', $recommendation)->where('policy', config('research.sharia_policy'))
            ->where('qualifies', true)->where('price', '<', SharePriceLimit::configured())->where('price_date', '>=', now()->subDays(7)->toDateString())->first();
        abort_unless($signal && $eligibility->query()->where('security.id', $signal->security_id)->exists(), 404);
        try {
            $explanation->generate($signal);
            $message = 'AI evidence interpretation is ready.';
        } catch (ConnectionException) {
            $message = 'AI interpretation is temporarily unavailable.';
        } catch (RuntimeException $exception) {
            $message = $exception->getMessage();
        }

        return redirect()->route('recommendations.index', ['strategy' => $signal->strategy])->with('status', $message);
    }

    public function backtest(Request $request): RedirectResponse
    {
        $data = $request->validate(['strategy' => 'required|in:short,long', 'from' => 'required|date_format:Y-m-d|before_or_equal:to',
            'to' => 'required|date_format:Y-m-d|before_or_equal:through', 'through' => 'required|date_format:Y-m-d|before_or_equal:today']);
        if (CarbonImmutable::parse($data['from'])->diffInDays(CarbonImmutable::parse($data['to'])) > 30) {
            throw ValidationException::withMessages(['to' => 'Select up to 31 signal dates per backtest.']);
        }
        $policy = config('research.sharia_policy');
        if (! is_string($policy) || $policy === '') {
            throw ValidationException::withMessages(['strategy' => 'Select a Sharia policy.']);
        }
        $id = DB::table('recommendation_backtests')->insertGetId(['user_id' => $request->user()->id, 'policy' => $policy,
            'strategy' => $data['strategy'], 'from_date' => $data['from'], 'to_date' => $data['to'], 'through_date' => $data['through'],
            'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
        RunRecommendationBacktest::dispatch($id);

        return redirect()->route('recommendations.index', ['strategy' => $data['strategy']])->with('status', 'Historical replay queued. Reload to check the result.');
    }
}
