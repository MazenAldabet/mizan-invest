<?php

namespace App\Http\Controllers;

use App\Domain\Trading\PaperDesk;
use App\Domain\Trading\PaperUniverse;
use App\Domain\Trading\SimulatedBroker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use stdClass;

class PaperTradingController extends Controller
{
    public function index(Request $request, PaperUniverse $universe): Response
    {
        $workspace = $this->workspace($request);
        $account = DB::transaction(function () use ($workspace): ?array {
            $account = DB::table('paper_accounts')->where('workspace_id', $workspace->id)
                ->where('owner_id', $workspace->owner_user_id)->lockForUpdate()->first();
            if (! $account) {
                return null;
            }
            $policy = json_decode($account->policy, true, 512, JSON_THROW_ON_ERROR);
            $orders = DB::table('paper_orders as o')->join('securities as s', 's.id', '=', 'o.security_id')
                ->where('o.paper_account_id', $account->id)->orderByDesc('o.id')
                ->get(['o.id', 'o.security_id', 's.ticker', 'o.status', 'o.quantity', 'o.filled', 'o.remaining',
                    'o.limit_cents as limit', 'o.stop_cents as stop', 'o.target_cents as target', 'o.mark', 'o.observed_at', 'o.closing', 'o.realized', 'o.cost']);
            $reserved = $exposure = $realized = $unrealized = 0;
            foreach ($orders as $order) {
                $pending = $order->remaining * $order->limit;
                $reserved += $pending + $order->remaining * SimulatedBroker::fee($order->limit, $policy['fee_bps']);
                $exposure += $order->mark * $order->filled;
                $order->unrealized = $order->mark * $order->filled - $order->cost;
                if (! $order->filled) {
                    $order->mark = null;
                }
                $realized += $order->realized;
                $unrealized += $order->unrealized;
            }
            $journal = DB::table('paper_events as e')->leftJoin('paper_orders as o', 'o.id', '=', 'e.paper_order_id')
                ->leftJoin('securities as s', 's.id', '=', 'o.security_id')->where('e.paper_account_id', $account->id)
                ->orderByDesc('e.id')->limit(100)->get(['e.id', 'e.action', 'e.reason', 'e.created_at', 'e.cash_delta', 'e.evidence', 's.ticker'])
                ->map(function ($event) {
                    $evidence = json_decode($event->evidence, true, 512, JSON_THROW_ON_ERROR);
                    unset($event->evidence);
                    $event->fill = $evidence['fill'] ?? null;
                    $event->trigger = $evidence['exit_trigger'] ?? null;
                    $event->equity = $evidence['equity'];
                    $event->halt_reason = $evidence['halt_reason'] ?? null;

                    return $event;
                });

            return [
                'id' => $account->id, 'halted' => (bool) $account->halted, 'epoch' => $account->epoch,
                'cash' => $account->cash, 'equity' => $account->equity, 'drawdown' => $account->peak - $account->equity,
                'policy' => $policy, 'orders' => $orders->whereIn('status', ['open', 'partial', 'pending'])->values(), 'journal' => $journal,
                'reserved' => $reserved, 'exposure' => $exposure, 'realized' => $realized, 'unrealized' => $unrealized,
            ];
        });

        return Inertia::render('trading', [
            'account' => $account,
            'candidates' => $account && ! $account['halted'] ? $universe->candidates()->orderBy('security.ticker')->get()
                ->map(fn ($row) => ['id' => $row->id, 'ticker' => $row->ticker, 'close' => (string) $row->close, 'date' => $row->date]) : [],
            'message' => session('status'),
        ]);
    }

