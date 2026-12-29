# MT5 demo probe

This optional local tool checks a dedicated Windows x64 MetaTrader 5 demo terminal. It reports account state and selected instruments to local stdout. It has no order methods, web listener, database connection, or Mizan service credentials. The Linux analytics container is independent.

## Before running

- Obtain authorization for the specific demo account. Use a dedicated Windows user and terminal with only the authorized demo account configured. Keep automated trading disabled and use read-only broker access where available.
- Confirm the installed terminal path, demo login number and exact server in that session. The terminal handles authentication using its own account store. The probe accepts no password. MT5 initialization can start the terminal and select the specified account, so keep this installation separate from other accounts.
- Select the requested symbols in Market Watch yourself. The script only reads already selected instruments. Ensure that the broker permits data access and retention.
- Review the [Python package files](https://pypi.org/project/metatrader5/#files) for a compatible Windows x64 wheel and validate the release before installation. Example using CPython 3.13 with the version reviewed during Phase 0.

```powershell
py -3.13 -m venv "$env:LOCALAPPDATA\MizanDemoProbe"
$python = "$env:LOCALAPPDATA\MizanDemoProbe\Scripts\python.exe"
& $python -m pip install "MetaTrader5==5.0.6231"
& $python -B .\broker\mt5_probe.py --terminal "C:\Program Files\MetaTrader 5\terminal64.exe"
```

Run from the project root. Replace the example path with the actual installed executable. Enter the demo identifier and server in the private terminal prompts. Add `--symbol SYMBOL` for each requested instrument, up to ten. `--bars` selects 1–100 completed daily bars per instrument, default five. `--days` selects 1–30 days of account history, default seven.

## Interpretation and boundaries

The script verifies the terminal directory, connected state, exact login, server and demo mode before reading account data and again before returning the report. It retries an unavailable connection or missing data once. A wrong account, non-demo mode, invalid quote or unsupported symbol aborts without a snapshot. It disconnects the Python IPC session at the end of each attempt. A successful run returns JSON with account currency, balance, equity, permissions, position and order summaries, recent history and requested instrument metadata. Fields such as names, login, paths, comments, tickets and server addresses are excluded.

Treat the output as private financial data. Keep it outside the repository and web root. The snapshot may span multiple calls and is unsuitable as atomic accounting evidence. Tick time is the source timestamp. Check freshness before interpreting a quote. Candle volumes are tick counts. Contract metadata requires broker confirmation of actual ownership, charges, settlement and trading permissions. This probe grants no trading authority and supplies no independent compliance determination.

References include [initialization](https://www.mql5.com/en/docs/python_metatrader5/mt5initialize_py), [account properties](https://www.mql5.com/en/docs/constants/environment_state/accountinformation), [terminal status](https://www.mql5.com/en/docs/python_metatrader5/mt5terminalinfo_py), [symbol details](https://www.mql5.com/en/docs/python_metatrader5/mt5symbolinfo_py), [quotes](https://www.mql5.com/en/docs/python_metatrader5/mt5symbolinfotick_py), [daily bars](https://www.mql5.com/en/docs/python_metatrader5/mt5copyratesfrompos_py) and [deal history](https://www.mql5.com/en/docs/python_metatrader5/mt5historydealsget_py).

## Offline verification

From the repository root run `python3 -B -m unittest discover -s broker/tests`. Tests substitute a fake API. A Windows terminal and a broker account are unnecessary for these tests. A dedicated demo session is required for actual capability validation.
