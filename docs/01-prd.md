# 01 — Product requirements document

## Product vision

Build a research workspace that lets long-term investors find potentially undervalued Sharia-eligible US public companies, inspect the evidence, compare assumptions, track research decisions and understand portfolio exposures. Quantitative results must be reproducible from versioned observations, while AI helps users read filings and news.

## Target users and jobs

| Persona | Job |
|---|---|
| Individual value investor | Discover financially sound companies priced below estimated intrinsic value |
| Sharia-conscious investor | Evaluate business activity and accounting ratios under an explicit policy |
| Research analyst | Audit valuation inputs, compare peers and revisit historical investment theses |
| Portfolio owner | Track holdings, concentration, risk and watchlist changes |
| Future SaaS organization admin | Manage members, entitlements, quotas and private workspace data |

A user starts with a screener, opens an issuer research page, checks financial statements and valuation assumptions, saves a thesis, monitors risks and receives periodic updates. Holdings and research remain private to the workspace.

## Functional requirements

| ID | Feature | Acceptance |
|---|---|---|
| FR-01 | Screen by sector, market cap, exchange, price, score, valuation discount, profitability, leverage and Sharia status | Mandatory current Sharia eligibility before display or ranking; composable filters, missing-value handling, stable sorting and pagination; results identify eligibility methodology and data timestamp |
| FR-02 | Annual and quarterly income statement, balance sheet and cash flow; TTM and historical ratios | Each displayed fact has source filing accession or licensed provider record, units, period, filing timestamp and revision; reconciliations surface exceptions |
| FR-03 | Scenario DCF and peer-relative fair values | Editable inputs with bounds, base/bear/bull outcomes and sensitivity matrix; methodology version and excluded cases visible |
| FR-04 | Explainable weighted fundamentals score | Score components, weights, peer group, raw inputs and coverage available; identical snapshot reproduces output |
| FR-05 | AI news and filing interpretation | Licensed evidence, extracted claims, citations, date, ticker attribution and sentiment rationale; abstain on insufficient evidence |
| FR-06 | Risk | Volatility, drawdown, leverage, valuation sensitivity, liquidity and concentration; calculation windows visible |
| FR-07 | Portfolio | Manual transactions, deposits, withdrawals, positions, cash and realized/unrealized performance; eligible-stock research only; existing positions that become noncompliant or unknown are visibly flagged and remain reportable for accurate accounting |
| FR-08 | Sharia screening | Explicit ruleset, activity evidence, financial checks, pass/fail/unknown and reviewer notes; only current, evidenced passes enter investment discovery, with no bypass; changed status triggers alert and removes issuer from eligible screener |
| FR-09 | Watchlist and thesis | Named lists, notes, target prices, threshold and eligibility-change alerts; newly saved candidates require a current Sharia pass |
| FR-10 | Reports and alerts | Scheduled weekly digest, report with source links, alert deduplication, notification history and opt-out |
| FR-11 | Historical backtesting | Research-only simulations with point-in-time Sharia-eligible universe, transaction costs, benchmark, trade ledger, parameter history and bias warnings |
| FR-12 | SaaS foundations | Authentication, verified email, private workspace, membership roles, centralized feature limits and audit events |

## Key screens

- Dashboard with saved screens, filings for eligible securities, compliance-change alert feed, and portfolio summary.
- Screener with filtering, column selection and saved screens.
- Company page with Overview, Statements, Valuation, Score, Risk, News and Sharia tabs.
- Portfolio ledger and performance, watchlist, saved research notes.
- Reports, alerts, data freshness and methodology library.
- Workspace settings and admin ingestion diagnostics.

All financial displays include currency, observation date, fiscal period and source or link to lineage. Distinguish latest available data from an older fiscal period. Display unavailable fields explicitly. Use accessible charts, keyboard navigation, clear error states and responsive layouts.

## Nonfunctional requirements

| Category | Proposed beta acceptance criterion |
|---|---|
| Performance | p95 screener and existing analysis requests < 800 ms at 50 concurrent authenticated users against 1,000 issuers; expensive analyses asynchronous |
| Availability | 99.5% monthly beta application availability, measured by synthetic checks |
| Freshness | Prior trading session EOD available by 07:00 ET next trading day when source is available; detected lag is surfaced; SEC filings targeted within 2 hours |
| Accuracy | All calculation golden fixtures pass to specified tolerances; no missing values silently set to zero |
| Reproducibility | Every published result captures methodology version, input IDs/hash, valuation timestamp and assumptions |
| Security | No cross-workspace leakage in authorization tests; secrets outside source control; encryption in transit and at rest; privileged actions audited |
| Reliability | Repeat jobs are idempotent, failed records quarantined, retries bounded, alerts delivered at most once logically |
| Recovery | Target RPO ≤ 24 hours / RTO ≤ 4 hours for beta; verified restore drills prior to public launch |
| Accessibility | WCAG 2.2 AA target for main workflows |
| Cost | Per-provider and AI budgets, per-workspace quotas, alerts at 80% and 100% |
| Privacy | User export/deletion and retention policy; sensitive portfolio details excluded from model prompts by default |

## Success measures

Pilot with 10–30 value investors. Target 80% completing a screen-to-research workflow without assistance, at least 50% saving a watchlist or research thesis in the first week, and 100% of sampled material numeric claims traceable to a filing or market-data record. Measure data coverage, freshness, analysis completion, cost per active workspace, alert failure rate, and weekly return rate. Evaluate process transparency and usability separately from investment returns.

## Risks and dependencies

- Data licensing is a commercial launch dependency, including derived data, caching, exports, and AI processing rights.
- Point-in-time historical coverage is required for credible backtests.
- Valuation depends on uncertain forecasts and may be unsuitable for some business models.
- Sharia methodologies require a qualified review and complete activity/financial evidence.
- Public subscription distribution, personalized insights and jurisdiction-specific investment-advice rules require specialist legal review. Product language presents scenarios and research findings without automated trade execution.
- News is untrusted input. Restrict AI to licensed evidence, validate output and retain citations.

The product will use an evidence-based release gate based on the MVP acceptance list and roadmap.
