# Architecture decisions and owner approvals

**P** The architecture and roadmap are approved for the simulation and read-only evaluation slice. **R** Other approvals are outstanding. Approval for a phase is limited to its documented scope. A demo, production deployment, live activation and data purchase each require distinct authorization.

## P | Decision register

| ID | Recommendation | Rationale and trade-off |
|---|---|---|
| D01 | Extend Mizan as a modular Laravel monolith. | Preserve research, login and UI. Maintain strict domain ownership to limit coupling. Split services only after measured need. |
| D02 | Use PostgreSQL transactions and a durable outbox with Redis notifications. | Own financial consistency in one database. Accept asynchronous projections and explicit recovery. Redis locks alone cannot guarantee external execution. |
| D03 | Keep FastAPI for pure analytics. Isolate training from the operational path. | Reuse Python and typed contracts. The remote boundary requires timeouts, authenticated traffic and failure handling. |
| D04 | Run MT5 on a dedicated Windows demo worker behind a broker interface. | Local terminal integration and credential separation justify a second host. Adds Windows session, patching and reconciliation overhead. |
| D05 | Require deterministic risk and transaction compliance before dispatch. | Preserve capital and Sharia requirements even when the AI proposes a trade. Fewer opportunities and explicit abstentions are acceptable. |
| D06 | Use a ledger-based simulator and separate research replay. | Accurate exposure, partial fill and cash accounting require ordered events. Vectorization can support preliminary exploration. |
| D07 | Start with interpretable models and constrained analysis agents. | Favor reproducibility and affordable CPU runs. Add complex modeling only with validated incremental value. |
| D08 | Use a single writer per account, an independent emergency path and human-controlled promotion. | Recovery may pause activity. An uncertain state cannot be resolved through automatic resubmission. |
| D09 | Keep observation, advisory, paper and future live permissions separate. | Deployment must never create a mandate. Enforce independent account identity, credentials, roles and approval for each environment. |

## R | Questions for the product owner

### Phase 0 approval and outstanding broker inputs

1. Approved for Phase 1 simulation and a read-only demo probe. Any demo order requires separate approval.
2. Which broker, jurisdiction and MT5 demo account type should be evaluated? Can the broker document actual US stock ownership, execution terms and permitted automation? Provide product documentation only. Keep credentials on the worker.
3. Should the existing USD 50 exclusive ceiling apply to both the research close and the maximum executable purchase price? Approve initial long-only, cash-funded, regular-session US common shares and an explicit instrument allowlist.
4. Who will review the instrument and account structure for Sharia compliance? Is SPUS acceptable for discovery only, with a separate transaction review before writes?
5. What monthly ceiling covers isolated Linux staging, a Windows worker, data and optional AI? Is an existing dedicated Windows machine available? Approve procurement separately.

### Required before any demo order

6. What starting paper capital, cash buffer, maximum risk per trade, daily and weekly loss, total drawdown, maximum positions, per-stock, correlated-group and portfolio exposure should apply? Specify units and reset periods.
7. What spread, slippage, liquidity, minimum net reward-to-risk, quote age, account age, session, news blackout, position protection and cooldown limits should apply? Choose an approved source for each required input.
8. Who may approve, halt, reconcile and reset the account? Which independent alert channel and broker contact should be used? Should emergency stop cancel pending entries and preserve protective exits as proposed? Define separate authority for liquidation.
9. What recovery time, acceptable loss of records, reconciliation interval, maximum unconfirmed order duration, stop acknowledgement target and audit retention are required?

### Required before later phases

10. Which historical data, benchmark, news and model-training rights are available? What time coverage and sample sizes are acceptable? How should purification, settlement and corporate actions be handled?
11. Approve the first momentum hypothesis, holding period, cost assumptions, evaluation metrics, out-of-sample criteria, calibration tolerances, stress tests and paper duration. What would disqualify a model or strategy?
12. Which AI providers and models may process evidence, with what daily and monthly budgets? What evidence is allowed to leave the service?
13. Is the platform personal only or intended for other users? Which privacy, market-data, legal, compliance and security reviews are necessary before expanded access?
14. If future live capability is considered, who can authorize and revoke a time-limited mandate and independently sign the readiness report? What account, strategy, capital and instrument scope would apply? Reserve this decision for a separate future review.

**P | Sign-off record.** Capture the reviewed revision, approved decision IDs, scope, budget, exceptions, named approver and date. A missing response leaves the affected capability unavailable. Phase 0 approval alone grants no authority to deploy or trade.
