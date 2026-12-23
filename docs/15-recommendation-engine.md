# AI-assisted stock recommendation engine (V1)

## Codebase review and design

The existing Mizan architecture has a Laravel research monolith, a PostgreSQL evidence store and Redis queues, a private Python calculation service, verified-user Inertia pages, Tiingo end-of-day observations, SEC financial statements, current Sharia eligibility and DCF/relative P/E estimates. The dashboard previously ranked primarily by margin of safety. The fundamental scoring primitive was available in Python, but a production recommendation lifecycle, risk rules, historical replay and outcome records were absent.

The new module introduces a separate versioned daily strategy, `recommendation-v1`, alongside the existing DCF and ranking methodologies. The two investment horizons have different evidence requirements and weightings. The existing dashboard, screener, stock detail, valuation, ingestion, authentication and original fundamental scoring endpoint are retained. The system uses only long positions in the current approved Sharia universe. Short-term means a shorter holding period for a long position.

```mermaid
flowchart LR
    M[Tiingo and SEC evidence] --> L[Laravel recommendation publisher]
    E[Current Sharia eligibility] --> L
    V[Existing fair value estimates] --> L
    L --> P[Private Python deterministic analytics]
    P --> R[(Immutable daily signals and evidence)]
    R --> U[Recommendations portal]
    R --> T[Performance tracking and archived signal backtest]
    M --> T
    T --> O[(Outcome and private backtest runs)]
    O --> U
    R --> A[Optional OpenAI evidence prioritization]
    A --> U
```

## 1. Recommendation input and publication

- Use current Sharia eligibility from the same server-side query as the existing screener. SPUS external screening uses a dated disclosed holdings snapshot. The independent policy uses approved assessment review evidence. Record the active policy, eligibility date/expiry and candidate snapshot ID when applicable. All current signals are withheld when eligibility expires or is revoked. Relative valuations also require recorded peers to remain within the current eligible universe.
- The owner’s configured maximum raw USD closing share price is exclusive (default `RESEARCH_MAX_SHARE_PRICE_USD=50`). The dashboard shortlist, both strategies, recommendation history and new backtests use this limit. Stocks above the limit remain available as valuation peers and screener research data. A price change may alter discovery eligibility, and archived signals are retained. If the first subsequent close meets or exceeds the price limit, a simulated entry is skipped. A new backtest records the price ceiling used in its result.
- Select up to 253 most recent unique Tiingo daily observations, using the latest revision known at the calculation cutoff. US Eastern time determines the publication day and 16:00 cutoff. The latest price must be within seven calendar days. Require 121 closes for short-term and 253 for long-term, at least 85% of expected weekdays over the observed period, no gaps longer than seven days, complete split/dividend data, and positive price. The weekday coverage is an approximation because this version does not import an exchange holiday calendar.
- Build a split- and dividend-aware return series from raw closes: daily wealth factor = (current close + cash dividend) × split factor / prior close. This is a dividend reinvestment approximation. Abstain on simultaneous split and cash dividend because their shared basis requires additional verification. No imputed prices or missing corporate-action values.
- Long-term requires a current valid `fcff-v1` scenario or current-date `relative-pe-annual-v1` estimate, and a complete annual financial statement for revenue, operating income, operating cash flow, capex, total assets and total liabilities. Statements must have a period end within 18 months and filing/fact observations known at the cutoff. Preserve underlying fact IDs and source URLs. Prefer DCF when available, using existing valuation methodology.
- Store the exact price revision IDs, valuation ID, filing accession and relevant facts and their values, method version, policy, source evidence, publication timestamp, score, risk results and whether the signal qualifies. Unqualified signals are recorded to prevent survivor-only history and stale ranking. A signal is immutable and unique per security, strategy, policy, methodology and market price date. Current publication uses newest price date and the exact latest price revision. A corrected quote withdraws the existing display until a later eligible observation creates a new signal. Backtests use the original published signal evidence.

## 2. Strategy rules

All normalized components are clamped to 0–100. Score is the sum of each component times its weight as a fraction. Arithmetic is Decimal in Python; values display at rounded precision. This new recommendation score is distinct from the previously documented fundamental score primitive.

### Short-term trading research (20 sessions)

