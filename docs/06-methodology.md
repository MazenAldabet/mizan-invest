# 06 — Version 1 proposed analytics methodology

All rules and thresholds are proposed initial research conventions. Store method version, code hash, observation cutoff, data lineage, assumptions, output precision and quality status. Every calculation runs in deterministic Python functions. AI consumes published results and evidence.

## Financial data and metrics

- Use reported US GAAP values where available. Map source tags explicitly, preserve sign/unit/dimension, prefer consolidated company facts and verified filings. Distinguish missing, ambiguous, invalid and inapplicable. Do not coerce null to zero.
- A quarterly flow is standalone quarter; derive Q2/Q3 from cumulative YTD subtraction and Q4 from annual minus first three quarters only when matching fiscal scope and vintages. TTM sums latest four consistent quarters. Balance-sheet balances use latest available period end. Compare fiscal years and retain 52/53-week calendars. Amendments only affect cutoffs after publication.
- Use historical raw EOD close and contemporaneous shares for market cap. Split-adjust share quantities to match price basis; valuation uses current shares plus supported equity dilution estimates, with disclosure.
- All monetary quantities USD for MVP. Use explicit cash, debt, minority, preferred and non-operating asset definitions in EV bridge. If any material component cannot be established, mark incomplete. Handle multi-class cap using total class market value as available.

| Metric | V1 definition and eligibility |
|---|---|
| Market cap | Sum of each common class price × contemporaneous shares; require verified class coverage |
| Enterprise value | Market cap + debt + preferred + noncontrolling interest − nonoperating cash/investments |
| Gross margin | Gross profit / positive revenue |
| Operating margin | EBIT / positive revenue |
| ROIC | EBIT × (1 − normalized tax) / average opening and closing invested capital; invested capital = debt + equity + preferred/NCI not in equity − nonoperating cash, require positive |
| FCF | CFO − cash capital expenditure (positive outflow) |
| FCF yield | FCF / positive market cap |
| Revenue CAGR 3y | (current annual revenue / revenue 3 fiscal years back)^(1/3) − 1; positive endpoints |
| Debt/EBITDA | Gross interest-bearing debt / positive EBITDA |
| Interest coverage | EBIT / positive interest expense; documented no-debt exemption, negative EBIT treated as weak |
| P/E | Positive diluted TTM EPS denominator; price/EPS |
| EV/EBITDA | Positive EV and EBITDA |
| EV/Sales | Positive EV and revenue |
| P/B | Price / positive common equity per share; display, not industrial score |
| Earnings cash conversion | CFO / positive net income, flag working-capital anomalies |

Use ratio precision 1e-8 and money calculations with decimal inputs. Round for display (prices 2 decimals, scores 1 decimal); ranking uses full precision, ties stable by security ID. Quantitative golden tests use cents for fair value and 1e-6 absolute tolerance for ratios.

## Intrinsic valuation (FCFF DCF)

Eligible industrial/operating companies with sufficient filings, positive revenue and a credible mature operating model. Banks, insurance and REITs require sector-specific methods after MVP. Reject distressed or structurally negative cash flows when default assumptions do not support a meaningful model.

Forecast five years with editable revenue growth, margin, tax, depreciation, capex and working-capital assumptions.

