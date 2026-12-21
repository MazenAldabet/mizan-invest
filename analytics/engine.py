"""Deterministic research calculations; no market-data or AI calls."""

from decimal import Decimal, localcontext
from typing import Literal

D = Decimal
Status = Literal["pass", "fail", "unknown"]


def evaluate_sharia(
    activity: Status,
    nonpermitted_income: Decimal | None,
    total_income: Decimal | None,
    debt: Decimal | None,
    cash_and_interest_securities: Decimal | None,
    receivables: Decimal | None,
    average_market_cap: Decimal | None,
) -> dict:
    """Provisional research policy from docs/06; not an approved determination."""

    def check(numerator: Decimal | None, denominator: Decimal | None, threshold: Decimal) -> dict:
        if numerator is None or denominator is None or numerator < 0 or denominator <= 0:
            return {"status": "unknown", "ratio": None, "threshold": threshold}
        with localcontext() as context:
            context.prec = 40
            ratio = numerator / denominator
            passed = numerator < threshold * denominator
        return {"status": "pass" if passed else "fail", "ratio": ratio, "threshold": threshold}

    checks = {
        "activity": {"status": activity},
        "nonpermitted_income": check(nonpermitted_income, total_income, D("0.05")),
        "debt": check(debt, average_market_cap, D("0.33")),
        "cash_and_interest_securities": check(cash_and_interest_securities, average_market_cap, D("0.33")),
        "receivables": check(receivables, average_market_cap, D("0.33")),
    }
    statuses = {item["status"] for item in checks.values()}
    status = "fail" if "fail" in statuses else ("unknown" if "unknown" in statuses else "pass")
    return {"method": "provisional-sharia-v1", "status": status, "checks": checks, "requires_review": True}


def dcf(
    cash_flows: list[Decimal],
    terminal_cash_flow: Decimal,
    wacc: Decimal,
    terminal_growth: Decimal,
    nonoperating_assets: Decimal,
    debt: Decimal,
    other_claims: Decimal,
    diluted_shares: Decimal,
) -> dict[str, Decimal]:
    """Discount explicit five-year cash flow assumptions using the FCFF model."""
    if (
        len(cash_flows) != 5
        or not D("0.03") <= wacc <= D("0.25")
        or not D("0") <= terminal_growth <= D("0.04")
        or wacc - terminal_growth < D("0.01")
        or terminal_cash_flow <= 0
        or diluted_shares <= 0
        or min(nonoperating_assets, debt, other_claims) < 0
    ):
        raise ValueError("Invalid cash flow, financing or terminal assumptions.")

    with localcontext() as context:
        context.prec = 40
        discount = D(1) + wacc
        explicit_value = sum(flow / discount**year for year, flow in enumerate(cash_flows, start=1))
        terminal_value = (terminal_cash_flow / (wacc - terminal_growth)) / discount**5
        enterprise_value = explicit_value + terminal_value
        equity_value = enterprise_value + nonoperating_assets - debt - other_claims
        return {
            "enterprise_value": enterprise_value,
            "equity_value": equity_value,
            "fair_value": equity_value / diluted_shares,
            "discounted_terminal_value": terminal_value,
        }


SCORE_WEIGHTS = {
    "dcf_margin": 15,
    "fcf_yield": 10,
    "ev_ebitda": 10,
    "roic": 12,
    "operating_margin": 10,
    "fcf_margin": 8,
    "revenue_cagr": 10,
    "ebit_cagr": 5,
    "debt_ebitda": 10,
    "interest_coverage": 5,
    "volatility": 5,
}

SCORE_DIMENSIONS = (
    ("dcf_margin", "fcf_yield", "ev_ebitda"),
    ("roic", "operating_margin", "fcf_margin"),
    ("revenue_cagr", "ebit_cagr"),
    ("debt_ebitda", "interest_coverage"),
    ("volatility",),
)


def score_components(components: dict[str, Decimal | None]) -> dict:
    """Aggregate externally verified, direction-normalized 0–100 component values."""
    if set(components) != SCORE_WEIGHTS.keys():
        raise ValueError("Every defined score component must be supplied.")
    for value in components.values():
        if value is not None and (not value.is_finite() or not D(0) <= value <= D(100)):
            raise ValueError("Component values must be between 0 and 100.")

    available = sum(weight for name, weight in SCORE_WEIGHTS.items() if components[name] is not None)
    complete_dimensions = all(any(components[name] is not None for name in dimension) for dimension in SCORE_DIMENSIONS)
    with localcontext() as context:
        context.prec = 40
        contributions = {
            name: (D(weight) * components[name] / D(100) if components[name] is not None else D(0))
            for name, weight in SCORE_WEIGHTS.items()
        }
        score = (
            sum(contributions.values()) * D(100) / D(available)
            if available >= 80 and complete_dimensions and components["dcf_margin"] is not None
            else None
        )
    return {
        "method": "fundamental-score-v1",
        "score": score,
        "coverage": available,
        "contributions": contributions,
        "ranking_eligible": score is not None and available >= 90,
    }


def relative_pe(target_eps: Decimal, peers: list[dict[str, Decimal]]) -> dict[str, Decimal | int]:
    """Annual reported-EPS peer valuation, an explicit separate research model."""
    if not target_eps.is_finite() or target_eps <= 0 or len(peers) < 5:
        raise ValueError("Positive target EPS and at least five documented peers are required.")
    with localcontext() as context:
        context.prec = 40
        multiples = []
        for peer in peers:
            price, eps = peer["price"], peer["eps"]
            if not price.is_finite() or not eps.is_finite() or price <= 0 or eps <= 0:
                raise ValueError("Peer prices and EPS must be positive.")
            multiples.append(price / eps)
        multiples.sort()
        middle = len(multiples) // 2
        median = multiples[middle] if len(multiples) % 2 else (multiples[middle - 1] + multiples[middle]) / D(2)
        return {"fair_value": target_eps * median, "peer_median_pe": median, "peer_count": len(multiples)}
