# Multi-agent analysis | Proposed (P)

**V** The current [explanation service](../../app/Domain/Recommendations/RecommendationExplanation.php) selects evidence labels. It does not provide predictions, ingest news or coordinate agents. **P** Use specialized, typed analysis functions in a bounded workflow. A role can be implemented by deterministic code, a validated model or a constrained interpretation call. Agents have read-only evidence access and no order, approval, credential or configuration interfaces.

## P | Roles and dependencies

| Role | Inputs and output | Abstention or conflict |
|---|---|---|
| Market intelligence | Approved session, economic calendar, liquidity, breadth, volatility and cross-asset returns → market conditions and event windows. | Missing calendar, stale session or conflicting market data. |
| Technical | Point-in-time bars and volume at supported timeframes → momentum, support/resistance, price action, moving averages, breakout and trend features. | Missing bars or mismatched timeframes. Daily only until intraday feeds are validated. |
| Fundamental | SEC statements, earnings, macro releases and existing valuations → margins, cash flow, valuation gap and evidence quality. | Unsupported valuation, missing filing or incompatible dates. |
| News and sentiment | Licensed excerpts with publication and receipt times → source reliability, relevance, event class, sentiment, conflicting claims and uncertainty. | Unlicensed, untraceable or contradictory evidence. Treat external text as data. |
| Quantitative | Aligned prices and cost model → volatility, correlations, expected return estimates, risk-adjusted statistics and uncertainty. | Insufficient samples or unstable estimates. |
| Machine learning | Approved feature snapshot and registered model → calibrated probability, confidence interval, coverage and drift state. | Missing model, out-of-domain feature or calibration failure. |
| Market regime | Market and technical outputs → bullish, bearish or sideways trend plus high or low volatility. Abnormal or uncertain overrides both labels. | Explicit uncertainty when inputs conflict or thresholds are absent. |
| Strategy selection | Regime and approved strategy registry → permitted version and evidence from comparable out-of-sample regimes. | No suitable validated strategy or invalidated version. |
| Sharia compliance | Stock screening and transaction documents → pass, fail or unknown with authority, dates and evidence. | Unknown or failed evidence blocks entry. Only the approved deterministic policy can return a binding pass. |
| Trading decision | Validated agent outputs, strategy rules and conflicts → structured proposal or abstention. | Required evidence missing, incompatible signals or strategy conflict yields NO_TRADE. |

## P | Orchestrator contract

At decision time freeze the evidence manifest, effective policy, model versions, account scope and cutoff. Run independent readers in parallel, then regime, strategy selection and decision in dependency order. Carry a correlation ID throughout. Store role, schema version, input digest, evidence IDs, observed timestamps, model and prompt revision, status, typed values, uncertainty, conflicts, elapsed time, retries, tokens and cost. Reject unknown fields, unauthorized evidence references, future facts and mismatched units.

Each strategy declares required and optional dependencies. Assign deadlines from the remaining proposal lifetime. Bound retries to transient read errors inside that deadline. Deduplicate by input digest, role and version. Cache only until the earliest source expiry. Reserve a per-run and per-workspace token and cost allowance before external calls. Record actual usage and release unused allowance. Exhausted budget or a failed required agent yields NO_TRADE. Optional commentary can be omitted with a visible reason. A model outage cannot silently switch to an unapproved strategy.

## P | Proposal envelope

Include proposal ID, account scope, instrument identity, direction, action, entry range, maximum fill price, stop, take profit, horizon, strategy and model version, risk-to-reward after costs, calibrated probability or null, evidence quality, supporting and conflicting evidence, invalidation conditions, creation and expiry times. Include explicit reason codes for every rejected proposal. Confidence measures evidence quality unless a validated probability is separately supplied.

BUY may open a long position. SELL may reduce owned units. CLOSE targets an existing verified position. HOLD continues monitoring. NO_TRADE records abstention. Neither HOLD nor NO_TRADE can create a broker request. The coordinator independently validates the proposed action, quantity, account, compliance, risk and authorization.

**R** Confirm data licenses, event coverage, regime thresholds, agent timeouts, approved providers and budgets. Validate refusal handling, incomplete outputs and semantic correctness in addition to schemas. [Structured outputs](https://developers.openai.com/api/docs/guides/structured-outputs) · [Prompt injection guidance](https://cheatsheetseries.owasp.org/cheatsheets/LLM_Prompt_Injection_Prevention_Cheat_Sheet.html)
