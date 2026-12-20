# 04 — Proposed system architecture

## Architecture decision

Use a modular Laravel monolith for product workflows, identity, persistence, integrations, queues and authorization. A separately deployed private Python compute service performs financial analytics, backtests and later ML. React/TypeScript via Inertia renders authenticated pages using Tailwind CSS and shadcn/ui. This balances initial delivery and independent compute scaling.

| Approach | Benefits | Costs |
|---|---|---|
| Laravel modular monolith + Python compute (recommended) | One product backend, transactional consistency, independent analytics scaling | Versioned cross-language contracts and job monitoring |
| Laravel only | Simple hosting and debugging | Less convenient numerical ecosystem and later ML integration; deviates from required Python stack |
| Distributed microservices for every module | Independent scaling and ownership | More deployments, distributed consistency, security and operational overhead |

## Deployment and ownership

```mermaid
flowchart LR
    U[Browser: React / Inertia] --> W[Laravel web / API]
    W --> P[(PostgreSQL)]
    W --> R[(Redis: cache and queues)]
    S[Laravel scheduler] --> R
    R --> Q[Laravel queue workers]
    Q --> E[SEC and licensed providers]
    Q --> O[(Private object storage)]
    Q --> P
    Q --> A[Private Python analytics service]
    Q --> AI[OpenAI API]
    Q --> N[Email provider]
    A --> O
    A --> Q
    W --> O
```

