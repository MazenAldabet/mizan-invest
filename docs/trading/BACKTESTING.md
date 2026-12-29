# Strategy and backtesting | Proposed (P)

**V** Mizan currently replays recorded recommendations with independent overlapping outcomes. See [research replay](../15-recommendation-engine.md). A close-based stop exits on the following observed close. There is no shared cash ledger, quote spread or full portfolio history. Preserve that feature and label its results as signal tracking.

## P | First strategy and research design

Start with a long-only EOD momentum strategy derived from recommendation-v1 short-term evidence. The 20-session horizon is an experiment candidate. Freeze the version, supported USD cash shares, daily timeframe, compatible regime, feature requirements, positive momentum/trend conditions, risk-band exclusions, liquidity, expiry and exit rules. Use the current exclusive USD 50 ceiling. A valid recommendation still needs a new execution proposal and risk decision. Keep long-term investing advisory until its separate strategy is validated.

Specify a bounded entry, protective stop, target, time exit and sizing from the approved policy. Confirm eligibility at decision and execution. Evaluate trend following, breakout, mean reversion, moving-average crossover, volatility and multi-timeframe variants only as independent experiments. Register the hypotheses, permitted parameter grid, benchmark, cost model and promotion criteria before inspecting holdout results.

## P | Event-driven simulator

Use a chronological replay with the same risk evaluator and order state machine as demo. A small event-driven implementation permits cash, reservations, partial fills and uncertain execution. VectorBT may accelerate exploratory research after parity checks. Vectorized screening cannot replace the execution ledger.

1. Freeze a dataset manifest with source licenses, coverage, version, security and membership history, publication and receipt times, revisions, exchange calendar, corporate actions and delisting treatment. Use only observations known at each cutoff. Exclude or explicitly report unsupported samples.
2. Advance through sessions, holidays, early closes, halts, event restrictions and settlement. Process market changes, active orders, accounting and new decisions in a documented stable order. A signal cannot fill on an observation used to create it.
3. Reserve cash and risk at approval. Simulate entry at the first eligible executable ask after configured delay. Use the bid for exits. Apply time-in-force, lot increments, available size, participation, fees, slippage, rejection and partial fills. A buy cannot exceed its limit. Cancel expired residual quantity.
4. Model gaps at the next executable price. Protect only filled units. If a bar spans both stop and target without event order, use a declared adverse path or mark the observation ambiguous. Do not infer precise intrabar execution from OHLC. Record spreads through bid/ask and avoid charging the same spread twice.
5. Apply splits to units and protective prices, dividends to cash when due, and documented delisting outcomes. Avoid double-counting adjusted prices. Value holdings at a consistent liquidation-side mark. Report stale marks and incomplete periods rather than silently filling gaps.
6. Reconcile the simulation ledger and retain signals, rejected decisions, execution assumptions, order events, fills, fees, daily equity, cash flows, exposures and benchmark observations. Record the seed and engine version for reproducibility.

## P | Evaluation and reporting

Use chronological walk-forward folds with expanding or rolling training windows, separate calibration, purged overlapping labels, embargo and a final untouched holdout. Keep all securities for a session in the same split. Test each regime and separately stress higher spread, delays, adverse costs, liquidity shortages and gaps. Run seeded block-bootstrap Monte Carlo on time-aligned returns to retain dependence. Report uncertainty and sensitivity across parameter neighborhoods. Avoid selecting a single best run.

Compare against cash and an approved Sharia-compatible total-return benchmark over matched dates, currency and cash-flow treatment. Report portfolio metrics and independent trade statistics separately.

| Output | Definition |
|---|---|
| Net and annualized return | Chain-link cash-flow-adjusted net equity returns. Annualize by actual elapsed time only with approved minimum sample and positive wealth. |
| Drawdown and recovery | Worst peak-to-trough equity loss. Recovery factor is net profit divided by maximum monetary drawdown. Report duration and unrecovered periods. |
| Sharpe and Sortino | Excess return over approved reference divided by standard deviation or downside deviation, using a declared frequency and annualization convention. |
| Profit factor, win rate, expectancy | Gross positive net trade P&L divided by absolute negative net trade P&L. Wins divided by closed trades. Mean closed-trade net P&L. Include zero outcomes. |
| Trade distribution | Closed and open counts, average gain and loss, longest losing streak, partials, rejects, skips and unfilled orders. |
| Costs and exposure | Commissions, spread impact, slippage, turnover, time invested, average and peak gross exposure, concentration and pending risk. |

Undefined denominators and incomplete coverage yield unavailable metrics. Never fabricate results or extrapolate an unsupported interval. **R** Historical point-in-time membership, delistings, quote depth, fees, calendars and benchmark rights remain unverified. If only daily data is available, label bar-based tests exploratory and exclude them from execution promotion. [NYSE hours](https://www.nyse.com/trade/hours-calendars) · [SEC performance claims](https://www.investor.gov/introduction-investing/general-resources/news-alerts/alerts-bulletins/investor-bulletins-47)
