# Infrastructure, data and operating costs | Phase 0

**V** [Compose](../../compose.yaml) defines web, worker, scheduler, PostgreSQL, Redis, analytics and optional Mailpit. Only web and the optional mailbox have loopback host bindings by default. The queue worker timeout is 150 seconds, with a 160-second stop grace. Research schedule and provider quotas are documented in the [assessment](ARCHITECTURE_ASSESSMENT.md). The existing [EC2 plan](../14-minimum-ec2-deployment.md) uses an encrypted gp3 disk and private access.

**A** Model one owner, roughly 214 screened stocks, one demo account, low-frequency EOD research and a small quote subscription for approved instruments. Use US East (N. Virginia), 730 hours per month, USD, no credits or discounts. These are planning assumptions. **R** Confirm actual region, instance, network, storage, bill, service terms and provider contracts. The owner described Caddy and public HTTPS. Verify which interfaces are reachable.

## P | Infrastructure plan

| Environment | Initial capacity assumption | Operating boundary |
|---|---|---|
| Research | Existing Linux x86-64 host, 2 vCPU, 4 GiB RAM, encrypted 50 GiB gp3 | Keep current stack and public research interface. Measure RAM, CPU credits, disk and import time. |
| Isolated staging | Separate Linux Compose project and credentials, 2 vCPU, 4 GiB RAM as a starting estimate | Disposable PostgreSQL and Redis. Demo-only accounts and independent network. No connection to production databases. |
| MT5 demo | Dedicated Windows x64 session, 2 vCPU, 4 GiB RAM, 80 GB disk as a sizing hypothesis | Terminal and worker colocated. Outbound authenticated bridge, local protected vault, controlled updates and verified recovery after restart. |
| Lab | Bounded CPU jobs on an isolated development machine or ephemeral compute | Store licensed datasets, registry and results separately. Measure storage growth and cost before expanding. No GPU requirement initially. |
| Future controlled execution | Separate protected control plane, durable database, independent stop and monitoring, tested recovery | Require private administrative access, dedicated execution identities, approved recovery objectives and independent security review. No automatic failover to a second writer. |

Separate provider egress, analytics, cache, database and worker access. Use a private endpoint or authenticated private overlay for the bridge. Keep terminal, database, Redis, Mailpit and administration off public ingress. Verify Windows session, OS support, patching, clock synchronization, disk encryption, account pinning and reconnect behavior. Apply a separate ingress policy to every public IPv4 address.

## A | Monthly budget scenarios

| Item | Calculation | USD/month |
|---|---|---:|
| Linux t3a.medium | 730 × $0.0376 | 27.45 |
| Linux storage | 50 × $0.08 | 4.00 |
| Public IPv4 | 730 × $0.005 | 3.65 |
| Standard snapshot allowance | 20–60 GB billed × $0.05 | 1–3 |
| One Linux environment | Compute, disk, address, snapshots | **36.10–38.10** |
| Windows demo host option | Lightsail 4 GB Windows public IPv4 bundle, including Windows license | **44.00** |
| Existing Linux plus Windows | One Linux environment and dedicated Windows | **80.10–82.10** |
| Research plus isolated staging and Windows | Two Linux environments and dedicated Windows | **116.20–120.20** |
| Optional AI example | 1,000 calls × 2,000 input and 300 output tokens, GPT-4.1 mini at $0.40 and $1.60 per million | **1.28** |

An offline simulation on existing equipment can avoid additional recurring cloud compute. Windows pricing is a reference option, conditional on a compatible terminal, broker terms and protected connectivity. The isolated scenario is the recommended demo planning baseline. Its incremental infrastructure estimate is $80.10–82.10 per month above a single existing Linux host. Add usage-based AI only when enabled. The illustration does not select a production model.

**R** Excluded from totals are taxes, egress over allowances, backup copies for Windows, monitoring, private connectivity, training compute, storage growth, support, brokerage commissions, spread and slippage, licensed historical data, real-time data, news, compliance review and professional services. Obtain quotes and owner limits before provisioning. Configure cost alerts and hard application budgets separately. A billing alert does not automatically prevent spending.

Pricing references include [EC2 T3a](https://aws.amazon.com/ec2/instance-types/t3/) · [EBS](https://aws.amazon.com/ebs/pricing/) · [Snapshot rate](https://docs.aws.amazon.com/ebs/latest/userguide/snapshot-archive-pricing.html) · [IPv4](https://aws.amazon.com/vpc/pricing/) · [Lightsail bundles](https://docs.aws.amazon.com/lightsail/latest/userguide/amazon-lightsail-bundles.html) · [Model pricing](https://developers.openai.com/api/docs/models/gpt-4.1-mini)

## R | Data procurement and use

| Source | V | Required verification |
|---|---|---|
| Tiingo | Daily raw observations, revisions and local quota control. | Confirm personal use, automated processing, archival, derivation, model training and redistribution rights. No intraday execution feed assumed. [Pricing](https://www.tiingo.com/about/pricing) · [API terms](https://www.tiingo.com/documentation/) |
| SEC | Reference identity, submissions and company facts. App limits requests to five per second. | Verify contact identification, rate compliance, accepted timestamps, amendments and missing fields. [EDGAR access](https://www.sec.gov/search-filings/edgar-search-assistance/accessing-edgar-data) |
| SPUS | Dated external holdings restricted to matched identities. | Confirm retention and historical membership rights, completeness and eligibility review. Fund membership alone cannot authorize a transaction. [Fund disclosure](https://www.sp-funds.com/spus/) |
| MT5 broker | No adapter or contract in the project. | Obtain actual share terms, quote freshness, tick and size availability, history, fees, settlement and automated trading permission. |
| Additional feeds | No executable bid/ask history, event calendar, licensed news or trading benchmark pipeline. | Request coverage, latency, historical revisions, delistings, session changes and use rights. The owner's consumer subscription does not establish API rights. |

## P | Monitoring and recovery

Correlate structured events across data, decision, risk, approval, worker, broker and journal. Measure service health, worker heartbeat age, quote and account freshness, clock skew, order age, unknown states, exposure, drawdown, rejection codes, queue depth, outbox lag, reconciliation differences, model drift, agent timeouts and daily spend. Track p50, p95 and p99 for decision and dispatch latency. Start with structured logs and correlation IDs. Add distributed tracing when measured multi-service diagnosis requires it.

Alert immediately on an unprotected fill, account mismatch, stale heartbeat, uncertain dispatch, failed reconciliation, halt or exhausted risk budget. Use a tested out-of-band owner channel. Mailpit captures local mail and is unsuitable as the sole incident notification path. Restrict log access and redact credentials.

On restart or restoration, block new entries, verify account and control epoch, load local attempts, compare open orders, deals, positions and cash, and reconcile outstanding exposures. Recover from encrypted backups and an independent event archive. A prior backup cannot establish that an order was never sent. Test restoration on an isolated environment. Agree recovery time, data-loss tolerance and escalation windows before any operational release. Production provisioning and deployment require separate authorization.
