import hmac
import os
from decimal import Decimal
from typing import Literal

from fastapi import Depends, FastAPI, Header, HTTPException
from fastapi.encoders import jsonable_encoder
from pydantic import BaseModel, ConfigDict

from engine import dcf, evaluate_sharia

app = FastAPI(title="Investment Intelligence Analytics", version="1", docs_url=None, redoc_url=None, openapi_url=None)


def authorize(authorization: str | None = Header(default=None)) -> None:
    secret = os.environ.get("ANALYTICS_TOKEN")
    if not secret:
        raise HTTPException(status_code=503, detail="Analytics credentials are not configured.")
    if not authorization or not hmac.compare_digest(authorization, f"Bearer {secret}"):
        raise HTTPException(status_code=401, detail="Unauthorized.")


class ShariaInput(BaseModel):
    model_config = ConfigDict(extra="forbid")
    activity: Literal["pass", "fail", "unknown"]
    nonpermitted_income: Decimal | None
    total_income: Decimal | None
    debt: Decimal | None
    cash_and_interest_securities: Decimal | None
    receivables: Decimal | None
    average_market_cap: Decimal | None


class DcfInput(BaseModel):
    model_config = ConfigDict(extra="forbid")
    cash_flows: list[Decimal]
    terminal_cash_flow: Decimal
    wacc: Decimal
    terminal_growth: Decimal
    nonoperating_assets: Decimal
    debt: Decimal
    other_claims: Decimal
    diluted_shares: Decimal


@app.get("/health")
def health() -> dict[str, str]:
    return {"status": "ok"}


@app.post("/v1/sharia", dependencies=[Depends(authorize)])
def sharia_calculation(inputs: ShariaInput) -> dict:
    return jsonable_encoder(evaluate_sharia(**inputs.model_dump()), custom_encoder={Decimal: str})


@app.post("/v1/dcf", dependencies=[Depends(authorize)])
def dcf_calculation(inputs: DcfInput) -> dict:
    try:
        return jsonable_encoder({"method": "fcff-v1", **dcf(**inputs.model_dump())}, custom_encoder={Decimal: str})
    except ValueError as error:
        raise HTTPException(status_code=422, detail=str(error)) from error
