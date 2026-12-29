# Implementation roadmap | Approval required

**P** Each phase delivers a separately testable capability. Exit requires evidence and explicit sign-off. A later phase cannot bypass an earlier control. The [owner decisions](DECISIONS.md) determine scope, budget and authority. The [testing strategy](TESTING_STRATEGY.md) defines required fault cases.

**A** Effort is indicative engineering time for a small team with suitable data and demo access. It excludes provider procurement, external reviews, waiting for market sessions and paper observation. Refine estimates after a read-only broker probe. No dates or production commitments are implied.

## P | Phase acceptance criteria

| Phase | Deliverable and dependencies | Exit evidence | A effort |
|---|---|---|---|
| 0. Discovery | Inventory, architecture, data rights assessment, MT5 feasibility, risk and security review, costs, backlog and decisions. | Owner reviews and approves architecture and roadmap. Record restrictions, open dependencies and permitted next work. No feature code. | Current review |
| 1. Trading foundation | Account roles, broker interface, simulator, isolated Windows demo adapter, quotes, account sync, policy gate, order state, journal, reconciliation and stop. Requires demo authority and reviewed risk profile. | Read-only identity and instrument evidence verified. Contract tests cover all operations. Duplicate, race, partial, disconnect, restart and stop tests pass. Every demo action reconciles or freezes with visible exception. Zero live submissions. | 4–7 weeks |
| 2. Strategies and backtesting | Versioned EOD long-only pilot, time-aware ledger simulator, market costs and Lab experiment reports. Requires historical rights and validated risk parity. | Reproduce golden balances and all metrics. Run leakage, regime, walk-forward, out-of-sample, Monte Carlo and parameter sensitivity checks on supported data. Missing history produces insufficiency. No strategy eligible for promotion without measurable approved OOS results. | 4–6 weeks |
| 3. Machine learning | Versioned feature/label pipeline, baselines, evaluation, calibration and artifact registry. Requires sufficient matured observations. | Reproduce frozen data splits and artifacts. Compare baseline and challenger on untouched holdout, calibration and net results under stress. Log cohort coverage and drift. Reject candidates below approved thresholds. | 3–5 weeks |
| 4. Multi-agent intelligence | Typed specialists, orchestration, market regime, strategy selection, evidence-backed proposals and AI dashboard. Requires licensed inputs and approved strategies. | Every decision traces to inputs and versions. Invalid data, conflicting mandatory findings, injection, model failure or exhausted budgets trigger abstention. No agent possesses execution authority. | 3–5 weeks |
| 5. Continuous paper | Scheduled simulator and demo monitoring, portfolio and trade journal, reconciliation alerts and failure drills. Requires approved strategy and environment. | Complete the owner-approved observation period and minimum sample. Reconcile cash, costs, positions and every deal. Demonstrate emergency recovery and approved drawdown, slippage, latency and coverage criteria. Record failures and unresolved issues. | 3–5 weeks plus observation |
| 6. Controlled autonomy | Build explicit activation and scoped, expiring mandates. Rehearse semi-autonomous and fully autonomous workflows in demo. Requires legal, broker, Sharia, security, risk and operational approvals. | Verify live capability defaults off across deploy, restart, rollback and training. Reject unauthorized actions and expired mandates. Demonstrate independent stop and recovery. Produce readiness dossier. Any production activation requires a new explicit decision. | 3–5 weeks |
| 7. Continuous improvement | Champion/challenger, drift monitoring, controlled retraining and rollback. Extend adapters only as separately approved projects. | Reproduce comparison, approve or reject challenger, trace promotion and rehearse rollback. New broker passes the full contract, risk and ownership review. | 2–4 weeks then ongoing |

## P | Prioritized development backlog

P0 protects the execution boundary. P1 delivers measurable capability after prerequisites. P2 work is contingent on evidence. IDs show dependencies and review ownership. These are proposed tickets.

| ID | Priority | Owner and deliverable | Dependency and definition of done |
|---|---|---|---|
| F01 | P0 | Product and compliance — select broker, jurisdiction, account and transaction evidence. | Phase 0 approval. Signed demo scope, terms and instrument eligibility checklist. |
| F02 | P0 | Security and DevOps — isolated staging, role matrix, credential custody, incident channel. | F01. Confirm no funded credentials, denied cross-account access, deployment and restore proof. |
| F03 | P0 | Backend and database — versioned account, policy, audit and event contracts. | F02. Additive schema, scoped keys and repeatable migration on disposable PostgreSQL. |
| F04 | P0 | Broker and QA — typed contract, simulated adapter, read-only MT5 probe. | F02–03. Verify demo account and symbol units, quotes, rules, positions and history. |
| F05 | P0 | Risk and quant — deterministic limits, capital ledger, reservations and compliance. | F03–04 plus approved policy. Boundary fixtures and concurrent exposure invariants pass. |
| F06 | P0 | Backend and security — stop epoch, approval digest, lease expiry, outbox, local journal and recovery. | F05. Crash, replay and independent stop exercises pass on the simulator. |
| F07 | P0 | Broker and QA — demo-only submit, amend, cancel, close, partial fill and reconciliation. | F04–06 plus explicit demo write permission. No duplicate dispatch and no unaccounted fills. |
| F08 | P1 | Frontend and operations — account overview, risk controls, broker management, portfolio and journal. | F03–07. Verified owner workflow and restricted read/write actions with visible environment. |
| S01 | P0 | Data and quant — licensed historical manifests, calendar, membership and action revisions. | F01. Demonstrate cutoff integrity and coverage gaps. |
| S02 | P1 | Quant and backend — strategy registry, cost-aware historical ledger and Lab. | F05, S01. Golden trades and portfolio metrics reconcile. |
| S03 | P1 | QA and quant — walk-forward, robust stress, benchmark, regime and sensitivity reports. | S02. Reproducible signed validation report and explicit disposition. |
| M01 | P1 | ML and data — versioned features, labels, splits, baseline and calibrated challengers. | S03. Leakage controls, held-out metrics and artifact verification. |
| A01 | P1 | AI and frontend — evidence readers, regime, orchestrator, structured proposals and intelligence view. | S03, M01, licensed sources. Conflicts, abstentions, budget and injection tests pass. |
| P01 | P0 | Operations and QA — sustained paper run, alerts, stop drill and independent review. | F08, A01. Signed paper report against agreed criteria. |
| C01 | P0 | Product, risk and security — mandate, activation, revocation and rollback rehearsal. | P01. Demo-only acceptance and production readiness decision record. |
| L01 | P1 | ML and operations — drift, controlled retraining and model rollback. | M01, P01. Traceable challenger disposition and rollback drill. |
| L02 | P2 | Architecture — evaluate additional brokers, assets or complex models. | Separate scope approval and measured evidence of benefit. |

## P | Delivery sequence

For every phase use business analysis → architecture → quantitative research → pre-implementation risk and security review → implementation → independent security and risk review → automated testing → performance review → code review → documented handover. Each owner supplies scope, changed contracts, evidence, tests, known limitations, operational impact and unresolved risks. A release requires a named approver and rollback path. Where specialist reviewers are unavailable, execute their reviews sequentially. Independent approval is required before any production decision.
