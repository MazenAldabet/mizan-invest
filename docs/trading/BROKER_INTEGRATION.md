# Broker integration | MT5 feasibility and contract

**V | Repository.** No broker dependency, account table, adapter, credential workflow or order endpoint. Existing Tiingo and SEC clients are research feeds. The Linux analytics container uses Python 3.13.

**R | External feasibility.** MetaQuotes documents local interprocess communication between Python and a running terminal. The reviewed PyPI release 5.0.6231 lists Windows x86-64 wheels including CPython 3.13. Check the selected version and broker terminal build together. The documented Linux terminal installation uses Wine. This does not establish native Linux Python support. A separate Windows x64 worker is technically plausible for a demo. Broker availability, stock ownership and execution permissions are unverified. [Python integration](https://www.mql5.com/en/docs/python_metatrader5) · [Package files](https://pypi.org/project/metatrader5/#files) · [Linux installation](https://www.metatrader5.com/en/terminal/help/start_advanced/install_linux)

## P | BrokerInterface

Define a typed, versioned port at the Trader boundary. Each operation receives an account binding, correlation ID, deadline and capability scope. Results carry broker timestamps, receipt timestamps, units, raw response references and normalized status. Distinguish unsupported, invalid, rejected, unavailable and ambiguous. The simulator and MT5 demo adapter must pass the same contract suite.

| Operation | MT5 mapping and requirements |
|---|---|
| Connect, authenticate, disconnect, health | Pin terminal path, server and login. Use initialize, login, shutdown, terminal_info, version and last_error. Verify the actual identity after connect. |
| Account, cash, equity, permissions | account_info. Record currency, balance, equity, free funds, account mode and trading permissions. Obtain settlement and ownership terms separately. |
| Instruments, quotes and candles | symbols_get, symbol_select, symbol_info, symbol_info_tick, copy_rates_range and copy_ticks_range. Store UTC, source time, local receipt, bid, ask, available size and venue. Reject missing required fields. |
| Validate | Compare instrument constraints and use order_check on the exact normalized request. A successful check cannot guarantee a fill. |
| Submit, modify, cancel and close | order_send with explicit supported actions and target ticket. Distinguish pending-order changes from position protection changes. A close must reference an owned position, cap size and prevent a reverse position. |
| Open positions, pending orders, order and trade history | positions_get, orders_get, history_orders_get, history_deals_get. Keep order, position and deal identities distinct. |
| Reconcile | Capture full snapshots and overlapping history windows. Deduplicate deals and compare quantities, open orders, cash, equity, fees and protections with local records. Return discrepancies and cursor. |

See [Initialization](https://www.mql5.com/en/docs/python_metatrader5/mt5initialize_py) · [Account properties](https://www.mql5.com/en/docs/constants/environment_state/accountinformation) · [Symbol properties](https://www.mql5.com/en/docs/constants/environment_state/marketinfoconstants) · [Preflight](https://www.mql5.com/en/docs/python_metatrader5/mt5ordercheck_py) · [Submission](https://www.mql5.com/en/docs/python_metatrader5/mt5ordersend_py) · [Deal history](https://www.mql5.com/en/docs/python_metatrader5/mt5historydealsget_py)

## P | Windows execution boundary

Run terminal and Python worker in the same dedicated restricted Windows user session. Store credentials in an OS-backed vault under that identity. Pin the executable, package versions, endpoint and expected account fingerprint. Never rely on the terminal's last-used account. Require the reported demo trade mode, exact login/server, currency, account type, terminal readiness and allowed permissions on every reconnect and immediately before a write. Demo builds have no live allowlist. Verify session persistence across sign-out, reboot and terminal update.

The worker polls an isolated authenticated endpoint over outbound mutual TLS. It receives only a single-account, short-lived, signed intent and returns normalized observations. No public terminal listener, remote shell, generic Python evaluation or broker secret in Laravel. Use a persistent local attempt journal, bounded reconnect backoff and a full sync before resuming. A disconnected worker denies new entries. The local emergency latch remains usable.

### Instrument normalization

Bind security ID and issuer to exchange, currency, broker server, symbol, contract type, underlying identifier and verified share multiplier. Keep dated metadata versions. A symbol suffix or matching name is insufficient. Confirm trade mode, tick increment, min/max/step volume, contract size, fill policy, stop and freeze distances, trading hours and costs. Round size down to the permitted increment, then recheck worst-case price and loss after tick rounding. Reject quantities below minimum, mismatched instruments and unsupported protection. Reject a quote with missing sides, crossed prices, unknown age or insufficient executable liquidity.

## P | Order state and duplicate prevention

```mermaid
stateDiagram-v2
    [*] --> Reserved
    Reserved --> Expired
    Reserved --> DispatchRecorded
    DispatchRecorded --> Accepted
    DispatchRecorded --> Rejected
    DispatchRecorded --> Unknown
    Accepted --> PartiallyFilled
    Accepted --> Filled
    Accepted --> CancelPending
    PartiallyFilled --> Filled
    PartiallyFilled --> CancelPending
    CancelPending --> Cancelled
    CancelPending --> Filled
    Unknown --> Reconciled
```

Use a unique account and intent key, immutable payload digest and monotonic attempt sequence. Repeated identical requests read the existing record. A conflicting payload is rejected. Commit the local pre-send journal before contacting MT5. A timeout, missing response, crash or inconsistent acknowledgement freezes exposure-increasing actions. Never blindly resend. Correlate tickets, broker history, positions, account and request metadata. A comment or magic number alone cannot establish uniqueness. A definitive absence needs operator review and a fresh authorization before another attempt.

Classify placed, completed, partial, rejection and timeout retcodes separately. Accepted is not filled. Reserve the unfilled remainder and protect filled units. A cancellation request can race a fill. Apply every observed deal once and release only the confirmed remainder. Reconcile unknowns and discrepancies on reconnect, startup, periodic polling and every state transition. [Trade return codes](https://www.mql5.com/en/docs/constants/errorswarnings/enum_trade_return_codes)

## R | Broker qualification before demo writes

Obtain written confirmation of jurisdiction, demo access, permitted automated API use, real share ownership and custody, settlement, borrowing, financing, swaps, shorting, account fees and instrument classification. Confirm which quotes, historical records and order types are available, including protective stops, cancellation, partial fills, netting or hedging and trading halts. A swap-free label does not establish compliance. A CFD or unclear contract is blocked. If the broker cannot demonstrate these terms, continue with the simulator and evaluate another cash-equity provider.

Run a read-only identity, quote, account and history probe on the authorized demo before permitting test orders. Exercise disconnect, account switch, restart after send, partial execution, cancel race, altered volume and manual position drift. No real-money tests. Future MT4, Binance Spot, Interactive Brokers and Alpaca adapters use the same interface with capability declarations. Asset classes and settlement models each require separate approval.
