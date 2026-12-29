# Product requirements | One Mizan platform

**P | Product goal.** A personal investor can see why an eligible stock was considered, what could invalidate a proposal, what was actually filled, and what risk remains. A day with no admissible trade is a successful outcome. Capital protection, policy adherence and traceability take precedence over frequency.

**A | Initial scope.** One owner, one dedicated demo account, US-listed USD common shares, long-only, cash-funded, regular sessions, EOD discovery. Preserve the exclusive USD 50 entry cap and selected Sharia research policy. **R** Confirm the account, jurisdiction, permitted instruments, data rights and transaction review before any broker write. A broader instrument universe and SaaS distribution require separate policy and licensing decisions.

## P | Modes and authority

| Mode | Allowed behavior | Required control |
|---|---|---|
| Advisory, default | Analyze, rank, explain or abstain. | No execution grant. Existing research retains its own rules. |
| Semi-autonomous | Propose a bounded order. Require explicit approval of the exact terms per action. | Fresh MFA, one-use authorization, short expiry, revalidation at dispatch. Demo first. |
| Paper | Simulated ledger or isolated broker demo. | Distinct account type, credentials, data provenance and labels. Same risk gate as execution. |
| Fully autonomous | Future bounded execution within a signed strategy and instrument mandate. | Disabled by default. Separate activation, expiry, supervision, independent stop and human renewal. No automatic promotion or activation by model, deployment or restart. |

A mode change cannot transfer pending proposals between accounts. Simulation and demo are separate environments. Explicit approval for Phase 1 would authorize design implementation and approved demo tests only. Any real-money activation is a separate decision outside this brief.

## P | User journeys and pages

Use the existing authenticated Inertia layout, mobile navigation, accessible tables, forms and dialogs. Persistent account, environment, mode, last-sync time and stop state appear on trading pages. Display stale data with its timestamp and unavailable metrics as unknown. Never show a missing balance as zero.

| Surface | User outcome | Acceptance |
|---|---|---|
| Mizan Invest | Review statements, fair values, risk, recommendations and shortlist. | Existing routes, evidence gates and price preference remain operational. |
| Trading Overview | Check engine status, equity, balance, daily realized and unrealized P&L, exposure, positions and pending orders. | Totals reconcile to the identified account snapshot. Unresolved differences are visible. |
| Broker Management | Select a verified account and inspect connection, sync, environment and approved instruments. | Only masked identity and credential health appear. Credential enrollment occurs on the worker. |
| Risk Management | Inspect remaining budgets, exposure, drawdown, losses, restrictions and alerts. Stop entries immediately. | Stop status distinguishes requested, acknowledged and reconciled. Show residual exposure and unconfirmed orders. |
| Strategy Management | Compare approved parameters, supported regimes, validation evidence and results by version. | Changes create a new version and invalidate stale approvals. |
| AI Intelligence | Inspect market regime, agent status, evidence, uncertainty, candidate and rejection details. | Distinguish calibrated probability, evidence completeness and research score. Show NO_TRADE reasons. |
| Mizan Portfolio | Inspect cash, settlement, holdings, allocation, realized and unrealized P&L, costs and performance. | Broker facts and calculated marks have source timestamps. Transfers remain separate from returns. |
| Mizan Lab | Compare historical, synthetic and demo experiments, models and paper results. | Show dataset, costs, sample coverage, benchmark and validation status. Unsupported history yields an explicit insufficiency result. |
| Trade Journal | Trace proposal, policy, risk, approval, broker response, fills, protective actions and exit. | Reconstruct a decision and net outcome with immutable IDs, including rejected and uncertain attempts. |

## P | Success and non-goals

Measure authorization bypasses, duplicate economic orders, unreconciled differences, stale-data violations, time to stop acknowledgement, evidence coverage, net results after costs and drawdown. Require zero unauthorized executions, zero duplicate dispatches across tested retries and a complete decision trail. Agree operational latency and loss budgets before testing. A high win rate alone cannot qualify a strategy.

Exclude leverage, derivatives, short selling, averaging down, unbounded grids, martingale, automatic risk increases after losses and AI-controlled changes to production code or limits. No promise of profitability. The [roadmap](IMPLEMENTATION_ROADMAP.md) defines independent release gates.
