# Target architecture | Proposed (P)

Keep Laravel as the owner of application state and trading permissions. Add bounded modules inside the existing project. Use the private Python service for pure computations and a separate Windows process for the terminal boundary. The deployment unit for an adapter can change without introducing another public product.

```mermaid
flowchart LR
    UI[Inertia portal] --> App[Laravel application]
    Feeds[SEC Tiingo SPUS and licensed feeds] --> Invest[Invest evidence]
    App --> Invest
    Invest --> AI[AI and strategy evaluation]
    AI --> Py[Private Python analytics]
    AI --> Proposal[Versioned proposal]
    Proposal --> Gate[Compliance and deterministic risk]
    App --> Gate
    Gate --> DB[(PostgreSQL journal and outbox)]
    DB --> Q[Redis notifications]
    Q --> Exec[Execution coordinator]
    Exec --> Sim[Paper simulator]
    Win[Windows demo worker] -->|Outbound mutual TLS| Exec
    Win <-->|Local IPC| MT[MT5 demo terminal]
    Sim --> Reconcile[Reconciliation]
    Exec --> Reconcile
    Reconcile --> DB
    DB --> Portfolio[Portfolio and trade journal]
    DB --> Lab[Lab and offline validation]
    Stop[Independent emergency control] --> Gate
    Stop --> Win
```

## P | Module ownership and technology choices

| Module | Owns | Boundary and trade-off |
|---|---|---|
| Invest | Instrument identity, dated market inputs, financials, eligibility and valuation. | Retain research tables and APIs. Export immutable evidence references. |
| Trader | Strategies, proposals, approvals, mode, order state and broker adapters. | Sole writer of execution intents. No terminal libraries in the Linux image. |
| Risk | Policy versions, authorization checks, reservations, emergency latch and exposure. | One authoritative deterministic decision in Laravel using decimal arithmetic. Python may calculate features, but cannot approve or submit orders. |
| Portfolio | Cash, positions, settlement, fees, marks and performance projections. | Rebuild from fills and broker facts. Alert on differences before admitting new risk. |
| AI | Evidence extraction, model inference, regime and proposal analysis. | Reuse FastAPI for bounded computations. No access to broker secrets or execution tools. |
| Lab | Historical datasets, simulation, validation, experiments and model artifacts. | Offline resource isolation prevents training from starving operational work. |
| Shared platform | Fortify, workspace authorization, audit, event contracts, monitoring and user interface. | One project and identity system. Explicit module permissions prevent research roles from gaining trading rights. |

PostgreSQL is authoritative for financial state, approvals, order identity and recovery. Redis remains useful for queue wakeups, caches and transient locks. Notifications may be lost or repeated. A durable outbox and consumer receipts allow replay without a separate message broker. Use Docker for repeatable Linux services. Avoid adding Kafka, Kubernetes or a vector database until a measured workload requires them. Details in [decisions](DECISIONS.md).

## P | Controlled pipeline

1. Collect and timestamp source observations. Verify identity, rights, clock, session, price integrity, freshness and completeness. Quarantine bad revisions.
2. Determine regime, select eligible opportunities and resolve the approved strategy. Freeze an evidence manifest at the decision cutoff.
3. Run required analyses and optional models under the [agent contract](AI_AGENT_ARCHITECTURE.md). Record conflicting findings, failures and abstentions.
4. Construct a versioned proposal. Validate strategy parameters, instrument and transaction compliance, capital risk and broker constraints. Show rejected checks with measured values.
5. Resolve mode and approval. Under an account transaction lock, recheck current evidence and latch, reserve worst-case risk, persist intent and outbox atomically. Commit before remote calls.
6. Acquire an expiring execution permit. The worker verifies account, policy, quote, permission and stop epoch again. A changed term invalidates the grant. Record a durable pre-send attempt before invoking the adapter.
7. Interpret acknowledgements as provisional. Deduplicate fills, apply ledger postings, reconcile positions and pending orders, preserve protective exits, monitor stops and time exits. Keep uncertain orders reserved until resolved.
8. Store realized and unrealized results with costs. Compare predictions to matured outcomes. Feed immutable observations into Lab. Promotion requires human approval and independent validation.

## P | Event delivery and recovery

Version each event with event ID, account or workspace scope, aggregate ID and sequence, event time, observation time, correlation and causation IDs, schema version and payload digest. An example sequence starts with QuoteAccepted → ProposalRecorded → RiskReserved → IntentAuthorized → DispatchRecorded → BrokerObserved → FillBooked → PositionReconciled → OutcomeFinalized. Rejections, expiry and stop requests are first-class events.

Use a transactionally persisted outbox, idempotent consumers and ordered account updates. A duplicate delivery must return the recorded decision. A missing sequence pauses the affected projection until replay. A remote timeout can leave execution uncertain even when local state is consistent. Reconcile before further dispatch. Broker calls never hold a database transaction open.

**R | Capacity.** Measure quote age, approval-to-dispatch latency, queue delay, account reconciliation time, memory and disk under a full research import. Admission must stop if the approved operational thresholds are exceeded. Separate the bridge and critical workers from research before testing writes. See [deployment](DEPLOYMENT.md).
