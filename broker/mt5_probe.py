"""Read-only MT5 demo capability probe. The CLI is the only native entry point."""
import argparse
import getpass
import json
import math
import platform
import re
import sys
import time
from datetime import datetime, timedelta, timezone
from pathlib import Path, PureWindowsPath


class ProbeError(Exception):
    """A public, sanitized failure code."""


class Unavailable(ProbeError):
    """A transient connection or data failure."""


def require_demo(mt5, terminal_path, login, server):
    terminal = mt5.terminal_info()
    if terminal is None or not terminal.connected:
        raise Unavailable("terminal_unavailable")
    if PureWindowsPath(terminal.path) != PureWindowsPath(terminal_path).parent:
        raise ProbeError("terminal_mismatch")
    account = mt5.account_info()
    if account is None:
        raise Unavailable("account_unavailable")
    if account.trade_mode != mt5.ACCOUNT_TRADE_MODE_DEMO:
        raise ProbeError("demo_required")
    if account.login != login or account.server != server:
        raise ProbeError("account_mismatch")
    return terminal, account


def number(value):
    if not math.isfinite(value):
        raise ProbeError("invalid_number")
    return str(value)


def utc(seconds):
    if seconds <= 0:
        raise ProbeError("invalid_timestamp")
    return datetime.fromtimestamp(seconds, timezone.utc).isoformat()


def read_instrument(mt5, symbol, bars):
    info = mt5.symbol_info(symbol)
    if info is None or info.name != symbol or not info.select:
        raise ProbeError("instrument_not_selected")
    tick = mt5.symbol_info_tick(symbol)
    rates = mt5.copy_rates_from_pos(symbol, mt5.TIMEFRAME_D1, 1, bars)
    if tick is None or rates is None or len(rates) == 0:
        raise Unavailable("market_data_unavailable")
    if not 0 < tick.bid <= tick.ask or tick.time_msc <= 0:
        raise ProbeError("invalid_quote")
    if not 0 < info.volume_min <= info.volume_max or info.volume_step <= 0:
        raise ProbeError("invalid_volume_rules")
    if info.trade_tick_size <= 0 or info.trade_contract_size <= 0:
        raise ProbeError("invalid_instrument_rules")
    return {
        "symbol": symbol,
        "currency": info.currency_profit,
        "exchange": info.exchange,
        "trade_mode": info.trade_mode,
        "contract_size": number(info.trade_contract_size),
        "minimum_lots": number(info.volume_min),
        "maximum_lots": number(info.volume_max),
        "lot_step": number(info.volume_step),
        "tick_size": number(info.trade_tick_size),
        "stop_points": info.trade_stops_level,
        "freeze_points": info.trade_freeze_level,
        "filling_mode": info.filling_mode,
        "quote": {
            "at_utc": utc(tick.time_msc / 1000),
            "bid": number(tick.bid),
            "ask": number(tick.ask),
        },
        "completed_daily_bars": [
            {
                "at_utc": utc(int(row["time"])),
                **{k: number(row[k]) for k in ("open", "high", "low", "close")},
                "tick_volume": int(row["tick_volume"]),
            }
            for row in rates
        ],
    }


