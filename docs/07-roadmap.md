# 07 — Phased development roadmap

Proposed timeline after architecture sign-off: 17–24 weeks for one experienced full-stack/analytics developer with part-time domain, QA and security support. External procurement, historical data and qualified Sharia/legal review can change the timeline. Estimates assume an invite-only beta and incremental demos; scope expands after evidence gates. Detailed feature-level implementation plans follow approved architecture.

| Phase | Weeks | Scope and dependency | Exit evidence |
|---|---:|---|---|
| 0 — Design review and procurement | 1–2 | Approve PRD, architecture, methods; Tiingo Free personal evaluation, provider coverage tests and licensing; confirm budget | Signed design decisions, source-rights matrix, sampled test fixtures |
| 1 — Platform foundation | 1–2 | Laravel 13, React/Inertia, TypeScript, Tailwind/shadcn, PostgreSQL, Redis, Docker, CI; workspace auth/authorization, audit and health | Local stack repeatable, isolated staging, tenant policy tests, deployment smoke |
| 2 — Trusted data | 3–4 | SEC bootstrap, Tiingo EOD adapter with usage rights appropriate to environment, security master/calendar, filings, XBRL normalization, lineage, jobs/QC and Sharia activity/ratio evidence | 50-issuer comparison passed; late filings/restatements and split fixtures; freshness monitor |
| 3 — Fundamental research | 3–4 | Statements, metrics, approved Sharia eligibility gate, screener, Python compute contract, DCF, relative valuation, score and sensitivity | Golden fixtures, qualified Sharia policy approval, eligibility tests, coverage dashboards, contract tests and screener benchmark |
| 4 — Personal research and risk | 2–3 | Risk analysis, portfolio ledger/performance, watchlist, notes and user alerts | Corporate-action ledger tests, tenant isolation, scenario risk tests and reliable alerts |
| 5 — Sharia monitoring and AI news | 2–3 | Status-change monitoring, activity evidence refresh, purification evidence packet, structured news summaries/sentiment | Versioned pass/fail/unknown fixtures, qualified review, citation and injection evaluation |
| 6 — Reports and historical research | 2–3 | Weekly reports, simulation engine, point-in-time dataset and benchmark | Digest dedupe/opt-out; bias and delisting tests; only validated backtests shown |
| 7 — Beta hardening | 3 | Observability, quotas, restore drills, performance and access tests, internal and invite-only pilot | Acceptance gates, issues triage, incident playbook, pilot feedback and cost baseline |

## Workstreams and dependencies

- Procurement and evidence fixtures begin first; all UI work can use synthetic inputs and SEC filings while licenses are negotiated.
- Python engine and financial formulas depend on canonical data contracts. The screener depends on validated metrics; valuation and risk can iterate on independent fixtures once the contract is stable.
- Portfolio, watchlist and alerts depend on market/calendar/equity events and identity. Sharia requires activity evidence; AI needs licensed source rights and an evaluation corpus. Reports consume only published results.
- Backtests depend on historical constituent data, delistings, action adjustments and known-at timestamps. Do internal-only simulation if rights or historical quality gate fails.

## Verification matrix

| Domain | Required verification |
|---|---|
| Data | Mapping tests for concept aliases/dimensions, YTD to quarter, fiscal periods, conflicting filings and missing values; replay same fetch; correction and publication lag |
| Finance | Hand-calculated golden examples for DCF, sensitivity, peer median, score, risk and portfolio; invariants including split neutrality and no look-ahead |
| Compliance | Exact threshold boundary, zero denominator, stale cap, missing segment data, reviewer changes and policy versions |
| AI | Claim/evidence checks, hallucinated numeric claims, prompt injection, deduplication, quota and model refusal |
| Platform | Tenant policy matrix, idempotent ledger and alert concurrency, cache/exports isolation, failed-job replay, rate limit and backup restore |
| UX | Screen-to-company-to-watchlist, custom DCF scenario, transaction entry, reports/alerts, accessible keyboard use and mobile layout |
| Deployment | Health/readiness, rollback, encrypted backup, dependency/security scan, staging and production secrets separation |

## SaaS after validated beta

1. Increase coverage and premium data rights based on measured usage; add billing, subscription plans, quota enforcement and abuse monitoring.
2. Expand screening coverage across the US equity market while publishing only Sharia-eligible companies, and add richer forecasts and data coverage dashboards. Expand sector-specific methods; formalize qualified Sharia policies.
3. Add historical strategy exploration and reproducible ML experiments using chronological train/validation/test splits, safe feature cutoffs, baselines and model versioning. Require incremental validation over transparent methods before exposing ML results.
4. Expand organization collaboration, licensed reporting/export and read-only integrations subject to business/legal review.

## Architecture approval checklist

- [ ] Confirm proposed modular Laravel application and separate Python compute service.
- [ ] Confirm EOD research universe, eligible issuer types and plan to increase coverage.
- [ ] Approve preliminary provider budget and procure appropriate contracts.
- [ ] Review scoring/DCF assumptions, qualified Sharia screening review and backtest launch conditions.
- [ ] Review public launch business model, legal assessment and operational targets.

Application scaffolding and the first local development milestone have started following the owner’s instruction to begin. See [initial development status](09-development-status.md).
