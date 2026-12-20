# 05 — Logical PostgreSQL schema

## Conventions and time semantics

Use bigint identity for high-volume shared facts, UUID for user-facing IDs and runs, integer ISO exchange trading dates via DATE, timestamptz UTC for instants, currency CHAR(3), numeric(28,8) for money/shares and numeric(18,10) for ratios. Never use binary floats in the transaction ledger. Shared records are keyed by stable instrument IDs, not ticker strings. Soft deletion is selective for user-owned content; raw facts and run history are immutable subject to retention/legal deletion.

A fact has fiscal effective start/end and known_at (earliest evidenced market availability), recorded_at (system receipt), and optional supersedes_id. Point-in-time queries consider only known_at ≤ cutoff, and select latest allowable version with a deterministic tie-break; live replay may additionally use recorded_at ≤ cutoff. Restatements append observations; never replace the original. Historical ingestion can reconstruct known_at from verified publication/acceptance; absent evidence mark unknown and exclude from as-of outputs. New provider corrections require verified correction publication or cautious recorded timestamp.

## Relationship map

```mermaid
erDiagram
    USERS ||--o{ MEMBERSHIPS : joins
    WORKSPACES ||--o{ MEMBERSHIPS : contains
    WORKSPACES ||--o{ PORTFOLIOS : owns
    WORKSPACES ||--o{ WATCHLISTS : owns
    ISSUERS ||--o{ SECURITIES : issues
    SECURITIES ||--o{ LISTINGS : lists
    ISSUERS ||--o{ FILINGS : submits
    FILINGS ||--o{ FINANCIAL_FACTS : contains
    SECURITIES ||--o{ PRICE_BARS : trades
    SECURITIES ||--o{ CORPORATE_ACTIONS : changes
    SECURITIES ||--o{ METRIC_SNAPSHOTS : measures
    METHODOLOGY_VERSIONS ||--o{ ANALYSIS_RUNS : governs
    ANALYSIS_RUNS ||--o{ ANALYSIS_RESULTS : yields
    PORTFOLIOS ||--o{ PORTFOLIO_TRANSACTIONS : records
    WATCHLISTS ||--o{ WATCHLIST_ITEMS : tracks
    SECURITIES ||--o{ WATCHLIST_ITEMS : references
```

## Identity and tenancy

| Table | Key fields and constraints |
|---|---|
| users | id PK, email unique normalized, password_hash, verified_at, MFA state, timestamps |
| workspaces | id PK, name, owner_user_id FK, status, plan_code |
| memberships | (workspace_id,user_id) PK, role, invited_at, accepted_at |
| plans | code PK, name, status, feature limits jsonb |
| subscriptions | id PK, workspace_id FK, provider_customer_ref, provider_subscription_ref unique, status, period_end; enabled later |
| usage_counters | (workspace_id,feature,period_start) PK, amount, updated_at |
| audit_events | id PK, workspace_id nullable, actor_id nullable, action, resource_type/id, scrubbed metadata, occurred_at |

## Market data

| Table | Key fields and constraints |
|---|---|
| data_providers | id PK, name, status, license_version, terms_uri |
| data_entitlements | id PK, provider_id FK, dataset, effective dates, allowed uses (display/export/AI/derived/retention), contract_ref |
| ingestion_runs | id PK, provider_id FK, dataset, request fingerprint, cutoff, started/finished_at, status, error |
| source_artifacts | id PK, ingestion_run_id FK, original_uri, storage_uri nullable, sha256, received_at, published_at, license_scope, expires_at |
| issuers | id PK, cik unique when present, legal_name, country, reporting_currency |
| issuer_classifications | id PK, issuer_id FK, taxonomy, sector_code, industry_code, valid_from/to, known_at, artifact_id FK |
| securities | id PK, issuer_id FK, security_type, share_class, currency, first_seen, retired_at |
| listings | id PK, security_id FK, exchange_mic, ticker, active_from/to, known_at, artifact_id FK; disallow overlapping active symbol assignments per exchange at same revision |
| security_identifiers | id PK, security_id FK, provider_id FK nullable, type, value, effective dates, known_at |
| universe_memberships | id PK, universe_code, security_id FK, effective_from/to, known_at, eligibility_reason, methodology_version |
| trading_sessions | (exchange_mic,session_date) PK, open_at, close_at, session_type |
| price_bars | id PK, security_id FK, session_date, provider_id FK, revision, raw OHLC, volume, currency, known_at, recorded_at, artifact_id FK; unique(security_id,session_date,provider_id,revision) |
| corporate_actions | id PK, security_id FK, action_type, ex_date, payable_date, ratio, cash_amount, revision, known_at, artifact_id FK; source event identity unique per revision |
| shares_observations | id PK, security_id FK, effective_date, shares_outstanding, known_at, artifact_id FK, revision |
| benchmark_bars | id PK, benchmark_code, session_date, total_return_index, known_at, revision, provider_id, artifact_id |
| macro_observations | id PK, series_code, observation_date, known_at, value, unit, revision, artifact_id |

