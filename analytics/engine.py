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