def read_snapshot(mt5, terminal_path, login, server, symbols, bars, days):
    terminal, account = require_demo(mt5, terminal_path, login, server)
    now = datetime.now(timezone.utc)
    since = now - timedelta(days=days)
    positions = mt5.positions_get()
    pending = mt5.orders_get()
    orders = mt5.history_orders_get(since, now)
    deals = mt5.history_deals_get(since, now)
    if any(rows is None for rows in (positions, pending, orders, deals)):
        raise Unavailable("account_history_unavailable")
    report = {
        "schema": "mt5-demo-probe-v1",
        "mode": "demo",
        "terminal": {
            "connected": True,
            "build": terminal.build,
            "trade_allowed": terminal.trade_allowed,
            "external_api_disabled": terminal.tradeapi_disabled,
        },
        "account": {
            "currency": account.currency,
            "margin_mode": account.margin_mode,
            "trade_allowed": account.trade_allowed,
            "expert_allowed": account.trade_expert,
            "balance": number(account.balance),
            "equity": number(account.equity),
            "free_margin": number(account.margin_free),
        },
        "positions": [
            {"symbol": p.symbol, "type": p.type, "lots": number(p.volume),
             "entry": number(p.price_open), "profit": number(p.profit)}
            for p in positions
        ],
        "pending_orders": [
            {"symbol": o.symbol, "type": o.type, "remaining_lots": number(o.volume_current),
             "price": number(o.price_open)}
            for o in pending
        ],
        "history": {
            "from_utc": since.isoformat(),
            "to_utc": now.isoformat(),
            "orders": [
                {"symbol": o.symbol, "state": o.state, "type": o.type,
                 "at_utc": utc(o.time_setup)}
                for o in orders
            ],
            "deals": [
                {"symbol": d.symbol, "type": d.type, "lots": number(d.volume),
                 "price": number(d.price), "profit": number(d.profit),
                 "fee": number(d.fee), "commission": number(d.commission),
                 "swap": number(d.swap), "at_utc": utc(d.time)}
                for d in deals
            ],
        },
        "instruments": [read_instrument(mt5, symbol, bars) for symbol in symbols],
    }
    # Discard the report if the terminal switched accounts or disconnected during collection.
    require_demo(mt5, terminal_path, login, server)
    report["observed_at_utc"] = datetime.now(timezone.utc).isoformat()
    return report


def probe(mt5, terminal_path, login, server, symbols=(), bars=5, days=7):
    if not PureWindowsPath(terminal_path).is_absolute() or login <= 0 or not server.strip():
        raise ProbeError("invalid_binding")
    if not 1 <= bars <= 100 or not 1 <= days <= 30 or len(symbols) > 10:
        raise ProbeError("invalid_range")
    if any(not re.fullmatch(r"[A-Za-z0-9._#-]{1,64}", s) for s in symbols):
        raise ProbeError("invalid_symbol")
    for attempt in range(2):
        try:
            if not mt5.initialize(str(terminal_path), login=login, server=server, timeout=5000):
                raise Unavailable("connection_failed")
            return read_snapshot(mt5, terminal_path, login, server, symbols, bars, days)
        except Unavailable:
            if attempt:
                raise
        finally:
            mt5.shutdown()
        time.sleep(1)


def main():
    parser = argparse.ArgumentParser(description="Inspect an authorized MT5 demo terminal locally.")
    parser.add_argument("--terminal", required=True, type=Path, help="Absolute terminal64.exe path")
    parser.add_argument("--symbol", action="append", default=[], help="Already selected symbol, repeatable")
    parser.add_argument("--bars", type=int, default=5)
    parser.add_argument("--days", type=int, default=7)
    args = parser.parse_args()
    try:
        if sys.platform != "win32" or platform.machine().upper() not in {"AMD64", "X86_64"}:
            raise ProbeError("windows_x64_required")
        if not args.terminal.is_absolute() or args.terminal.name.lower() != "terminal64.exe":
            raise ProbeError("invalid_terminal_path")
        terminal_path = args.terminal.resolve(strict=True)
        if not terminal_path.is_file():
            raise ProbeError("invalid_terminal_path")
        import MetaTrader5 as mt5
        login = int(getpass.getpass("Demo login number: "))
        server = getpass.getpass("Exact demo server: ").strip()
        report = probe(mt5, terminal_path, login, server, args.symbol, args.bars, args.days)
        print(json.dumps(report, ensure_ascii=True, allow_nan=False, indent=2))
    except ProbeError as error:
        print(f"Probe stopped: {error}", file=sys.stderr)
        return 1
    except Exception:
        # Never print raw broker errors, credentials, paths or account details.
        print("Probe stopped: invalid_input_or_terminal_error", file=sys.stderr)
        return 1
    return 0


if __name__ == "__main__":
    sys.exit(main())
