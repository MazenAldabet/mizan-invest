# Verification and release gates | Proposed (P)

**V** The project has Laravel feature tests, Python calculation fixtures, frontend build and type checks. Existing [recommendation tests](../../tests/Feature/MarketData/RecommendationEngineTest.php) use controlled HTTP responses. [CI](../../.github/workflows/tests.yml) has no broker or portfolio test environment. Historical test counts in project docs are prior reports.

**P** Future test environments use deterministic clocks, synthetic labeled fixtures, isolated databases, fake transports and a dedicated MT5 demo with verified identity. No automated suite may use a funded account. Block real endpoints in CI. A Windows demo suite runs only on an approved isolated runner with a separate demo identity. Never put secrets in fixtures, logs or screenshots.

## P | Test matrix

| Layer | Cases | Required evidence |
|---|---|---|
| Unit and property | Decimal risk, fees, exposure, drawdown, settlement, stop/target, sessions, cooldown and sizing. Test below, at and above each boundary including USD 50 and minimum lot. | Risk cannot increase under tighter limits. Missing inputs reject. No rounding up or negative free cash. |
| Broker contract | Connect, read, normalize, validate, place, modify, cancel, close, list and reconcile. Test account switches, invalid symbols, permission mismatch, unsupported filling and trade retcodes. | Same typed behavior for simulator and demo. No write to unverified identity. |
| PostgreSQL and Redis integration | Concurrent proposals, duplicate queue delivery, repeated HTTP requests, lost locks, outbox crash, stale worker, duplicate deals and late fills. | One economic intent per authorization, balanced ledger, exact reservations and no duplicate booking. |
| Recovery | Disconnect before send, after send before acknowledgement, partial fill, cancel/fill race, rejection, history gap, manual trade and restart with open positions. | Unknown state freezes risk. Reconciliation preserves protection and resolves or explicitly escalates differences. |
| Emergency | Stop while queued, leased, dispatching or offline. Destroy AI availability and suspend ordinary queue. Attempt reset after reboot. | Latch remains set. New permits are denied. Residual positions and in-flight actions are visible. No unauthorized liquidation. |
| Data and safety | Stale price, crossed spread, insufficient depth, halt, early close, missing news restrictions, volatility spike, expired Sharia evidence, unsupported ownership and inconsistent equity. | Fail closed with evidence and reason code. No override by confidence or user interface. |
| API and security | Tenant escape, forged identity, mutated terms, replayed nonce, expired signature, wrong epoch, stolen session, unauthorized mode change and direct live attempt. | Denied at server and worker. Redaction, audit and alert verified. No broker request on denied paths. |
| AI and ML | Invalid JSON, unknown evidence, conflicting agents, injection, timeout, refusal, model failure, budget exhaustion, bad signatures, feature leakage, drift and calibration shift. | Required failure abstains. Optional failure is visible. No agent can submit an order, grant permission or alter limits. |
| Strategy and simulation | Hand-calculated cash and P&L, fees, split, dividend, missing delisting data, gaps, intrabar ambiguity, delays, rejected/partial executions and correlated positions. | Golden ledger and metrics reconcile. Future observations cannot change earlier decisions. No unsupported results. |
| UI and end-to-end | Owner logs in, selects demo, reviews evidence, approves exact terms, sees fill and journal, stops, reconciles and resets. Repeat with denied user, mobile layout and accessible keyboard controls. | Mode and account remain visible, stale data is labeled, rejection reasons are actionable, old research routes pass regression. |
| Load and recovery | Run full research import, quote ingestion, approvals, reconciliation and Lab workload together. Saturate queues, disk and provider budgets. Restore backup and replay events. | Meet approved latency, memory and recovery budgets. Stop remains independently available. No duplicate dispatch after recovery. |

## P | Release evidence

Run the existing tests and add static analysis, dependency and image scanning, secrets checks, PostgreSQL 18 and Redis integration, authenticated FastAPI contract tests and browser workflows. Validate adapter contracts with fault injection before a demo session. Keep real-money integrations absent from test credentials and network routes.

Before release, record code, dataset, policy, model and image versions, sanitized traces, test coverage, benchmark results, open risks, rollback proof and independent reviewers. Repeat the threat and risk reviews after material changes. A failed P0 control, missing evidence, stale model or unresolved discrepancy blocks promotion. Suspend entries and preserve reconciliation and emergency functions during rollback.

**R** Agree maximum quote age, dispatch latency, stop response time, recovery objective, workload, model criteria and paper sample size before their respective tests. No performance results are inferred from fixture correctness.
