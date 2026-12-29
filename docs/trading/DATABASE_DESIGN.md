# Database design | Additive proposal (P)

**V** Existing [migrations](../../database/migrations/) implement users, passkeys, sessions, workspaces and memberships, market identities and revisions, methodology and assessments, candidate snapshots, provider budgets, financial facts, valuations, research signals, outcomes, explanations and backtests. The [logical plan](../05-database.md) includes future portfolio concepts. Current recommendations are shared research artifacts. No account ledger exists.

**P** Reuse security, issuer, filing, price, valuation and signal references. Add immutable references to exact observed versions. Do not reinterpret a research signal as an order. Use PostgreSQL for authoritative state. Account-scoped foreign keys must include workspace and account identity to prevent accidental cross-account joins. Use UUIDs for distributed identities and existing integer IDs for research references. Store UTC timestamps, exchange session date and source time separately. Use exact numeric values with documented currency, unit and rounding. Keep queryable keys and constraints relational. Use schema-versioned JSON only for supplemental evidence.

```mermaid
erDiagram
    WORKSPACE ||--o{ BROKER_ACCOUNT : owns
    BROKER_ACCOUNT ||--o{ INSTRUMENT_MAPPING : permits
    BROKER_ACCOUNT ||--o{ PROPOSAL : evaluates
    PROPOSAL ||--o{ RISK_DECISION : receives
    PROPOSAL ||--o{ APPROVAL : authorizes
    PROPOSAL ||--o| ORDER_INTENT : generates
    ORDER_INTENT ||--o{ ORDER_EVENT : records
    ORDER_INTENT ||--o{ FILL : settles
    FILL ||--o{ LEDGER_POSTING : books
    BROKER_ACCOUNT ||--o{ POSITION_SNAPSHOT : reconciles
    BROKER_ACCOUNT ||--o{ CONTROL_EVENT : restricts
```

## P | Proposed records and constraints

| Phase | Records | Identity, evidence and invariants |
|---|---|---|
| 1 | broker_accounts, account_roles, worker_bindings, account_snapshots | Workspace, broker, server, account fingerprint, currency, immutable environment, permissions, masked label, worker public identity, health and observed account version. Unique server/account/environment. Secret handle only. |
| 1 | instrument_mappings, quote_observations, session_events, eligibility_events | Security reference, exchange, symbol, units, contract metadata, source/revision, validity range, bid/ask, liquidity, halt, source and receipt times. Preserve later identity matches as additional records. |
| 1 | trading_profiles, policy_versions, control_events, mandates | Immutable risk and transaction policy, scope, approval references, status, effective interval, mode and monotonic control epoch. One current authority per account. Stop has precedence. |
| 1 | proposals, proposal_evidence, risk_decisions, approvals, risk_reservations | Evidence manifest, price range, quantity, protections, policy and strategy references, expiry and digest. Bind actor, fresh authentication and nonce to exact terms. Unique consumed grant. Positive amounts, explicit units and reservation state. |
| 1 | order_intents, dispatch_attempts, order_events, fills | Unique account plus idempotency key, one economic intent per approved proposal, unique account plus broker deal ID, distinct broker order/position identifiers, request hash, local send state, timestamps, retcodes and reconciliation references. |
| 1 | ledger_transactions, ledger_postings, position_lots, position_snapshots, reconciliation_runs, discrepancies | Balanced postings per currency, source fill or cash event, settlement, fees, lot basis, external cash flows, broker vs calculated state and unresolved differences. Never overwrite an original fill. |
| 1 | audit_events, outbox_events, consumer_receipts | Account sequence, actor, payload digest, causation, correlation and external checkpoint reference. Unique consumer/event pair. Recovery cursor and retention policy. |
| 2 | strategy_versions, dataset_manifests, experiment_runs, simulated_orders, simulated_fills, equity_marks, metrics | Versioned rules, calendar, evidence hashes, costs, seed, folds, benchmark, replay log and coverage. Run-scoped ledger separate from broker records. |
| 3–4 | feature_versions, label_versions, model_versions, predictions, validation_reports, agent_runs, agent_outputs, usage_records | Immutable dataset and artifact hashes, lineage, model and prompt IDs, inference time, evidence, calibrated outcomes, cost, errors and abstentions. |
| 5–7 | paper_sessions, promotion_reviews, active_releases, drift_events, rollback_events | Account and environment scope, evidence, independent reviewers, validity intervals, champion and challenger identifiers. Atomic pointer changes and append-only history. |

## P | Consistency and recovery

Order transitions use a locked account row, state version, validated transition and immutable event. Insert risk decision, reservation, approval consumption, intent and outbox in the same transaction. Unique indexes prevent reuse even when Redis loses state. Keep the worker pre-send log independently durable. A recovery scan checks unacknowledged dispatches against broker observations before enabling entries. Rebuild read projections from committed events. No external I/O inside account transactions.

Index account/time, security/source/time, pending reconciliation and outbox readiness. Enforce order quantities and positive sizes at the database boundary. Check balanced postings at commit. Preserve raw broker evidence under restricted access. Use separate roles for migration, operational writes, projection reads and audit export. No cascading trade deletion when a user or workspace is removed. Retain pseudonymous actor references according to an approved schedule.

**R** Review data retention, legal hold, privacy, symbol identity and data rights before migration design. Validate composite isolation, rollback compatibility, concurrent reservations and restore on disposable PostgreSQL 18. Stage additive migrations before enabling new writes. No destructive conversion or historic backfill with invented timestamps.