- Revenue_t = Revenue_(t−1) × (1+growth_t).
- EBIT_t = Revenue_t × EBIT_margin_t.
- NOPAT_t = EBIT_t × (1−tax_t); default tax = median valid effective annual tax rates over latest 3 years (0–40%), fallback 25% disclosed. No unmodeled tax-loss benefit during negative EBIT.
- FCFF_t = NOPAT_t + D&A_t − Capex_t − Δnoncash operating working capital_t. Operating WC = receivables + inventory + other operating current assets − payables − other non-debt operating liabilities. Exclude cash, current borrowings and nonoperating items. Default D&A/capex ratios and WC/revenue from median last three comparable fiscal years; capex and D&A nonnegative. WC may be negative.
- Base initial growth = median valid annual revenue growth over latest three changes, capped [−10%, 15%], linearly fade to terminal growth in year 5. Base operating margin interpolates from latest TTM to 3-year annual median. If insufficient history, require explicit user assumptions and don't publish automated default.
- Nominal WACC = E/(D+E) × (Rf + beta × ERP) + D/(D+E) × Kd × (1−tax). E = market cap; D = recorded debt (disclosed proxy for market value). Default beta = OLS covariance with market total returns / market variance over last 252 joint trading dates, minimum 200 returns; otherwise require explicit input or validated peer proxy. Rf = observed dated US 10-year yield; ERP = dated approved market premium. Kd = risk-free + documented nonnegative spread inferred using sourced credit yield/spread where available; fallback interest expense/average gross debt explicitly marked historical proxy. Positive preferred financing requires explicit separate capital cost/weights or no automated WACC.
- Default terminal g = 2.5% nominal; permitted user range 0–4%, WACC 3–25%, require WACC−g ≥ 1 percentage point. Terminal ROIC = median 3-year positive valid ROIC capped [5%,25%], must exceed g. Terminal reinvestment rate = g/terminal ROIC. FCFF_(6) = EBIT_5 × (1+g) × (1−terminal tax) × (1−g/terminal ROIC). Reject implausible/nonpositive terminal FCFF or unavailable ROIC.
- TV = FCFF_6 / (WACC−g). EV = sum of five year-end discounted FCFF + discounted TV. Equity = EV + nonoperating assets/cash − debt − preferred − noncontrolling claims − other separately identified claims. Divide by positive economic diluted shares. If equity ≤ 0, report nonpositive estimate/invalid margin-of-safety rather than fake precision.
- Bear/base/bull defaults use year-1 growth ±3 pp fading to terminal g, end margin ±2 pp (within economically valid range), WACC ±1.5 pp and terminal g ±0.5 pp; invalid scenarios marked unavailable. Provide WACC × terminal growth grid at base ±2 pp and ±1 pp respectively; shift rate bands within admissible limits. Flag terminal value > 80% of EV, stale input and proxy assumptions.
- Margin of safety = (fair value − close) / fair value for positive fair value. Upside = (fair value / close) − 1 for positive price. Example: price $80, value $100 → margin 20%, upside 25%.

Worked fixture: hypothetical constant FCFF $10m in years 1–5, terminal FCFF $10.25m, WACC 10%, g 2.5%, debt $20m, cash $5m, shares 10m. EV ≈ $122.77m, equity ≈ $107.77m, fair value ≈ $10.78. Fixture tests the discounting/bridge independently of forecast generation.

