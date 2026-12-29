# Mizan Invest trading expansion | Phase 0 review package

**Status** — Phase 0 approved for simulation and read-only MT5 evaluation. See the [Phase 1 implementation and review](PHASE1.md). Baseline main at 8170de6. Phase 0 was documentation only. Phase 1 is local development with simulated trading only. The existing research MVP remains the approved operating scope.

**Classification** — V verified from repository, P proposed, A assumed, R requires validation. External documentation informs feasibility and cost scenarios. The actual broker, environment, entitlements and operating limits require confirmation.

## Review order

1. [Current architecture and gaps](ARCHITECTURE_ASSESSMENT.md) — implementation inventory, reusable services and priorities.
2. [Product requirements](PRODUCT_REQUIREMENTS.md) — scope, four modes and user workflows.
3. [Target architecture](SYSTEM_ARCHITECTURE.md) — module boundaries, decision pipeline and recovery.
4. [MT5 integration](BROKER_INTEGRATION.md) — Windows worker, broker contract, normalization and uncertain execution.
5. [Risk management](RISK_MANAGEMENT.md) and [security threat model](SECURITY_THREAT_MODEL.md) — admission, stop, authorization and failure handling.
6. [Database design](DATABASE_DESIGN.md) and [API specification](API_SPECIFICATION.md) — proposed durable state and service boundaries.
7. [Backtesting](BACKTESTING.md), [machine learning](MACHINE_LEARNING.md) and [AI agents](AI_AGENT_ARCHITECTURE.md) — strategy validation, model lifecycle and evidence contracts.
8. [Infrastructure and costs](DEPLOYMENT.md) and [testing strategy](TESTING_STRATEGY.md) — hosting options, data rights, monitoring and release gates.
9. [Roadmap and backlog](IMPLEMENTATION_ROADMAP.md) — phases 0–7 with dependencies and acceptance tests.
10. [Decisions and owner questions](DECISIONS.md) — approval record and remaining inputs.

## Specialist handovers

| Responsibility | Phase 0 finding and evidence | Next owner and dependency |
|---|---|---|
| Product and business | V Research-only MVP with owner price preference. P Advisory default, demo first. [Product](PRODUCT_REQUIREMENTS.md) | Owner approves scope, broker and budget. |
| Architecture | V Existing monolith and private analytics. P Add an isolated execution boundary. [Architecture](SYSTEM_ARCHITECTURE.md) | Architect reviews account isolation and events. |
| Broker research | R Windows Python/terminal feasible. Actual cash shares and automation terms unresolved. [MT5](BROKER_INTEGRATION.md) | Broker specialist obtains written terms before a demo probe. |
| Quantitative research | V Independent archived outcomes. P Funded simulation and robustness tests. [Backtesting](BACKTESTING.md) | Quant reviewer confirms point-in-time data and costs. |
| ML engineering | V No model registry. P Calibrated baseline and challenger validation. [ML](MACHINE_LEARNING.md) | ML owner sets sample and holdout requirements. |
| Backend | V Verified research routes and queue jobs. P Separate grants and command identity. [API](API_SPECIFICATION.md) | Backend reviewer confirms idempotency and authorization contract. |
| Frontend | V Reusable Inertia shell and components. P Account-scoped views with visible mode and reconciliation status. [Product](PRODUCT_REQUIREMENTS.md) | UI reviewer checks emergency and approval journeys. |
| Database | V Research evidence and identity tables. P Account ledger and immutable trade events. [Schema](DATABASE_DESIGN.md) | Database reviewer validates isolation and retention. |
| Security and risk | V Email-based operator access and shared environment. P Enforce account roles, independent stop and risk reservations. [Security](SECURITY_THREAT_MODEL.md) | Security and compliance reviewers approve controls before implementation and release. |
| DevOps | V Single Compose stack. A Separate Linux staging and Windows worker. [Infrastructure](DEPLOYMENT.md) | Operations confirms protected topology and budget. |
| QA | V Existing research fixtures. P Contract, fault, security and browser tests. [Testing](TESTING_STRATEGY.md) | QA establishes isolated demo fixtures. |
| Performance | A Low-frequency, single-owner workload. P Measure queue pressure, quote age and stop latency. [Operations](DEPLOYMENT.md) | Operations and owner agree service budgets. |
| Code review | V Current research and planned capabilities differ. P Retain existing APIs, avoid speculative infrastructure, require independent trade review. [Assessment](ARCHITECTURE_ASSESSMENT.md) | Reviewers check each phase against its acceptance evidence. |

## Open dependencies

- Approved for local simulation and read-only MT5 evaluation. Further phases need their own approval.
- R Broker selection, operating jurisdiction, demo account, actual ownership and Sharia transaction evidence.
- R Account risk limits, emergency authority, data rights, service objectives and procurement budget.
- R Historical coverage, model and strategy thresholds, validation period and release authority.

The [local simulation and read-only foundation](PHASE1.md) is ready for review. Broker writes require the additional F07 approval and control evidence. Production deployment and real-money trading remain outside Phase 0.
