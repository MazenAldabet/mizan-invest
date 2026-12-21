# Halal-first data and opportunity dashboard

## What the owner sees

The dashboard now ranks up to 20 currently Sharia-eligible securities with a fresh daily price and a documented valuation estimate. Only estimates showing a margin of safety of at least 15% enter the shortlist. Results are sorted by the margin and include the price, estimated fair value, valuation basis and data dates. Click a stock to review reported SEC financial statement lines and their source filing. This is a research screening output based on model assumptions, with the owner's investment decisions handled outside the application.

The dashboard starts empty until eligibility under the selected policy and valid financial evidence exist. The default workflow requires qualified review. An optional external SPUS holdings policy is described below.

## Deployment on the existing home server

```sh
git pull --ff-only origin main
docker compose build web analytics
docker compose run --rm --no-deps --user www-data web php artisan migrate --force
```

Set the following in the existing .env using the owner's verified application email:

```dotenv
RESEARCH_OPERATOR_EMAIL=your-verified-email@example.com
MARKET_AUTO_REFRESH=false
MARKET_REFRESH_COHORT_LIMIT=10
```

Keep the existing Tiingo token, SEC identified contact, analytics secret and all production configuration. Then recreate the app and analytics containers:

```sh
docker compose up -d --force-recreate --no-deps web worker scheduler analytics
docker compose ps
```

The operator-only **Refresh research** button on the dashboard imports the holdings and queues the configured cohort in one operation. The **Data operations** menu provides fine-grained controls and diagnostics. This allowlist is deliberately separate from ordinary workspace membership.

1. Click **Import holdings**. This queues a refresh of the official SPUS CSV and reconciles candidate symbols against SEC's exchange mapping.
2. Reload the page to confirm a successful snapshot and matched candidates. The 2026-12-17 official source tested during development contained 217 rows, including three excluded non-equity entries (214 candidate symbols before SEC reconciliation).
3. Set the candidate count to 10 and click **Queue refresh**. Each candidate receives a Tiingo price-history job and a SEC financial statement job. Observe the Prices and Financials statuses.
4. After successful sample verification, increase the candidate count to cover the sourced cohort (up to 400). Tiingo Free currently allows 500 distinct symbols per month in addition to hourly, daily and bandwidth limits. The application reserves a durable rolling 31-day request budget and defers jobs when limits are reached. This is an estimate of bandwidth use; check actual provider usage as well.
5. When satisfied with the live integration, set MARKET_AUTO_REFRESH=true and MARKET_REFRESH_COHORT_LIMIT=400 in .env and recreate the application containers. Holdings are refreshed on weekdays at 21:30 ET, candidate price/fact jobs at 22:00 ET, and relative valuation every hour (new results only when input evidence changes). First price refresh backfills about three years; subsequent refreshes overlap the recent sessions for corrections. No AWS or OpenAI credentials are needed for these data operations.

SEC submissions and companyfacts data are retained with original concepts, accession, source, fiscal date, unit and filing dates. A statement with conflicting values or insufficient period evidence leaves the affected metric unavailable. Recent filing acceptance times are preserved when available; historical facts without evidenced acceptance time are unsuitable for point-in-time backtesting.

## Optional external SPUS holdings policy

For personal research, the owner may explicitly select the Sharia-screened SP Funds S&P 500 Sharia Industry Exclusions ETF holdings as the external screening universe. Add the following to the existing environment and recreate the app containers:

```dotenv
SHARIA_POLICY_VERSION=spus-external-v1
```

The external evidence is the [official SPUS holdings disclosure](https://www.sp-funds.com/SPUS/) and the fund's published Sharia accreditation. Membership reflects the fund's screening at the disclosed snapshot date. The accreditation applies to the fund and individual stocks have no Mizan independent assessment under this mode. The dashboard and individual stock pages identify the source and evidence dates. Only active securities matched to SEC identity are eligible. New snapshots replace the eligible universe and holdings evidence expires eight days after its date. Relative valuations are tied to the policy and withheld whenever a recorded peer is no longer eligible.

## Independent Sharia review workflow

The candidate list is intentionally not a religious ruling. The current deterministic engine is the documented provisional V1 policy from [methodology](06-methodology.md). Select and obtain approval of a specific qualified standard before publishing eligibility. AAOIFI Standard 21 and SPUS's published screening are relevant references; the provisional 33% rules must not be represented as AAOIFI certification.

The operator can record a draft policy and sourced evidence using the CLI. The evidence file must explicitly include source references for non-null inputs. Missing financial and activity information remains unknown, and stale evidence is not accepted.

```sh
docker compose exec --user www-data web php artisan sharia:register-policy
```

For an actual assessment, securely place the evidence JSON in the app's private storage. Required keys: as_of (YYYY-MM-DD), activity (pass/fail/unknown), nonpermitted_income, total_income, debt, cash_and_interest_securities, receivables, average_market_cap, and sources. Numeric fields are decimal strings or null. Each known field has one or more source objects with HTTPS url and a precise reference (filing accession, segment disclosure, or derived market-cap history). The Python service computes the checks but the record remains unreviewed.

```sh
docker compose exec --user www-data web php artisan sharia:evaluate YOUR_TICKER storage/app/private/evidence.json
```

Once a qualified authority has reviewed this exact methodology, register that real approval reference with --approve-with; then record a qualified assessment review using sharia:review and --review-reference. These are operator actions requiring real evidence; no default approval or synthetic review is provided. Set SHARIA_POLICY_VERSION=provisional-sharia-v1 only if this exact policy was approved, and recreate the app containers. A newer assessment supersedes its previous result; unreviewed/stale results are withheld.

Professional or licensed Sharia assessment data can later be connected to automate the reviewed eligibility workflow. Under independent review, official ETF membership focuses data collection and eligibility follows the approved policy.

## Valuation and ranking

- **Automatic annual P/E peer valuation** (relative-pe-annual-v1): use positive reported diluted annual EPS, a recent unadjusted closing price, and at least five other distinct currently eligible issuers in the same SEC four-digit SIC industry with matching quote dates. Require sufficient price history to detect corporate splits and abstain for multi-class issuers, missing ratios or split events. Median peer P/E multiplied by the target annual EPS produces an estimate. This interim model uses annual figures; it does not claim a complete TTM or market-cap-matched peer model.
- **Explicit FCFF scenario** (fcff-v1): a currently eligible stock can receive a five-year, evidence-backed scenario using valuation:dcf and a local JSON file containing date, sources, and explicit five cash flows, terminal cash flow, WACC, terminal growth, nonoperating assets, debt, other claims and diluted shares. Both the assumptions and calculation are persisted. A live scenario must use sourced real inputs; no sample values are published.
- **Ranking**: use the current approved eligibility result, an EOD observation no more than seven days old, and a valuation no more than 30 days old. A fresh DCF scenario is prioritized; relative annual P/E results must share the current close date. Margin of safety = (fair value − price) / fair value. Rank descending after the proposed 15% minimum threshold. No score is published from partial components.
- **Scoring**: the authenticated Python scoring endpoint aggregates the documented weights, requires minimum coverage and DCF component, and has golden tests. Automated peer normalization and the complete fundamental score are still pending.

## Operational status

The official SPUS parser was verified against the live published CSV. SEC and Tiingo requests, quota accounting, candidate reconciliation, authorization, assessment reviews, valuation publication and financial statements are tested with controlled fixtures. Actual provider credentials remain on the home server; the first live SEC/Tiingo jobs and full Intel Docker rebuild require deployment there.