Reference: [Damodaran firm valuation framework](https://pages.stern.nyu.edu/~adamodar/pdfiles/eqnotes/dcfallA.pdf), [terminal value](https://pages.stern.nyu.edu/~adamodar/New_Home_Page/valquestions/termvalapproaches.htm) and [FCFF models](https://pages.stern.nyu.edu/~adamodar/New_Home_Page/lectures/fcff.html).

## Relative valuation

Use point-in-time same-industry peers (SEC SIC-derived taxonomy, reviewed mapping), comparable business models, USD, market cap between 0.25× and 4× issuer cap. Require at least 5 peers excluding target per multiple. Exclude nonpositive denominators and EV/cap; winsorize peer multiples at 5th/95th percentiles then use median. Show peer tickers, dates, ranges, exclusions.

| Model | Calculation |
|---|---|
| P/E | Median peer P/E × target diluted TTM EPS |
| EV/EBITDA | Median × target TTM EBITDA then bridge EV to common equity/share |
| EV/Sales | Median × target TTM revenue; diagnostic alternative, marked margin-sensitive |

Aggregate median per-share value of valid primary P/E and EV/EBITDA estimates. Both models receive equal weight when valid; one valid is lower confidence. EV/Sales is shown separately. Proposed composite fair value = 70% base DCF + 30% relative estimate if both available; component-only estimate clearly identified if one valid. Score uses the base DCF margin of safety to avoid circular peer weighting; users see all separate values and confidence.

## Scoring 0–100

V1 scope industrial companies, with peer ranking rerun as-of each nightly publication. Peer group same industry with at least 10 valid peers including subject; fallback to sector with at least 10; else unscored. Compute percentile via average tied ranks (rank−1)/(N−1) ×100 for favorable high metrics, inverse for low-favorable. Negative profitability remains ranked where meaningful. Require positive denominator for yield and multiple metrics. If debt>0 and EBITDA≤0, debt risk score component 0; if no debt and valid disclosure, score 100 for debt burden.

| Dimension | % | Factors and total-score weights |
|---|---:|---|
| Valuation | 35 | DCF margin of safety 15, FCF yield 10, inverse EV/EBITDA 10 |
| Quality | 30 | ROIC 12, operating margin 10, FCF/revenue 8 |
| Growth | 15 | 3y revenue CAGR 10, 3y EBIT CAGR 5 (positive endpoints) |
| Balance sheet | 15 | lower debt/EBITDA 10, interest coverage 5 |
| Stability | 5 | lower 252-day annualized volatility 5 |

DCF margin percentile capped via absolute mapping instead of ranking: 0 at −50% or worse, 50 at 0%, 100 at +50% or better (linear interpolation). Remaining metrics use peer percentile. Component contributions = weight × normalized score/100. Missing components earn no points and count against coverage; publish only when ≥80% weight available, at least one factor every dimension and DCF valid. Score = sum contributions / available weight ×100, display available weight and raw unnormalized components; low coverage clearly labeled and excluded by default from rankings below 90%. Bands 80–100 high relative attractiveness; 65–<80 above typical; 50–<65 mixed; <50 low. No predicted returns or buy/sell signaling. A current, evidenced Sharia pass under the approved policy is a mandatory publication gate, independent of investment score. Restrict screener ranking and peer scoring to the eligible universe; failed, unknown, expired or unreviewed securities are withheld. AI sentiment and price momentum excluded from fundamentals score.

Test: complete component normalized scores all 70 → score 70; 15% missing and remaining all 70 → score 70, coverage 85%; 25% missing → unpublished. Report score version, peer set and full evidence.

## Risk and portfolio

- Use split/dividend-adjusted total-return series for return-based risk. Volatility = sample standard deviation of daily simple returns × sqrt(252), 200 valid joint days minimum within 252. Drawdown = NAV / running peak − 1; max drawdown is minimum over window. Beta from joint covariance/variance. Liquidity = median raw close × traded volume over latest 20 sessions (minimum 15). Track debt/EBITDA, interest coverage, top-five concentration, sector exposure and DCF scenario dispersion. Incomplete series are unavailable.
- For simple beta risk badge: high if volatility >40% or drawdown <−35% or debt/EBITDA >4 or debt>0 with EBITDA≤0; moderate if volatility >25%, drawdown <−20% or debt/EBITDA >2; otherwise lower if every indicator valid. Show triggered rules and coverage; incomplete otherwise unknown unless a known high-risk rule fires.
- Portfolio events immutable: buy, sell, deposit, withdrawal, dividend, split, fee and reversal. Use FIFO lots, decimal money, actual execution inputs, split share/basis adjustment, dividend cash on pay date. Realized P&L = net proceeds − lot basis; unrealized = marked value − remaining basis. Daily NAV = cash + holdings×raw closing price. Unpriced assets mark NAV partial and suppress return. Total capital contributions separate from returns.
- Time-weighted performance chain-links subperiod returns at external contributions/withdrawals. MVP EOD convention for cash flows: r_t = (NAV_t − net external cash flow_t)/NAV_(t−1) − 1; cash flows assumed at period end; require positive opening NAV, document timing approximation. Fees/dividends are internal flows. Benchmark matched dates and total-return basis. Show absolute P&L and realized/unrealized differences.

## Sharia screening

Provisional V1 research policy inspired by S&P Shariah methodology, subject to qualified review before any investment universe is published. The owner should select an authoritative Islamic finance standard, such as AAOIFI Sharia Standard 21, or a scholar-reviewed policy. Do not combine thresholds between standards without documented review. [AAOIFI Standard 21](https://estandards.aaoifi.com/aaoifi-standards/ss-21-financial-paper-shares-and-bonds); [MSCI Islamic methodologies](https://www.msci.com/indexes/group/islamic-indexes). Do not claim affiliation or exact replication. Separate activity screen, financial ratios, evidence and manual review. Source: [S&P Shariah methodology](https://www.spglobal.com/spdji/en/documents/methodologies/methodology-sp-shariah-indices.pdf).

- Explicit prohibited primary categories: conventional banking/insurance, alcohol, pork-related, gambling, tobacco, pornography and other categories reviewed by scholar. Clearly prohibited primary activity fails; mixed/ambiguous classifications require evidence.
- Nonpermitted business revenue / evidenced total business revenue <5%. Use sourced segment/footnote data and documented treatment of income; unknown if separation unavailable.
- Total interest-bearing debt / 36-month average equity market cap <33%.
- Cash and interest-bearing securities / 36-month average equity market cap <33%. Use reviewed rule defining included cash and securities; avoid double counting.
- Receivables / 36-month average equity market cap <33%.
- Use daily contemporaneous total cap over 36 calendar months ending latest completed session, minimum 95% coverage across expected trading sessions and full 36-month listing history. Positive denominator required; newer listings unknown. Ratio equality fails under provisional strict thresholds.
- Reassess monthly and on new filings, activity review changes or material events. Expired or stale evidence suspends eligibility. Only approved and current passes appear in discovery. When a held or watched company changes status, alert the user, flag it and retain historical accounting; no automatic sale. Any confirmed breach → fail; all required checks pass and review valid → pass; otherwise unknown. Display threshold, numerator, denominator, source, effective date and method. Scholar may approve different denominator, business screen or policy; version changes and recalculate only as-of effective date. V1 does not implement index-specific buffer rules or issue religious rulings.

Fixture: debt $30m / average cap $100m → 30%, pass ratio; debt $33m → fail; missing activity evidence → overall unknown unless another known rule fails. No AI override.

## News and AI interpretation

Structured result schema: issuer ID, event date, event type, sentiment positive/neutral/negative/mixed/unknown, confidence low/medium/high, claims with source IDs and locator, material risks, uncertainty and abstention. Validate source IDs and text/numeric claims against evidence packet; every factual claim requires traceable support. Unsupported claims rejected, no LLM-derived canonical metrics. Deduplicate via canonical URL/content hash, consider publication time, model and prompt version; display generated time and cited evidence. Use OpenAI structured outputs and model evaluation. [Structured outputs](https://developers.openai.com/api/docs/guides/structured-outputs?api-mode=responses).

## Historical backtesting

V1 long-only monthly rebalance on historically Sharia-eligible securities, on last trading session close signal, next available session open execution, equal-weight top 20 eligible names by score, ties security ID. Use point-in-time data and membership; signal generated only from information known at that cutoff. Holdings unavailable for trade remain marked and pending until executable; no forward-fill executions. Delisting return/action data required, no survivor-only sample. Start $100k; 10 bp slippage plus 5 bp commission each side configurable (test costs sensitivity). Fractional shares allowed in simulation; cash residual retained. Corporate actions applied to raw series and ledger; no double counting with adjusted returns. Compare a licensed Sharia-eligible US equity total-return benchmark or verified Sharia ETF total-return proxy, with historical methodology and purification treatment disclosed. Track CAGR, TWR, annualized volatility, max drawdown, turnover, Sharpe using dated risk-free rate, holdings/trade ledger and data coverage. No historical AI sentiment unless time-stamped evidence and model methodology tested. Prespecify windows; report out-of-sample period and parameter sensitivity separately. Persist inputs, execution assumptions and results; never describe historical results as future returns.
