# Deterministic risk policy | Proposed (P)

**V.** Research v1 screens volatility, drawdown, liquidity, score and margin of safety. Its illustrative allocation is the smaller of 5% and 1% divided by stop distance. Those parameters do not authorize capital or define an account mandate. [Existing methodology](../15-recommendation-engine.md)

**R.** Values below are policy fields requiring approval. No default live risk budget exists. Missing mandatory values deny entry. Record units, effective dates, time zone, policy version, approver, evidence and expiry. Apply the strictest applicable account, strategy and instrument limit. A proposal cannot relax its own constraints.

## P | Pre-trade checks

| Check | Required inputs and decision |
|---|---|
| Identity and mode | Match workspace, account, environment, permitted strategy version, instrument allowlist, action, approval and valid mandate. Reject any mismatch or expired authorization. |
| Data and service health | Require synchronized clocks, fresh market and account snapshots, terminal heartbeat, current rules, complete positions, verified order states and healthy dependencies. Freeze new risk on uncertainty. |
| Transaction compliance | Require a current stock screen and independently approved evidence for actual ownership, permitted activity and ratios, custody, settlement, fees, financing, swaps and transaction structure. Unknown status, CFD, margin, lending exposure, leverage or short sale blocks entry. |
| Price and market | Require USD and a raw research close below USD 50. Recheck executable ask and the maximum permitted fill price strictly below the ceiling. Enforce approved session, holidays, early closures, halt and scheduled-news restrictions. Missing required event coverage blocks the strategy. |
| Liquidity and costs | Validate minimum turnover and executable size. Spread in basis points equals 10,000 × (ask − bid) / midpoint. Use approved slippage, gap and cost allowances. Reject missing inputs, stale or crossed quotes and excessive spread or costs. |
| Capital | Use settled cash net of reserved commitments, fees and required buffer. Include open positions, pending orders, unknown attempts and partial fills without double counting. Prohibit borrowed funds. Gross exposure cannot exceed the approved cash limit. |
| Loss limits | Measure equity including open P&L and costs against cash-flow-adjusted daily and weekly starting equity. Drawdown uses the adjusted equity high-water mark. Define reset calendars and treatment of external deposits before enabling. A breached loss or drawdown limit latches a halt. |
| Concentration | Check maximum open positions, per-instrument, aggregate and correlated exposure including reservations. Group by approved sector and correlation methodology, window and sample size. Missing classification or insufficient observations require an approved conservative grouping or rejection. |
| Strategy | Require an approved holding horizon, minimum net reward-to-risk, valid stop and target, cooldown after the configured consecutive loss count and a bounded order life. Reject martingale, uncontrolled averaging down, unbounded grid, shorting and escalation after loss. |
| Broker | Require verified instrument units, supported order and fill types, valid tick and size increments, stop placement capability and positive preflight. Reject a broker that cannot enforce the required protections. |

## P | Position sizing and concurrent exposure

Use decimal money and normalized shares. Define worst admissible entry as the approved limit including entry tolerance. For a long trade, unit risk is entry minus protective stop plus adverse exit allowance and round-trip unit costs. Net reward is target minus entry less costs and adverse allowance. Require positive risk and reward and the approved minimum ratio. Include fixed fees in the full-order calculation. A price gap may exceed modeled loss.

Available risk is the minimum of the per-trade allowance and remaining daily, weekly, drawdown and portfolio risk budgets after commitments. Derive the quantity ceiling from risk, settled cash, remaining instrument, correlated and total exposure, and available liquidity. Round down to the broker step. Recalculate total costs, stop distance, minimum quantity, exposure and risk after all rounding. Reject if any bound fails. A loss never increases permitted size.

Under a PostgreSQL account lock, confirm the risk snapshot version and control epoch, account for existing reservations, and commit the new reservation, decision, intent and outbox together. The execution worker independently rechecks the permit and latest broker facts. An unknown order retains its reservation. Partial fills convert reserved exposure to actual exposure. Release only after definitive reconciliation. Realized and unrealized results are separate from hypothetical maximum loss.

## P | Emergency control and exit behavior

1. An authorized owner or independent operator latches a per-account halt. Increment the control epoch and invalidate unused entry permits. The worker has a local stop and blocks entry when its control lease expires. Neither depends on inference or the ordinary job queue.
2. Cancel confirmed pending entries where permitted. Preserve protective exits. A request racing a dispatch may already have reached the broker. Show pending acknowledgement, uncertain orders and actual remaining exposure. Escalate to the broker's verified manual channel if disconnected.
3. For open positions, validate protection against filled quantity. A missing stop, policy revocation, drawdown breach or unknown fill triggers immediate review and the approved risk-reducing response. Only reduce verified owned quantities. A stop request does not imply liquidation.
4. Reset requires fresh MFA, independent reconciliation, root-cause record, explicit release and a new epoch. Restart, configuration change or improved market conditions cannot clear the latch. Automatic liquidation requires its own reviewed policy and authority.

**R | Sign-off.** The owner must set loss, position, sizing, correlation, session, event, latency and emergency parameters. A qualified reviewer must confirm the trading structure. See [approval questions](DECISIONS.md) and [fault tests](TESTING_STRATEGY.md).
