import hmac
import os
from decimal import Decimal
from typing import Literal

from fastapi import Depends, FastAPI, Header, HTTPException
from fastapi.encoders import jsonable_encoder
from pydantic import BaseModel, ConfigDict, Field

from engine import dcf, evaluate_sharia, relative_pe, score_components
from recommendations import calculate, simulate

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

class ScoreInput(BaseModel):
    model_config = ConfigDict(extra="forbid")
    components: dict[str, Decimal | None]


@app.post("/v1/score", dependencies=[Depends(authorize)])
def score_calculation(inputs: ScoreInput) -> dict:
    try:
        return jsonable_encoder(score_components(inputs.components), custom_encoder={Decimal: str})
    except ValueError as error:
        raise HTTPException(status_code=422, detail=str(error)) from error

class PeerInput(BaseModel):
    model_config = ConfigDict(extra="forbid")
    price: Decimal
    eps: Decimal


class RelativePeInput(BaseModel):
    model_config = ConfigDict(extra="forbid")
    target_eps: Decimal
    peers: list[PeerInput]


@app.post("/v1/relative-pe", dependencies=[Depends(authorize)])
def relative_pe_calculation(inputs: RelativePeInput) -> dict:
    try:
        return jsonable_encoder({"method": "relative-pe-annual-v1", **relative_pe(inputs.target_eps, [peer.model_dump() for peer in inputs.peers])}, custom_encoder={Decimal: str})
    except ValueError as error:
        raise HTTPException(status_code=422, detail=str(error)) from error


class RecommendationBar(BaseModel):
    model_config = ConfigDict(extra="forbid")
    date: str
    close: Decimal
    split: Decimal
    dividend: Decimal
    volume: int


class RecommendationInput(BaseModel):
    model_config = ConfigDict(extra="forbid")
    bars: list[RecommendationBar] = Field(max_length=253)
    fair_value: Decimal | None = None
    fundamentals: dict[str, Decimal] | None = None


class SimulationInput(BaseModel):
    model_config = ConfigDict(extra="forbid")
    bars: list[RecommendationBar] = Field(max_length=253)
    strategy: Literal["short", "long"]
    stop_distance: Decimal


@app.post("/v1/recommendations", dependencies=[Depends(authorize)])
def recommendation_calculation(inputs: RecommendationInput) -> dict:
    try:
        return jsonable_encoder(calculate(**inputs.model_dump()), custom_encoder={Decimal: lambda value: format(value, "f")})
    except (ValueError, ArithmeticError, KeyError) as error:
        raise HTTPException(status_code=422, detail=str(error)) from error


@app.post("/v1/recommendations/simulate", dependencies=[Depends(authorize)])
def recommendation_simulation(inputs: SimulationInput) -> dict:
    try:
        return jsonable_encoder(simulate(**inputs.model_dump()), custom_encoder={Decimal: lambda value: format(value, "f")})
    except (ValueError, ArithmeticError, KeyError) as error:
        raise HTTPException(status_code=422, detail=str(error)) from error
