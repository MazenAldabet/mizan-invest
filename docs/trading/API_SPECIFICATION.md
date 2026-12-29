# API specification | Proposed contracts (P)

**V** Existing [web routes](../../routes/web.php) use Inertia, verified sessions and operator checks. [Analytics](../../analytics/main.py) uses a private bearer token. **P** Keep these endpoints intact. The contracts below are design targets. Validate against the actual broker and permission model before implementation.

## P | Portal actions

Use authenticated, verified, workspace-scoped Laravel routes with CSRF protection. Derive actor and account rights server-side. Require fresh MFA for mode changes, policy approval, transaction authorization and reset. Use account-specific rate limits and audit every attempt. The critical stop path has reserved capacity. Each response carries correlation ID, server time, version and environment. Monetary values are decimal strings with currency and quantities include units.

| Proposed route | Permission and result |
|---|---|
| GET /trading/accounts/{account}/overview | Account viewer. Balance, positions, exposure, orders, mode, freshness and unresolved states. |
| GET /trading/accounts/{account}/journal | Viewer. Cursor-paginated proposals, decisions, events and outcomes. Mask credential and personal fields. |
| GET /trading/accounts/{account}/proposals/{proposal} | Viewer. Exact terms, expiry, evidence, risks, conflicts and approval state. |
| POST /trading/accounts/{account}/proposals/{proposal}/approve | Authorized approver. Bind proposal digest, account, environment, action and one-use challenge. Only creates a grant after revalidation. |
| POST /trading/accounts/{account}/stop | Emergency operator. Latch entry halt and invalidate permits. Return epoch and acknowledgement status. Repeated stop is safe. |
| POST /trading/accounts/{account}/reset | Owner with fresh MFA and reconciliation evidence. Record reason, review and new epoch. Remain in advisory until explicitly reauthorized. |
| POST /trading/accounts/{account}/sync | Operator. Request read-only reconciliation and return a correlation ID. No automatic resolution of ambiguous sends. |
| POST /lab/experiments | Research operator. Submit approved dataset, strategy, cost profile, time windows and resource budget. Return a queued experiment ID. |
| GET /lab/experiments/{run} | Authorized workspace member. Return status, coverage, inputs, metrics, diagnostics and artifacts. |

No generic browser order endpoint. Modifications, cancellations and closes use dedicated action proposals with a verified target order or position. Mode and policy changes create versioned review records. Future live activation requires separate design approval.

## P | Private bridge

Use an isolated endpoint with mutual TLS and scoped service identities. The worker initiates all traffic. The account binding is verified against both certificate and intended server. Messages use schema version, audience, account, environment, request ID, nonce, sequence, timestamp, expiry, digest and signature. Reject unknown versions, duplicate nonces, stale epochs and mismatched intent hashes. Keep clock skew within a reviewed tolerance.

- Heartbeat and observations carry terminal version, health, account fingerprint, quote timestamps, balances and reconciliation cursor. No credentials.
- Lease request returns at most one authorized intent, its immutable terms, expiration, current epoch, control status and required checks. An empty poll conveys no authority.
- Dispatch acknowledgement carries the durable local attempt ID and broker response category. Report order, position and deal references separately. A lost acknowledgement initiates reconciliation.
- Reconciliation submits scoped snapshots, overlapping history and gaps. Commit deduplicated facts before advancing the cursor.
- Stop acknowledgement reports local latch, outstanding requests and protective state. A heartbeat never clears a halt.

**P | Error and retry contract.** Use 401 for missing identity, 403 for unauthorized actions, 404 for inaccessible resources, 409 for conflicting keys or stale versions, 422 for invalid terms, 429 for rate limits and 503 for unavailable dependencies. Return accepted asynchronous work with a status reference. An ambiguous broker submission is an explicit unknown state. A repeated request with identical key and digest retrieves the prior state. Never convert a transport error into a new order.

**R** Specify exact schemas, maximum payloads, timeouts, retention, key rotation and authenticated endpoint topology in Phase 1. Review the [security model](SECURITY_THREAT_MODEL.md) before publishing any contract.
