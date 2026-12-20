# 02 — MVP scope and launch acceptance

## Audience and market

Invite-only US-focused research beta. Evaluate approximately 500–1,000 domestic SEC-reporting common-stock issuers listed on NYSE, Nasdaq or NYSE American. The user-facing universe contains only companies that pass the approved Sharia policy, with current evidence. Use a documented liquidity and data-coverage policy, retain delisted identities in history, and record daily membership. USD, end-of-day pricing and long-only holdings are sufficient for launch. Exclude funds, OTC, derivatives, preferred shares, ADRs and multi-currency portfolios initially. Exclude conventional banks and insurers at the activity screen; REITs require an eligible business model and validated valuation methodology before investment ranking.

## Module delivery

| Module | MVP | Later expansion |
|---|---|---|
| Screener | Saved filters, ranking, only current evidenced Sharia passes from the screened cohort | Full US market, custom metrics, global exchanges |
| Statements | 5 fiscal years where available, quarterly and annual, TTM, raw evidence | More history, segment and footnote automation, IFRS |
| Valuation | Deterministic FCFF DCF for eligible firms, sector peer multiples, scenarios | Financial-sector and REIT models, forecast consensus |
| Scoring | Transparent rules, peer normalization, eligibility and coverage | User scorecards and validated predictive models |
| AI news | Licensed headlines/excerpts or issuer releases; evidence-bound issuer summaries and sentiment | Broader publishers, evidence search and model evaluations |
| Risk | Historical drawdown/volatility, leverage, liquidity, concentration, scenario risk | Factor exposures, stress testing and covariance models |
| Portfolio | Manual buys/sells, cash ledger, dividends/splits, cost basis, time-weighted return | Imports, tax lots and read-only brokerage integrations |
| Sharia | Mandatory versioned scholar-reviewed eligibility, ratio breakdown, manual review, status history and change alerts | Additional reviewed policies, advanced purification tracking, licensed external classifications |
| Watchlist | Lists, notes, targets, threshold alerts | Collaboration and sharing |
| Reports | Weekly email digest, on-demand HTML report and notification history | PDF, scheduled reports and API exports subject to rights |
| Backtesting | Internal research harness; limited user-visible long-only monthly strategy after point-in-time and delisting data is validated | Strategy builder, walk-forward studies and larger universes |

### MVP boundaries

No automated trading or order-routing, broker credentials, intraday signals, margin, options, mutual fund analysis, autonomous recommendations or generative estimates of missing financial numbers. No automatic subscription payments in the private beta. No AI authority over canonical financial facts, valuation formulas, scores or religious compliance status. No use of an unlicensed commercial data feed.

## Launch gates

1. Verify 50 diverse issuers against actual filings and EOD data, including restatements, splits, negative earnings, missing data and different fiscal calendars.
2. Golden numerical fixtures verify every published metric, DCF, scoring, portfolio and Sharia rule; property tests cover monotonicity and invariants.
3. Backtest is released only after availability timestamps, constituent history, delisting returns and split/dividend handling pass targeted bias tests. Otherwise show the module as queued for the next release.
4. Licensing rights documented for each displayed field, summary and export path; provider failure and entitlement controls tested.
5. Tenant access and permission negative tests, backup restore, worker recovery, rate limiting and observability verified.
6. AI evaluation against at least 100 licensed or public-document examples includes claim-source match, unsupported numbers, sentiment labels, prompt injection and abstention.
7. Qualified review of Sharia rules before public compliance labeling and commercial regulatory assessment before public launch.

## Priorities and cut order

First ship data and statements, then Sharia assessment and the eligible-universe gate before screener publication. Add valuation and score, then risk, watchlists and portfolio, then AI evidence workflows, reports and the backtesting gate. If historical data costs exceed budget, retain current research and portfolio workflows and keep backtesting in the internal validation environment rather than publishing biased returns.
