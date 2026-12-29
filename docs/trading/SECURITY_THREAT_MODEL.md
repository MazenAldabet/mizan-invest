# Security threat model | Phase 0 review

**V** The existing [application](../../bootstrap/app.php) restricts hosts, trusts selected forwarded headers and applies security headers. [Routes](../../routes/web.php) protect research with authentication and verification. [Compose](../../compose.yaml) binds web and optional Mailpit to loopback by default. [Queue configuration](../../config/queue.php) has Redis retry_after 240 seconds and after_commit disabled. Shared environment, optional MFA and an email-based research operator gate require additional controls for trading. These are repository observations, not a live audit.

**A** Treat browsers, external data, model outputs, queues and network traffic as untrusted. Assume that an authenticated user, compromised web process or worker can send unexpected input. The broker is authoritative for fills, subject to identity verification. Protect credentials, capital, personal account data, policy versions, models, command integrity and the audit trail.

## P | Threats, mitigations and tests

Priority is based on potential damage. P0 blocks any broker write. P1 blocks paper sign-off. Residual hazards require explicit review.

| Priority and boundary | Failure | Required control and verification |
|---|---|---|
| P0 browser → API | Session theft, cross-workspace access, forged approval, CSRF | Stable subject IDs, account-scoped policies, fresh MFA, exact transaction display and digest, one-use nonce, expiry and audit. Test stale sessions, role removal, swapped account IDs and modified price or quantity. |
| P0 deployment → account | Wrong server, accidental live account or inherited automation | Separate demo credentials, runtime, database and identity. Verify demo mode and account fingerprint twice. Disable live capability in demo builds. Test environment substitution and terminal account switching. |
| P0 coordinator → worker | Replay, forged or expired grants, certificate theft | Outbound mutual TLS, scoped worker identity, signed command digest, nonce, sequence, epoch and expiry. Reject wrong audience, account, time or key. Test duplicate permits and key revocation. |
| P0 worker → broker | Lost response, duplicate order, crash, late fill | Durable pre-send journal, one writer per account, reconciliation and frozen reservations. Inject faults before and after every remote boundary. Unknown fills require manual escalation. |
| P0 market → risk | Stale, tampered or conflicting prices, identity drift, calendar error | Approved sources, time and unit validation, source hashes, market session checks, independent price comparison within reviewed tolerance, quarantine and fail-closed behavior. Test outliers, absent actions, invalid mappings and clock skew. |
| P0 account → risk | Race between proposals, external position, incomplete loss calculation | Locked reservations, settlement-aware ledger, broker reconciliation, risk revalidation and emergency latch. Simulate parallel decisions, partial executions and external transfers. |
| P0 stop → worker | Stale lease, network partition, loss of AI or database | Local stop and short control lease, durable server halt, independent operator channel and manual broker fallback. Test blocked queue, disconnected worker and restart. In-flight orders may still fill. |
| P0 secrets → applications | Key leakage through logs, images, queues, browser or model prompt | Worker-only OS vault, separate signing and service identities, redaction, credential rotation and revocation. Restrict backup access. Scan logs, payloads, artifacts and generated assets for canaries. |
| P0 database → audit | Account deletion, mutation, repudiation, compromised writer | Append-only events, restricted writers, independent retention, tamper-evident external checkpoints and restore verification. Restrict deletion while obligations remain. Test missing sequences and mismatched checkpoint. |
| P1 external content → AI | Prompt injection, false facts, covert instructions or data disclosure | Licensed excerpts only, bounded structured extraction, allowlisted evidence IDs, no execution tools, no personal financial context, role isolation and rejection of unverifiable claims. Test malicious text, conflicting sources and malformed output. |
| P1 build → runtime | Dependency compromise or poisoned model | Pin and review dependencies, signed artifacts, provenance checks, vulnerability scans, least-privilege images and a separate training identity. Reject unsigned releases or changed manifests. |
| P1 resource exhaustion | Provider throttling, AI overspend, queue backlog, storage exhaustion | Per-service quotas, bounded queues, reserved critical capacity, deadline checks, disk alerts and stop on unhealthy state. Test sustained load and unavailable services. |

## P | Operational controls

Require an administrative identity separate from ordinary portal sessions. Use dedicated network boundaries for browser, bridge, database, cache and analytics. Keep broker credentials and terminal logs on the isolated worker. Encrypt disks, backups and sensitive account identifiers. Key rotation must invalidate prior permits and preserve historical verification. Restrict Redis and PostgreSQL to required clients, remove runtime superuser rights, isolate outbound destinations and limit access to the emergency channel.

Log correlation IDs, actor, policy version, exception category and state changes. Redact request bodies, access tokens, signed links, credentials and personally identifiable details. Verify external checkpoints separately from local logs. Use a retention schedule approved for the actual jurisdiction. Incident response begins with an entry halt, broker-side reconciliation, preservation of evidence, credential revocation where appropriate and verified recovery before reactivation.

**R** Confirm the deployed Caddy routes, firewall, proxy trust, registration, MFA enrollment, storage encryption, backup restoration, access review, provider terms and emergency contacts. Rotate any previously shared deployment secrets if still active, using a coordinated recovery plan for encrypted data. Review regulatory and contractual obligations before offering services to others. Obtain independent security and risk reviews before implementation and again before each release with execution capability.

References: [OWASP transaction authorization](https://cheatsheetseries.owasp.org/cheatsheets/Transaction_Authorization_Cheat_Sheet.html) · [Logging](https://cheatsheetseries.owasp.org/cheatsheets/Logging_Cheat_Sheet.html) · [Prompt injection prevention](https://cheatsheetseries.owasp.org/cheatsheets/LLM_Prompt_Injection_Prevention_Cheat_Sheet.html)
