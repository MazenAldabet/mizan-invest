# Phase 1 | Paper trading and read-only evaluation

The owner approved the Phase 0 architecture and roadmap for simulation and read-only MT5 evaluation. This scope covers one personal workspace, a manually driven paper ledger, and an isolated demo inspection utility. Broker writes, production deployment, purchase commitments, live accounts and strategies require separate approval. Existing advisory research remains the default.

## Pre-implementation risk and security review

- Authority. Require authenticated verified operator, workspace owner membership and account binding. Keep the account, orders, quote observations and journal in PostgreSQL. Check ownership on every request. Protect the account against deletion with retained records. No credentials in the portal.
- Risk. Require explicit paper capital, cash reserve, loss, exposure, liquidity, fee, spread, slippage, quote age and cooldown settings. Start with a single conservative correlation group. Restrict entry to currently eligible USD research securities with a fresh close below the configured cap, bounded by USD 50. Apply the same exclusive cap to the hypothetical ask and limit. No leveraged, short or averaging-down actions.
- Data. Hypothetical quote inputs and session/news flags are operator scenarios. Mark them as such in the UI and journal. An input scenario does not establish an exchange session, price, share ownership or transaction compliance. Confirm broker evidence independently before any execution work.
- Integrity. Validate inputs, serialize account mutations, deduplicate request IDs against the payload, preserve opening balances, costs and fill changes, and preserve the emergency stop across reloads. Reject stale quotes and avoid using outdated marks for additional exposure. No remote calls during a transaction.
- Failure. Emergency halt cancels pending units, preserves positions and permits risk-reducing exits. No automatic reset. Reconcile stored balances with the journal before granting new risk. Treat missing or inconsistent evidence as a blocking condition.
- Boundary. The simulator has no network execution dependency. The Windows probe is a separate local read-only tool. It must identify a demo terminal before collecting account data. No remote command ingress, adapter writes, unattended execution or production credentials.

## Review gates

Test permissions, duplicate intent, stale inputs, partial fills, cash and loss limits, stops, restart, failed evidence, broker account mismatch and existing research regression. Repeat security and risk review before any release. The current phase is a local engineering milestone. Demo writes remain gated on F01–F07, approved limits, transaction review and broker evidence.

## Local implementation and usage

Run the additive migration in an isolated development database and build the frontend using the existing project setup. The owner must have a verified account, the configured research operator email and exactly one owned workspace with an owner membership. A configured screening policy is required. Open **Paper trading** in the sidebar or navigate to /trading. No broker login is involved.

1. Create the paper account. Enter the starting capital, buffer, maximum losses, exposures, quote age, liquidity, spread, slippage, fees, reward threshold and cooldown. Account limits are fixed for this version. The simulator uses integer cents and whole shares. It assumes immediate paper settlement. Balances and positions are hypothetical.
2. Pick a screened USD security with a recent known Tiingo close. The list uses the latest price revision, the existing research freshness rule and the stricter of USD 50 and your configured ceiling. An eligible research candidate need not have a qualifying recommendation. A missing or expired screen blocks entry.
3. Provide hypothetical bid, ask, available shares and a timestamp. Confirm the session and news conditions for the scenario. Choose a quantity, limit, stop and target. The system rejects excessive size instead of silently reducing the order. Quotes are manual observations. An operator must submit a new quote to advance the simulation.
4. An ask including slippage above the limit leaves the order pending. Available shares may produce a partial fill. Amend only an entirely unfilled pending order. Cancel releases pending units while keeping any position. A fresh quote rechecks eligibility and risk before another fill.
5. A bid at or beyond a protective threshold triggers a simulated exit. A manual close also cancels the unfilled remainder. Partial exits remain in progress until the next valid scenario quote. Exit pricing uses the bid less slippage, including gaps. If the adjusted price is zero, the exit remains unresolved. Cost basis is proportional on partial sale with the remainder assigned to the final sale.
6. **Stop entries** cancels pending buys and persists a halt. It leaves positions available for marks and exits. A loss or exposure breach also halts the account. There is no reset in this slice. Confirm the result in the journal. The latest 100 actions appear in the portal and the full event history remains in the database.

## Implementation boundaries

- The account row and ownership records are locked during mutations. Reusing the same request identifier and payload returns the recorded result. Reusing it with different terms returns 409. A competing order for the same stock cannot open a second active position.
- The local transaction commits cash, order state and the journal together. Before quote-driven actions, verify cash against opening capital and recorded cash deltas, marked equity, cost basis and open share quantities against recorded fills. A mismatch latches the halt. The journal records version, inputs, screen evidence where available, decision, fill, fees and account state. This is local reconciliation. Independent broker reconciliation and external audit checkpoints are future work.
- Exposure uses the greater of remaining position cost and marked value, plus pending limits and a conservative fee allowance. Treat all instruments as one correlated group. Account equity uses the latest entered bids. Daily and weekly baselines roll on the first accepted scenario action in a new New York day or week. The stop is a simulated trigger, not a guaranteed loss bound.
- Account creation, entry and management require the verified operator and workspace owner. The emergency route bypasses ordinary order throttling. Existing profile deletion is blocked while the account and journal are retained. The paper simulator has no external execution path. The narrow local fill interface is the first part of the proposed broker contract.
- The [read-only MT5 probe](../../broker/README.md) runs independently on an authorized Windows demo terminal. It checks the account before and after reading, and prints a local report. It is excluded from the Laravel Docker build. No terminal credentials or snapshots are imported by the portal.

## Verification and outstanding work

Local verification passed 70 Laravel tests with 652 assertions, including 11 paper tests with 154 assertions. The paper suite passed separately against a disposable PostgreSQL 17 instance. A separate four-process identical submission produced one order, one journal event and a single debit. All 13 analytics tests and seven offline MT5 tests passed. PHPStan, Pint, TypeScript, the production asset build and Compose configuration checks passed. The database fixture was removed after testing.

Security and risk review covered access, repeat submissions, stale and invalid quotes, exposure changes, gaps, protective exits, accounting discrepancies and the emergency latch. The review led to checking quantities against fills, blocking additional entries during an unfinished exit and preventing a zero-price fill. Tests use synthetic inputs for verification only.

**Outstanding** — Windows demo connectivity, broker contract and ownership evidence, actual quote freshness and instrument rules, PostgreSQL 18 deployment, browser acceptance and sustained operational testing require validation. Broker writes, external synchronization, recovery after a remote submission and production deployment remain outside the approved scope. The full Phase 1 release gate remains open. See [owner decisions](DECISIONS.md) and [roadmap](IMPLEMENTATION_ROADMAP.md).
