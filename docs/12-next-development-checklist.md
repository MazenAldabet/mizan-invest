# Next development session — Halal US stock candidates and data pipeline

**Goal:** Prioritize a curated US equity universe with published Sharia-screening evidence, ingest verified financial data only for those candidates, and qualify each company under Mizan Invest’s approved policy before the Halal-only screener publishes it.

## Starting state

The application is deployed on the home Intel Mac with private Tailscale HTTPS access and Mailpit available for account verification. The Laravel/Python foundation supports explicit SEC candidate imports and per-symbol Tiingo EOD imports. The full-universe importer, automated financial statement normalization and reviewed Sharia screening workflow still need development.

Keep the current investment discovery gate: only a current pass under an approved, documented Sharia methodology can appear in research rankings. Importing a candidate security does not qualify it.

## 1. Startup checks (15–30 minutes)

- [ ] Confirm the registered owner account is email-verified, login works, and MFA is enabled.
- [ ] Confirm the current GitHub main commit is deployed; check web, worker, scheduler, PostgreSQL, Redis, Python and Mailpit status.
- [ ] Configure TIINGO_API_TOKEN and an identified SEC_USER_AGENT in the protected .env; do not paste keys into chat or commit them.
- [ ] Validate a sample SEC reference import and a Tiingo EOD import from the existing commands.
- [ ] Confirm Tiingo's usage tier and data rights. Capture initial API usage in the provider dashboard. Confirm remaining disk space and backup readiness.

## 2. Build the Halal-first candidate universe (highest priority)

