# 03 — Financial data providers, pricing and licensing

Research date: 2026-12-20. Prices in USD as publicly listed on that date; discounts, taxes, contract terms, limits and coverage can change. Quotes and written agreements are outstanding. Public subscription prices are not assumed to confer SaaS display rights.

| Provider | Relevant datasets and strengths | Public pricing | Licensing / limitation |
|---|---|---|---|
| SEC EDGAR | Primary 10-K, 10-Q, filing metadata, XBRL company facts and bulk financial datasets | Free | SEC public filing material generally reusable; observe fair access and applicable rights for third-party content. No price feed. [Access](https://www.sec.gov/search-filings/edgar-search-assistance/accessing-edgar-data), [FAQ](https://www.sec.gov/about/webmaster-frequently-asked-questions), [financial datasets](https://www.sec.gov/dera/data/financial-statement-data-sets.html) |
| Tiingo | EOD equities, splits, dividends, security master; fundamentals/news packages available | Free; $30 Power; $50 Commercial internal; base equities display $250/mo startup or $500/mo enterprise | Separate negotiated permissions for redistribution and derived products; news history/display quote. Confirm AI and export use. [Equities pricing](https://www.tiingo.com/products/corporate-actions), [news pricing](https://www.tiingo.com/products/news-api), [terms](https://www.tiingo.com/tos/) |
| Financial Modeling Prep | Normalized statements, ratios, market data and filing access, bulk endpoints | Free; Starter $29/mo; Premium $69/mo; Ultimate $139/mo monthly; Enterprise quote | Explicit separate display and licensing agreement; verify point-in-time revisions and delisted history. [Plans](https://site.financialmodelingprep.com/pricing-plans), [commercial](https://site.financialmodelingprep.com/pricing-plans?planType=commercial), [overview](https://site.financialmodelingprep.com/how-to/how-to-create-a-financial-modeling-prep-account) |
| Massive | Broad US prices, reference data, corporate actions and historical trades | Individual $0/$29/$79/$199 monthly; business $2,499/mo monthly; enterprise quote | Individual non-professional plans restricted; verify external display, derived use, archives, historical delist returns and news/fundamentals add-ons in writing. [Individual](https://massive.com/pricing?plan-finder=), [business](https://massive.com/business-stocks) |
| Alpha Vantage | Market data, fundamentals and news/sentiment | Free endpoint allowance 25 requests/day; premium pricing selector available; exact tier amounts not confirmed in accessible official page; commercial quote | Commercial access requires written agreement. Batch and point-in-time coverage need validation. [Premium](https://www.alphavantage.co/premium/), [terms](https://www.alphavantage.co/terms_of_service/) |

## Recommended data sourcing

- SEC as canonical provenance for reported financial statements. Bulk archive for historical bootstrap, submissions metadata and XBRL for refresh. Use identified user-agent, shared rate limiter ≤ 5 requests/second (SEC max 10), backoff and conditional downloads. Preserve accession, filed/accepted timestamps, dimensions and concept mapping version. Quarterly bulk data appears with publication lag; filing acceptance is the historical availability basis.
- Tiingo is the selected initial market-data provider (owner decision). Its free plan will be evaluated first; the EOD equities display package is the first commercial quote candidate given published cost, action and security-master coverage. Request coverage of inactive listings, ticker changes, historical raw and adjusted bars, delisting events/returns and applicable SaaS rights. Massive is a strong alternative when broader data or SLAs justify cost.
- FMP is a candidate for normalization/reconciliation acceleration, under a commercial agreement if used in displayed/derived results. Verify critical fields against raw SEC filings.
- Use SEC 8-K and issuer disclosures plus explicitly licensed news excerpts initially. Tiingo news redistribution is quote-based. Link back to sources; avoid collecting publisher article bodies without rights.
- For discount-rate inputs, source Treasury yields and US equity risk premium with observation/release dates, permitted retention and display. Use licensed benchmark total-return index or a permitted broad-market ETF total return proxy. Document chosen curve and proxy in each methodology release.
- Do not use unofficial scraping or personal feeds for customer-facing data. Build with synthetic fixtures and public SEC material until appropriate price/news rights are secured.

## Evaluation and selection scorecard

Run a 50-issuer stratified trial (large/small cap, cyclicals, software, negative earnings, split history, amendments, inactive/delisted, multi-class). Compare field values and filing/source dates with SEC official filings and price/actions against a second permitted source. Track missing field counts, discrepancy rate, lag, symbol continuity and revision behavior. Provider must deliver accession/effective dates and documented correction semantics for historical financials, and delisting/action data for a validated backtest. Weight trial results: coverage/accuracy 35%, point-in-time integrity 25%, rights/retention 20%, price 10%, reliability/support 10%. Licensing and chronology are hard release gates regardless of score.

Request written rights for internal processing, multi-tenant display, historical retention, derived metrics/valuations/scoring, AI summarization/third-party subprocessors, screenshots, emails, exports, caching/backup, post-termination treatment, attribution, and user counts/geography. Ask about vendor SLAs, quotas, overages, exchange and per-user fees, data correction feed and inactive instrument history. An internal-use-only commercial plan cannot substitute for display rights.

## Budget model

Illustrative monthly operating estimates; not vendor quotes.

| Item | Private development | Customer-facing small beta |
|---|---:|---:|
| SEC filings | $0 | $0 |
| Prices/actions | $0 synthetic or approved internal trial | $250 Tiingo startup display base, subject to contract |
| News | $0 permitted public filings/issuer links | Quote if external coverage required |
| Optional normalized fundamentals / PIT history | $0 SEC extraction | Quote |
| Hosting, managed DB/Redis, storage, backup, email and monitoring | $50–150 | $200–500 |
| OpenAI model budget | $10–40 | $25–150 |
| Total modeled floor | $60–190 | $475–900 + quote-based datasets and legal costs |

Alternative Massive business-price baseline is $2,499/month for market data alone. Substitute it if the contracted rights and coverage justify the cost.

AI usage example using published GPT-5 mini launch rates ($0.25 per million input tokens; $2 per million output tokens): 10,000 calls/month × 2,000 input and 400 output tokens = $5 + $8 = $13 before retries, reasoning tokens, storage and optional tools. Use the actual model price at release and enforce token caps. [OpenAI pricing announcement](https://openai.com/index/introducing-gpt-5-for-developers/), [live pricing](https://openai.com/api/pricing/).

Before a paid launch, obtain a jurisdiction-specific legal review of market data arrangements, financial content, suitability/personalization and investment-adviser obligations. [SEC robo-adviser staff guidance](https://www.sec.gov/im-guidance-2017-02.pdf).

## Owner's existing Investing.com subscription

The owner already subscribes to Investing.com. InvestingPro/Pro+ can support personal research, with Pro+ offering data exports, but the public terms restrict programmatic extraction, competitive use and reuse of market information in apps without explicit permission. Keep it for permitted independent personal browsing. Do not connect account credentials, scrape, import exported data into this platform, or base platform distribution on the subscription absent a written data/API agreement. [Official plan comparison](https://www.investing.com/academy/investing-pro/which-investingpro-plan-is-best/), [Investing.com terms](https://cdn.investing.com/about-us/terms_and_conditions.pdf).

## Purchase sequence for Halal-first development

1. No paid market feed is required for documentation and application foundations. Use SEC and synthetic fixtures.
2. Obtain an appropriately licensed EOD equities API when integrating live data (request Tiingo $50/month internal business plan confirmation for internal use and future display license). No need for overlapping market feeds at the start.
3. Enable OpenAI API usage-based billing when implementing AI evidence interpretation. Initial cap $10–25/month. A user ChatGPT subscription is independent of application API billing.
4. Review AAOIFI Standard 21 and the owner-approved Sharia policy with a qualified reviewer. Obtain a licensed historical compliance dataset if the actual business evidence or historic coverage is insufficient for safe eligible discovery/backtests; provider costs are quote-based. No separate consumer Sharia screening subscription is assumed.
5. For public launch upgrade market data rights, hosting and licensed news as required. Confirm a permitted Sharia total-return benchmark and purification treatment.

The initial internal development budget with the Tiingo internal plan and OpenAI cap would be $60–75/month (excluding hosting, tax, optional sources and review), provided Tiingo authorizes the intended internal product-development use. Delay purchasing until integration begins.

## Free API options for personal evaluation

| Provider | Free published allowance | Development fit |
|---|---|---|
| Tiingo EOD | 50 requests/hour, 1,000/day, 1 GB/month | Preferred trial for personal evaluation of EOD data, historical prices and corporate actions. Confirm permissions for planned product development before use. [Pricing](https://www.tiingo.com/products/end-of-day-stock-price-data) |
| Massive Basic | 5 calls/minute, 2 years of history | Good for checking recent price, reference and corporate-action contracts. Two years is insufficient for the provisional 36-month financial screen. Individual nonprofessional only. [Pricing](https://massive.com/pricing) |
| Financial Modeling Prep | 250 requests/day; free endpoint access varies | Supplemental price and statement validation; verify historical availability and entitlement. [Free plan](https://site.financialmodelingprep.com/how-to/how-to-create-a-financial-modeling-prep-account) |
| Twelve Data Basic | 8 credits/minute, up to 800/day | Useful alternative to evaluate API; credit cost varies by endpoint/symbol; free evaluation plan lacks commercial rights. [Business pricing](https://twelvedata.com/pricing-business) |
| Alpha Vantage | 25 requests/day | Small symbol sample or supplemental testing. [Limits](https://www.alphavantage.co/support/api-key/) |
| EODHD Free Starter | 20 calls/day, up to 1 year | Personal evaluation of short history and actions. [Pricing](https://eodhd.com/) |

Tiingo's 50/hour cap makes 100 symbols feasible in a few hours if one EOD call per symbol suffices. At 500–1,000 symbols, hourly and bandwidth allowances become constraints, particularly during historical bootstrap, corrections, or multiple datasets. Prototype with permitted data and a 50–100 issuer cohort, backfill gradually, cache only as permitted and use SEC independently for statements. Verify minimum 36-month market-cap coverage for the initial provisional Sharia policy using contemporaneous historical shares and price data. Confirm historical shares, activity/revenue disclosures and delisting history separately. A free tier alone does not establish Sharia eligibility or authorize commercial display. Test provider adapters before upgrading; obtain appropriate license before commercial product use or public beta.

## Selected provider — Tiingo starter integration plan

Owner decision: start with Tiingo Free. Account registration: [Tiingo](https://www.tiingo.com/). Use the [general API documentation](https://www.tiingo.com/documentation/general) and [EOD product documentation](https://www.tiingo.com/products/end-of-day-stock-price-data).

- Initial validation cohort 50–100 US common equities chosen across industries; research publication still requires current Sharia eligibility.
- Authenticate via server-side secret; store the token in local environment or production secret management after application scaffolding. Never commit the credential or send it in logs, browser code or reports.
- Use a single scheduled EOD refresh with an application-wide budget of 45 requests/hour and 900/day plus bandwidth monitoring to allow recovery headroom. Incrementally request data since last successful session and backfill history gradually.
- Confirm 36-month price and shares history coverage for Sharia ratios, raw vs adjusted OHLC, splits/dividends, ticker changes, source timestamps, missing fields and allowed caching.
- Keep SEC EDGAR as primary financial statement evidence. Treat Tiingo as a market data adapter so future provider changes do not alter the deterministic calculation contract.
- Acceptance: fetch a permitted sample, validate against declared schemas, demonstrate quota-aware replay without duplicate observations, and document coverage/rights before expansion. Use synthetic fixtures for architecture development and tests.
- Escalate to an appropriately licensed commercial tier when usage or intended distribution requires it. No subscription purchase has been made.

### Free-tier market-wide scope clarification

Tiingo's [published API pricing](https://www.tiingo.com/about/pricing) additionally limits its individual free tier to **500 distinct symbols per month**, besides 50 requests/hour, 1,000/day and 1 GB/month. An all-US candidate security catalog can be populated independently from SEC exchange/ticker reference data and permitted Tiingo reference metadata; ongoing price coverage for all securities requires an appropriately licensed higher-capacity plan. The next data milestone adds a durable unique-symbol and bandwidth quota, not just the existing hourly/daily request budget. Tiingo's supported ticker directory includes reserved symbols; verify actual EOD coverage before publishing analysis. [Tiingo EOD API documentation](https://www.tiingo.com/documentation/end-of-day).