| Component | Weight | Normalized score |
|---|---:|---|
| 20-session total-return momentum | 35% | `50 + 250 × momentum20` |
| 60-session total-return momentum | 25% | `50 + 150 × momentum60` |
| Relative trend | 20% | `50 + 300 × (NAV / mean(last 60 NAV) − 1)` |
| Price stability | 20% | `100 − 150 × annualized volatility` |

Momentum over N sessions is end wealth divided by wealth N sessions earlier, minus one. Require positive momentum for both windows and positive relative trend, in addition to the common gates below. These are end-of-day swing research signals suitable for a multi-session review cadence. Intraday quotes and intraday execution are outside this strategy.

### Long-term investment research (252 sessions for tracking)

| Component | Weight | Normalized score |
|---|---:|---|
| Margin of safety | 40% | `50 + 100 × ((fair value − close) / fair value)` |
| Operating margin | 20% | `50 + 200 × operating income / revenue` |
| Free cash flow margin | 15% | `50 + 200 × (operating cash flow − capex) / revenue` |
| Balance sheet strength | 15% | `100 − 100 × total liabilities / total assets` |
| Price stability | 10% | `100 − 150 × annualized volatility` |

Require margin of safety ≥15%, positive operating income and positive free cash flow. Positive revenue, assets and fair value are required, as are nonnegative capex and liabilities. The liabilities/assets proxy includes non-interest-bearing obligations and is an investment risk measure separate from Sharia financial ratios. The 252-session measurement horizon represents a standardized performance review interval, not a required investment sale date.

## 3. Risk management and entry criteria

Both strategies require score ≥65, median 20-session raw dollar volume ≥USD 1 million, current Sharia eligibility, and available risk metrics. Sample standard deviation of trailing 120 simple daily returns × sqrt(252) provides annualized volatility. Maximum drawdown uses the available 121–253 observation normalized wealth series. Use the following risk bands:

- High: volatility >40% or drawdown worse than −35%. Withheld from current opportunities.
- Moderate: volatility >25% or drawdown worse than −20%.
- Lower: all other complete observations.

Illustrative stop distance = 3× daily volatility for short-term, clamped to 3–12%; long-term = 8× daily volatility, clamped to 8–25%. Maximum hypothetical allocation is min(5% of capital, 1% / stop distance). This caps the modeled initial loss budget at 1% if a stop executes at its reference distance. Actual gaps, costs, liquidity and simultaneous positions can exceed that budget. There are no brokerage integrations, automated orders, leveraged or short-sale signals. A future portfolio module will enforce aggregate exposure and correlation budgets. These parameters are documented proposed research conventions and have not been calibrated against out-of-sample history.

## 4. AI interpretation

The AI layer is optional and limited to ranking the importance of the existing score components and identifying a relevant documented risk. It sends only calculated metrics and component identifiers to the OpenAI Responses API (no account, ticker, email or provider credential). A strict JSON schema limits output to permitted evidence identifiers; Laravel validates both schema membership and distinct factor choices before persisting the interpretation. The frontend labels the selected fields and displays the underlying deterministic scores, dated evidence and risks. AI cannot alter score, price, fair value, eligibility, stop, position limit or outcome.

Configuration in `.env`:

```dotenv
OPENAI_API_KEY=your-project-api-key
OPENAI_RECOMMENDATION_MODEL=your-supported-structured-output-model
```