## Fundamentals

| Table | Key fields and constraints |
|---|---|
| filings | id PK, issuer_id FK, accession unique, form_type, fiscal_year, period_end, accepted_at, filed_at, artifact_id FK, amends_id nullable |
| financial_concepts | code PK, name, statement_type, unit_type, balance_or_flow |
| concept_mappings | id PK, version, taxonomy, source_tag, concept_code FK, priority, dimension policy; unique(version,taxonomy,source_tag,priority) |
| financial_facts | id PK, filing_id FK nullable, issuer_id FK, provider_id FK, accession/source_record_id, source_tag, concept_code FK nullable, period_start/end, fiscal_year/quarter, dimensions_hash, unit, value, known_at, recorded_at, artifact_id FK, supersedes_id FK; unique source record plus revision |
| fact_quality_issues | id PK, fact_id FK nullable, ingestion_run_id FK, issue_code, severity, details, resolution_at |
| statement_snapshots | id PK, issuer_id FK, period_start/end, period_type, cutoff, mapping_version, input_hash, quality_status |
| statement_lines | (snapshot_id,concept_code) PK, value nullable, unit, status, lineage manifest |
| metric_snapshots | id PK, security_id FK, as_of, method_version FK, input_hash, quality_status; unique(security_id,as_of,method_version,input_hash) |
| metric_values | (snapshot_id,metric_code) PK, value nullable, status, unit, lineage manifest |

## Analytics and research

| Table | Key fields and constraints |
|---|---|
| methodology_versions | id PK, family, semantic_version, config jsonb, code_hash, status, published_at; unique(family,semantic_version) |
| analysis_runs | id PK, workspace_id nullable FK, security_id nullable FK, kind, method_version_id FK, as_of, input_hash, input_manifest_uri, parameters, status, idempotency_key unique, engine_version, requested_by nullable, lease_expires_at, timestamps |
| analysis_attempts | id PK, run_id FK, attempt_no, worker, status, error_code, started/ended_at; unique(run_id,attempt_no) |
| analysis_results | id PK, run_id FK, result_key, value numeric nullable, payload jsonb, unit nullable, status, lineage, artifact_id nullable; unique(run_id,result_key) |
| screener_snapshots | id PK, universe_code, as_of, published_at, method_version, source_vintage, status |
| screener_rows | (snapshot_id,security_id) PK, market_cap, price, sector, score, fair_value, margin_of_safety, risk, sharia_status, metric_snapshot_id FK, valuation_run_id FK, score_run_id FK, sharia_run_id FK |
| saved_screens | id PK, workspace_id FK, created_by, name, validated filter/sort jsonb |
| valuation_scenarios | id PK, workspace_id nullable, security_id FK, run_id FK, scenario_name, assumption values and sensitivity config |
| score_components | (run_id,metric_code) PK, raw_value, percentile, weight, peer_count, status |
| sharia_activity_reviews | id PK, issuer_id FK, method_version_id FK, evidence artifact IDs, category, nonpermitted_revenue, total_revenue, reviewer_id nullable FK, known_at, reviewed_at, status |
| sharia_checks | (run_id,rule_code) PK, numerator, denominator, threshold, outcome, evidence, explanation |