    public function open(Request $request, PaperDesk $desk): RedirectResponse
    {
        $workspace = $this->workspace($request);
        $money = 'required|integer|min:1|max:1000000000';
        $policy = $request->validate([
            'capital' => $money, 'buffer' => 'required|integer|min:0|lt:capital',
            'max_trade_loss' => $money.'|lte:max_daily_loss', 'max_daily_loss' => $money.'|lte:max_weekly_loss',
            'max_weekly_loss' => $money.'|lte:max_drawdown', 'max_drawdown' => $money.'|lte:capital',
            'max_positions' => 'required|integer|between:1,100',
            'max_instrument' => $money.'|lte:max_portfolio', 'max_portfolio' => $money,
            'max_correlated' => $money.'|lte:max_portfolio',
            'min_reward_bps' => 'required|integer|between:1,100000',
            'max_spread_bps' => 'required|integer|between:1,10000',
            'slippage_bps' => 'required|integer|between:0,9999', 'fee_bps' => 'required|integer|between:0,9999',
            'min_liquidity' => 'required|integer|between:1,100000000',
            'quote_ttl_seconds' => 'required|integer|between:1,300',
            'max_losses' => 'required|integer|between:1,100', 'cooldown_minutes' => 'required|integer|between:0,10080',
        ]);
        if ($policy['max_portfolio'] > $policy['capital'] - $policy['buffer']) {
            throw ValidationException::withMessages(['max_portfolio' => 'Leave enough capital for the cash buffer.']);
        }
        if (! config('research.sharia_policy')) {
            throw ValidationException::withMessages(['capital' => 'Set a Sharia screening policy before opening a paper account.']);
        }
        $desk->open($workspace->owner_user_id, $workspace->id, array_map('intval', $policy));

        return to_route('trading.index')->with('status', 'Paper account created.');
    }

    public function action(Request $request, PaperDesk $desk, ?string $order = null, ?string $action = null): RedirectResponse
    {
        $workspace = $this->workspace($request);
        $action ??= $request->routeIs('trading.stop') ? 'stop' : 'buy';
        $accountId = DB::table('paper_accounts')->where('workspace_id', $workspace->id)
            ->where('owner_id', $workspace->owner_user_id)->value('id');
        abort_unless($accountId, 404);
        $rules = ['request_id' => 'required|uuid', 'epoch' => 'required|integer|min:1'];
        if (! in_array($action, ['stop', 'cancel'], true)) {
            $rules += [
                'bid' => 'required|integer|between:1,100000000', 'ask' => 'required|integer|between:1,100000000|gte:bid',
                'liquidity' => 'required|integer|between:1,100000000', 'observed_at' => 'required|date_format:Y-m-d\TH:i:s.v\Z',
                'session_open' => 'required|boolean', 'news_clear' => 'required|boolean',
            ];
        }
        if ($action === 'buy') {
            $rules += [
                'security_id' => 'required|integer|min:1', 'quantity' => 'required|integer|between:1,1000000',
            ];
        }
        if (in_array($action, ['buy', 'amend'], true)) {
            $rules += [
                'limit' => 'required|integer|between:1,4999', 'stop' => 'required|integer|between:1,4999',
                'target' => 'required|integer|between:1,100000000',
            ];
        }
        $input = $request->validate($rules);
        foreach ($input as $key => $value) {
            if (! in_array($key, ['request_id', 'observed_at'], true)) {
                $input[$key] = (int) $value;
            }
        }
        $input['request_id'] = strtolower($input['request_id']);
        $reason = $desk->execute($workspace->owner_user_id, $accountId, $action, $order === null ? null : (int) $order, $input);

        return to_route('trading.index')->with('status', $reason);
    }

    private function workspace(Request $request): stdClass
    {
        $owner = $request->user()->id;
        $workspaces = DB::table('workspaces as w')->join('memberships as m', 'm.workspace_id', '=', 'w.id')
            ->where('w.owner_user_id', $owner)->where('m.user_id', $owner)->where('m.role', 'owner')
            ->get(['w.id', 'w.owner_user_id']);
        abort_unless($workspaces->count() === 1, 403, 'Paper trading requires one owned workspace.');

        return $workspaces->first();
    }
}