Select a model available to the project with structured-output support. The operator invokes interpretation explicitly from a signal card, subject to rate limiting and caching. No OpenAI calls are necessary for numerical recommendations, tracking or replay. Live API response availability, cost and model suitability require validation with your account. See [OpenAI structured outputs](https://developers.openai.com/api/docs/guides/structured-outputs).

## 5. Performance tracking and historical backtest

Every qualifying published recommendation receives an independent hypothetical trade record. Entry uses the first observed close on a session strictly after the **actual publication date**. Exit at the 20th or 252nd observed close after entry; a close at or below the initial stop threshold triggers exit at the next observed close. Deduct 15 basis points of purchase costs and 15 basis points of sale costs. Net return = exit normalized wealth × (1−0.0015)/(1+0.0015)−1. Use raw close, reported splits and dividends in the simulation and retain the precise price observation IDs. Open positions are marked hypothetically using the same cost convention. Large missing gaps or incomplete corporate action evidence result in unavailable outcomes. A completed forward outcome is retained; later data corrections may affect an explicit historical replay.

The dashboard shows published and completed counts, completed-trade hit rate, mean net return, latest open and completed outcomes, per-trade drawdown and exit reasons. The performance statistics are a sample of overlapping independent signals, not a funded portfolio return. Current Sharia removal withholds new recommendations; archived signals remain in historical tracking. The simulator does not model an additional sale triggered by later Sharia removal, taxes, purification, broker fills or benchmark-relative performance. Future portfolio backtesting must add these explicit rules, delisting information and exchange calendars.

The web backtest selects the top five qualifying **archived signals per publication day**, using score order and stable ID ties. Select a signal window of up to 31 days and a separate evaluation-through date. Outcome prices must have been known by the evaluation cutoff. Jobs run through the existing queue and save their results and exact price IDs in a private, owner-scoped backtest run. CLI supports larger windows. It includes pending, open, completed and unavailable results and computes win rate and arithmetic mean net return from completed trades only. This is an archived-signal historical replay, not a synthetic backtest using today's stock list. Since the engine starts recording signals at deployment, earlier price history by itself cannot produce historical Sharia eligibility or prior signals; an independent point-in-time historical eligibility dataset and complete historical corporate actions/delisting evidence are required for strategy reconstruction before deployment. The engine therefore produces empty/insufficient results for unsupported history. See [SEC investor bulletin on performance claims](https://www.investor.gov/introduction-investing/general-resources/news-alerts/alerts-bulletins/investor-bulletins-47).

## 6. Storage and operations

Additive tables:

| Table | Purpose |
|---|---|
| `stock_recommendations` | Immutable per-price-date score, validation, policy, timestamp, inputs and output |
| `recommendation_outcomes` | Latest mark/terminal outcome with price evidence |
| `recommendation_backtests` | Owner-scoped asynchronous replay runs, parameters and results |
| `recommendation_explanations` | Cached structured AI evidence prioritization, model and timestamp |

The verified-user Recommendations page exposes the short/long tabs, qualifying stocks, component breakdown, risk and evidence, simulation performance and historical replay. A separate research shortlist lists current Sharia-eligible stocks below the price cap that are unqualified or awaiting current evidence, with price date, available score, risk and reasons to wait. Counts show eligible, fresh-priced, affordable, and currently scored stocks. A refresh prints current qualifying versus affordable counts for each strategy. Only the configured verified research operator can submit backtests and AI interpretation. The scheduler executes the recommendation command hourly at minute 15 when `MARKET_AUTO_REFRESH=true`. The existing entry points and results remain available. One lock serializes scheduled/manual refresh. The hourly process skips previously recorded strategies on the same market observation date and avoids recalculating forward outcomes without new price observations.

Deployment on existing EC2:

```sh
git pull --ff-only origin main
docker compose build web analytics
docker compose run --rm --no-deps --user www-data web php artisan migrate --force
docker compose up -d --no-deps --force-recreate web worker scheduler analytics
docker compose exec --user www-data web php artisan recommendations:refresh
```

Use `MARKET_AUTO_REFRESH=true`, the existing researched and selected Sharia policy, and valid SEC/Tiingo settings. No additional commercial provider is required for the deterministic feature. For a local research replay:

```sh
docker compose exec --user www-data web php artisan recommendations:backtest YYYY-MM-DD YYYY-MM-DD short
```

Choose dates that have archived signals and observed subsequent prices. The CLI end date also serves as the evaluation cutoff. The web allows those dates to be specified separately.

## 7. Verification gates and follow-up

Use deterministic Python golden and boundary tests, Laravel fixture tests for eligibility, publication, duplicate refresh, future observations, performance replay, operator permissions and AI evidence validation, TypeScript checking and production asset build. Validate the migration against PostgreSQL on deployment, test an initial live cohort, inspect current data coverage, check queue and scheduler, then establish a forward paper-tracking period before judging strategies. A production public SaaS release will require provider rights review, disclosure and regulatory assessment, portfolio simulations, a suitable licensed benchmark, historical point-in-time datasets, full calibration, and independent policy review.

Verification at implementation: 59 Laravel tests (498 assertions), 13 Python unit tests, PHPStan, Pint, TypeScript, production asset build and Compose configuration passed. The recommendation lifecycle test also passed against an isolated PostgreSQL 17 test database. The deployed PostgreSQL 18 image, full Docker build, real data-provider and optional OpenAI requests, and live calibration remain to be verified on EC2.