Public analysis runs have null workspace_id and approved provider entitlement. Eligible-universe membership is derived from the latest non-expired, approved Sharia pass; store status, effective date, validated_at, expires_at, method/version and immutable result reference. Add eligibility-change events with prior/new status, event timestamp and affected security ID. A server-side eligibility view controls screener, research and ranking publication. Workspace runs and scenarios are only readable by membership. Publication uses separate records with references to the exact successful outputs.

## News, portfolio and workflows

| Table | Key fields and constraints |
|---|---|
| news_items | id PK, provider_id FK, source_record_id, canonical_url, title, licensed_excerpt nullable, published_at, discovered_at, content_hash, retention_until, artifact_id; unique provider record |
| news_security_links | (news_id,security_id) PK, relevance, evidence |
| ai_runs | id PK, workspace_id nullable FK, model, prompt_version, evidence_hash, input/output token counts, cost, status, timestamps |
| ai_claims | id PK, ai_run_id FK, security_id FK nullable, text, sentiment enum, confidence, validation_status |
| ai_claim_sources | (claim_id,artifact_id,evidence_locator) PK, evidence locator |
| portfolios | id PK, workspace_id FK, name, base_currency USD, inception_date |
| portfolio_transactions | id PK, workspace_id, portfolio_id FK, security_id nullable FK, type, trade_at, quantity, unit_price, amount, fees, currency, external_key, reverses_transaction_id nullable FK; unique(portfolio_id,external_key) |
| position_lots | id PK, portfolio_id FK, opening_transaction_id FK, security_id FK, open_qty, remaining_basis; rebuildable |
| portfolio_snapshots | id PK, portfolio_id FK, as_of, input_hash, nav, cash, twr, unpriced_count, status |
| position_snapshots | (portfolio_snapshot_id,security_id) PK, quantity, basis, price, market_value |
| watchlists | id PK, workspace_id FK, name, created_by |
| watchlist_items | (watchlist_id,security_id) PK, target_price, thesis, added_at |
| alerts | id PK, workspace_id FK, user_id FK, scope_type/id, rule config, enabled, cooldown, timezone |
| alert_events | id PK, alert_id FK, evaluated_snapshot_id, occurred_at, dedupe_key unique, payload |
| reports | id PK, workspace_id FK, kind, run_manifest, generated_at, status, storage_uri nullable, expires_at |
| notification_deliveries | id PK, workspace_id FK, alert_event_id/report_id nullable, recipient_id FK, channel, provider_ref, status, dedupe_key unique, attempts |
| outbox_events | id PK, event_type, aggregate_id, payload, attempts, published_at, next_attempt_at |
| backtest_runs | run_id PK/FK, workspace_id FK, universe, start/end, config, benchmark_code, data_vintage |
| backtest_trades | (run_id,execution_sequence) PK, security_id, signal_at, execution_at, quantity, price, fees, action |
| backtest_equity | (run_id,session_date) PK, cash, nav, benchmark_nav, drawdown |

## Integrity, indexes and retention

- Composite FKs (workspace_id,parent_id) for tenant-owned parent links, unique matching parent keys, checked by integration tests. Ledger changes atomic; reversals append entries. Cash/qty constraints depend on transaction type. Short sales prohibited; use serializable or row-lock transaction when accepting ledger updates, reject oversell at any affected historical date.
- Price OHLC checks: positive and high ≥ open/close/low; nonnegative volume. Shares positive, date intervals ordered, currency normalized, explicit units. Unknown numeric results nullable with required reason.
- Hot indexes on (security_id,session_date DESC,known_at DESC), (issuer_id,concept_code,period_end,known_at DESC), (cutoff,status), screener snapshot plus score/sector/value, workspace ownership, alert next evaluation and outbox next attempt. Use partitioning by market date when measured. GIN only on queried JSON fields.
- Store large immutable manifests/reports in private object storage, checksum and retention metadata in DB. Retention follows provider contracts, workspace deletion and regulatory review. Remove cached licensed fields after expiry; prevent restoration into customer views via entitlement validation. Retain sufficient evidence or mark historical outputs unreproducible if licensing prevents retention.
- Separate operational and read-only analytics roles, encrypted backup, PITR, migration sequencing and seed reference-data catalog. No direct public DB access.