Use publicly disclosed holdings of SPUS as the initial research source, subject to applicable source-use rights. SPUS tracks a Sharia-screened US large-cap index of approximately 200 stocks and its issuer describes its AAOIFI-oriented screening approach. As a second evidence source, use HLAL, which tracks the FTSE Shariah USA Index using a different screening methodology. Record the source and effective date of each observation. [SPUS issuer holdings and methodology](https://www.sp-funds.com/SPUS/), [HLAL issuer and Sharia certification](https://www.wahed.com/hlal), [FTSE screening methodology context](https://research.ftserussell.com/products/downloads/Understanding_Shariah_Compliant_Investing.pdf).

### First pilot candidates

SPUS's issuer published these ten equity holdings as of 2026-12-17, providing a concrete starter cohort pending independent verification of current eligibility under our selected standard:

| Ticker | Company |
|---|---|
| AAPL | Apple |
| MSFT | Microsoft |
| NVDA | NVIDIA |
| AVGO | Broadcom |
| GOOGL | Alphabet Class A |
| LLY | Eli Lilly |
| TSLA | Tesla |
| MU | Micron Technology |
| AMD | Advanced Micro Devices |
| JNJ | Johnson & Johnson |

- [ ] Start with the ten dated pilot candidates and validate end-to-end ingestion and exact issuer identities. For a wider portfolio, import the issuer's full current holdings snapshot if permitted and cross-check against HLAL; target approximately 200 SPUS equities first and up to 400 unique candidates after verification and deduplication.
- [ ] Record source fund/index, constituent or holding date, original symbol, evidence URL, observed timestamp, approval-policy mapping, and source-use rights. Remove cash, derivatives, fund shares and other instruments outside scope.
- [ ] Reconcile known candidate symbols with the SEC company_tickers_exchange.json and Tiingo supported ticker reference. Store original symbology and mapped issuer/security identity, exchange and current API coverage.
- [ ] Extend the SEC importer for a sourced Halal candidate list or snapshot selection, retaining manual symbol mode. A complete general US security master can be cataloged separately using permitted public references as a later coverage enhancement; do not queue price imports for the general universe.
- [ ] Handle differences between the two Sharia methodologies explicitly. An ETF's membership is evidence to prioritize review, and changes over time. Cross-source agreement can improve prioritization; lack of agreement requires review and does not automatically fail or pass a security.
- [ ] Implement snapshot refresh, change tracking, duplicate checks, source freshness, and rejection/errors. Once a company is no longer supported by current eligibility evidence, reassess and withhold stale or unknown status immediately.
- [ ] Test repeat import, source changes, multiple share classes and aliases, missing source date, lack of provider coverage, and updates that remove a previous pass.

**Exit gate:** The candidate registry contains the dated, sourced Halal-oriented seed list, the first price jobs cover those candidates only, and all investment discovery remains gated by current independently reviewed Sharia eligibility. No general-market bulk pricing is required.

Sources: [SEC mapping and access](https://www.sec.gov/search-filings/edgar-search-assistance/accessing-edgar-data), [Tiingo EOD documentation](https://www.tiingo.com/documentation/end-of-day), [Tiingo symbology](https://www.tiingo.com/documentation/appendix/symbology).

## 3. Build queued EOD price ingestion

- [ ] Add durable bulk import jobs and resumable progress records, with per-security fetch status and error reason.
- [ ] Implement global provider quotas for hourly, daily, monthly unique symbols, and monthly bandwidth; persist accounting across process restarts. Keep conservative headroom (45/hour, 900/day, no more than the confirmed monthly allowance).
- [ ] Start with the ten sourced Halal pilot candidates, expand to the current SPUS equity holdings (approximately 200) and selectively use HLAL to supplement the cohort. Keep at or below 400 distinct symbols initially, reserving 100 of Tiingo Free’s monthly 500-symbol allowance for verification, coverage issues and new candidates.
- [ ] Backfill the historical window required by the reviewed Sharia policy and valuation/risk metrics where data permits, then request only new EOD dates. Save source/observed date separately from market session date. Flag history gaps.
- [ ] Schedule market data tasks after final EOD corrections and refresh results before the next US trading session. Do not run thousands of identical requests at once.
- [ ] Handle HTTP 429, invalid ticker, temporary unavailability, revisions, delisting, and absent history. Use retry/backoff only when appropriate and stop safely at quota.
- [ ] Verify one representative price series against the provider data, including dividend/split observations, and check the dashboard records.

**Important limit:** Tiingo Free publishes 500 distinct symbols per month, 50 calls per hour, 1,000 calls per day and 1 GB monthly bandwidth. The free plan cannot continuously price the entire US market. The SEC reference catalog can be built separately. Use the free tier to prove the workflow; only upgrade if full-universe price analysis is required and the personal or commercial rights are confirmed. [Tiingo pricing and allowances](https://www.tiingo.com/about/pricing).

## 4. Build verified financial statement ingestion

- [ ] Add SEC submissions and companyfacts adapters by CIK; retain source accession, fiscal date, filed/accepted date, currency, context and original tag.
- [ ] Extend the database to store raw SEC observations and versioned canonical line items.
- [ ] Normalize the principal income, balance sheet and cash flow values, including debt, cash, receivables, revenue, EBIT, shares outstanding, interest income and capex.
- [ ] Handle annual versus quarterly YTD flows, amendments, missing values, multi-class equities and restatements from actual evidence. Mark data unavailable if obligations cannot be determined.
- [ ] Refresh new filings on a schedule under SEC fair access rules, using cached/bulk sources when appropriate and an identified user agent. Limit aggregate requests to a conservative 5/second or less.
- [ ] Add statements and data-source lineage in the company research UI. Check sample facts against an actual 10-K or 10-Q.

Source: [SEC EDGAR XBRL APIs](https://www.sec.gov/search-filings/edgar-application-programming-interfaces).

## 5. Sharia eligibility before scoring

- [ ] Agree on a qualified, reviewed version of the Islamic finance screening rules (AAOIFI Standard 21 or an explicitly approved equivalent policy).
- [ ] Implement business-activity classification, evidence review, and deterministic financial ratios using the approved methodology. Configure exact numerator, denominator, averaging window, threshold and effective date. Do not conflate index-provider methodologies.
- [ ] Record all checks, source records, review reference and expiry date. Confirmed prohibited activity or breached ratio fails; incomplete/stale/unreviewed evidence is unknown and excluded.
- [ ] Implement an authorized review workflow and a default-deny eligible universe update. Revoke eligibility promptly when evidence changes or expires; notify watched/held-security owners without selling automatically.
- [ ] Test boundary conditions, missing data and expiry handling. Use only approved, current passes in screener and subsequent ranking.
- [ ] Once supported by complete verified data, publish eligible candidates with a transparent compliance explanation.

## 6. Subsequent tasks (after the initial data milestone)

- [ ] Compute and publish valuation/risk/score from immutable inputs: FCFF DCF, relative valuation, margin of safety, profitability and debt.
- [ ] Build an eligible-stock research and ranking view with search/filtering and clear source timestamps.
- [ ] Add automated watchlist/portfolio updates and alert thresholds.
- [ ] Integrate OpenAI for evidence-based interpretations only after the data and compliance gates are working.
- [ ] Implement scheduler, job administration, daily backups and off-device restore verification before relying on unattended operation.
- [ ] Extend backtesting from licensed point-in-time histories, corporate actions and delisting data.

## Session completion criteria

Prioritize tasks 1–3 in the next development session. The sourced Halal-oriented candidate universe is reproducible; repeat imports are stable; the specific first cohort has quota-compliant price history; and progress/errors are visible. Tasks 4–5 follow in dependency order. The platform is not expected to classify or rank the entire US market in a single session, especially on the free price-data plan.