- Laravel 13 requires PHP 8.3 or later. Proposed PHP 8.5 subject to dependency compatibility, supported Laravel React starter kit, Inertia, TypeScript, Vite, Tailwind and shadcn/ui. [Laravel release notes](https://laravel.com/docs/13.x/releases)
- PostgreSQL 18 (or hosted supported major) is authoritative for normalized facts and user state. Redis is ephemeral queue/cache infrastructure. Durable job metadata and outbox are in PostgreSQL.
- Python 3.13 with FastAPI, Pydantic, NumPy/pandas, scipy, and pytest; use Decimal for monetary calculations where appropriate. Pin versions and numerical policy. Later scikit-learn models remain independent from foundational deterministic functions.
- Docker Compose development services: web, queue, scheduler, python, postgres, redis, object-storage emulator and mail sandbox. Production images immutable, run web, queues and analytics on private managed container networks; managed PostgreSQL/Redis and object storage with retention policies. CI builds and scans images. No public endpoint on Python or Redis.
- Docker secrets/environment injected at deploy. Health checks, graceful shutdown and separate worker pools for ingestion, analytics, AI and notifications.

## Bounded modules

| Module | Responsibility / interface |
|---|---|
| Identity & tenancy | Sessions, verified users, workspace membership, policies, entitlement |
| Data catalog and ingestion | Provider contracts, securities, listings, identifiers, filings, raw payloads, dates and QC |
| Fundamentals | Canonical statement facts, fiscal calendar, metric snapshots |
| Research | Screener, saved filters, issuer research and published scores/valuations |
| Analytics orchestration | Build immutable input manifests, submit analysis, validate outputs, publish results |
| Python analytics | Pure calculation functions for metrics, valuation, score, risk, performance and backtest |
| Compliance | Activity classification review, deterministic Sharia rules and authoritative eligibility gate |
| Intelligence | Licensed news intake, AI evidence packets, validated summaries |
| Portfolio | Transaction ledger, holdings, cash and return snapshots |
| Monitoring | Watchlists, event evaluation, alert deliveries, report generation |
| Platform | Audit, admin data diagnostics, quotas, operational observability |

Laravel module interfaces expose application commands/queries; neither frontend nor OpenAI accesses data stores directly. Python does not implement workspace permissions or mutate canonical business tables.

## Data flow

1. Scheduled Laravel jobs refresh reference data, market bars, corporate actions and filings. Fetches honor quotas, backoff, retries and licensing.
2. Save raw evidence with checksum, source and lineage (where retention is permitted). Normalize idempotently into append-only observations. Validate units, timestamps, duplicates, currency and accounting relationships. Quarantine invalid records.
3. Construct point-in-time input manifests bound to a data vintage and methodology version. Jobs commit request and outbox together; dispatcher enqueues after transaction commit and reconciles pending jobs.
4. Laravel worker sends a schema-versioned request to Python over authenticated private HTTP. Request references an immutable manifest/artifact, with content hash, kind, correlation ID, cutoff and config. Short calculations return a validated result; long runs start a bounded job with polling. Long jobs use persistent attempt manifests and output artifacts, restart safely after interruption. Laravel owns durable run state, retries and publication.
5. Python verifies hash/schema, loads only scoped data, runs the versioned numerical package, writes result and diagnostics with input IDs/hash and code version. Laravel checks result schema, numeric ranges and provenance before atomically publishing. Duplicate results use an idempotency key; same inputs and version must produce same published numbers.
6. Published daily screener snapshots are indexed in PostgreSQL; pointer swaps after QC; cache key includes snapshot ID. Late data triggers affected derived recomputation and retains previous versions. A current, approved Sharia pass is required for eligible membership. Fail, unknown or expired status immediately invalidates the eligible view and relevant cached rows; status changes trigger alerts.
7. User edits valuation assumptions for an eligible security create a private versioned run; APIs enforce eligibility server-side, including direct URLs and saved screens. Existing holdings that lose eligibility remain accessible for accounting and review. UI returns a queued state, polling via authenticated status route; chart/report queries reference immutable run IDs.
8. News processing retrieves permitted excerpts or SEC/issuer evidence. Laravel sends structured evidence to OpenAI (no API keys, arbitrary SQL or order capability exposed), checks citations and output schema, marks low-confidence results, and stores model/prompt versions. Failed or unsupported claims are withheld.

## Internal analysis contract

| Request | Result |
|---|---|
| analysis_run_id, kind, schema_version, input_manifest_uri, SHA-256, cutoff UTC, method_version, parameters | analysis_run_id, input_hash, engine_version, schema_version, metrics/results with unit and status, warnings, provenance IDs, artifact checksum |

Failure taxonomy: invalid or missing input (permanent), license restriction (permanent), provider quota/unavailability (retry), compute timeout (bounded retry), version mismatch (permanent). Job statuses pending/running/succeeded/failed/cancelled; lease expiry permits recovery. Queue visibility timeout exceeds execution timeout; no retry duplicates user transactions.

## Security, privacy and SaaS

Workspace ID derives from authenticated membership, never client trust. Laravel policies on all row access, server-scoped queries, composite workspace foreign keys, tenant-aware cache/exports, optional PostgreSQL row-level security defense in depth. Roles owner/member/viewer, global support access time-limited and audited. Use session cookies with CSRF, password hashing, email verification, login throttling and MFA for admin; signed private artifact URLs with expiry. Restrict Python and ingestion egress and provider URL allowlists. Redact logs and prompt data. Enable secure headers, dependency scanning, secret rotation, encrypted backups, and data deletion/export.

Shared market data is segregated by provider and allowed display scope. Centralized entitlement service covers quotas, features and source licensing. Billing later integrates an event-driven subscription adapter, with verified signed webhooks and idempotency. No broker execution interface.

## Reliability and operations

Track ingestion lag by data source, stale issuer count, QC failures, queues, worker timeouts, API budget, token usage, database latency and email delivery. Correlate by job/trace ID. Use dead-letter/quarantine lists and authorized replay. Nightly backups and point-in-time recovery; test restore and migration rollback/forward compatibility. Tests include Laravel integration and policy tests, Python golden/property tests, JSON contract tests, Playwright workflow smoke, and isolated provider fixtures. Production deploy includes health, migration sequencing, rollback and monitoring.

## Future scaling

Start with one relational database and separate worker pools. Add replicas for research reads and partition price/fact tables as volume warrants, object storage for bulky historical analysis, distributed compute for backtests only when measured. Preserve module boundaries to extract services if economics or load require it.

## Open decisions for owner review

- Choose initial offer (private beta or paid launch) and budget.
- Confirm recommendation for modular monolith and Python service.
- Confirm 500–1,000 issuers evaluated for Sharia eligibility and EOD-only updates.
- Review scoring defaults, Sharia authority and backtest release criteria.
