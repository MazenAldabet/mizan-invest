# Investment Intelligence — planning package

**Status:** Development started locally, with staged methodology review outstanding  
**Date:** 2026-12-20  
**Target:** Sharia-eligible US equity research and long-term investment decision support

This package defines a production-oriented MVP and a path to a commercial SaaS. No application code is included. Estimates, methodology defaults and technology boundaries are decisions for review.

| Document | Purpose |
|---|---|
| [01 — Product requirements](01-prd.md) | Product vision, users, requirements and acceptance |
| [02 — MVP scope](02-mvp-scope.md) | Launch boundaries, module coverage and priorities |
| [03 — Market data and licensing](03-data-providers.md) | Provider research, cost estimates and procurement |
| [04 — Architecture](04-architecture.md) | Runtime, interfaces, data flows, security and alternatives |
| [05 — Database design](05-database.md) | Logical schema, temporal history, tenancy and access |
| [06 — Financial methodology](06-methodology.md) | Calculations, scoring, risk, Sharia screening and backtests |
| [07 — Roadmap](07-roadmap.md) | Delivery phases, gates and launch readiness |

## Decisions to review

1. Use a Laravel modular monolith with a separately deployed Python analytics worker.
2. Start with daily end-of-day data and screen approximately 500–1,000 US-listed domestic common-equity issuers. Publish only eligible issuers after validated Sharia screening; the eligible count depends on evidence.
3. Use SEC filings and Tiingo as the initial market-data provider. Begin with Tiingo Free for permitted personal evaluation, then obtain appropriate rights and capacity before commercial deployment.
4. Launch with a free/private beta and organization-ready tenancy. Introduce billing and public subscription plans following validation.
5. Approve the initial financial formulas and scholar-reviewed Sharia eligibility policy before publishing an eligible universe.

The project owner authorized development. See the [local deployment guide](08-local-deployment.md) and [initial development status](09-development-status.md). The [secure home deployment plan](10-secure-home-deployment.md) covers GitHub, Tailscale and home-server hardening.

[Mailpit private email inbox setup](11-mailpit.md) is available for local account verification.

[Next development session checklist](12-next-development-checklist.md) prioritizes a sourced Halal US candidate universe and quota-aware market data.

[Halal data operations and opportunity dashboard](13-data-operations.md) describes the current web workflow, deployment, reviewed eligibility and valuation basis.

[Minimum AWS EC2 deployment plan](14-minimum-ec2-deployment.md) documents a private single-instance deployment, monthly budget, setup, migration and operational checks.

[AI-assisted recommendation engine](15-recommendation-engine.md) documents short- and long-horizon scoring, risk controls, performance tracking, archived-signal backtests, AI interpretation and deployment.

[Trading expansion — Phase 0 review](trading/PROGRESS.md) links the repository assessment, proposed architecture, risks, costs, roadmap and owner decisions. See the [Phase 1 simulator and read-only probe](trading/PHASE1.md) for the approved scope and verification status.
