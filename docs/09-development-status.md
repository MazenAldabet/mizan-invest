# 09 — Initial development milestone

Approved direction: local-first modular Laravel + Python application, Tiingo as initial provider, SEC as filing source, mandatory Sharia eligibility. No cloud provisioning or paid subscription was performed.

## Initial implementation scope

- [x] Laravel 13 application from official React/Inertia starter kit, with dependency lock files.
- [x] Registration, authentication and account settings plus personal workspace membership creation.
- [x] Research dashboard and on-server eligibility filtering with search and pagination.
- [x] SEC reference import and quota-aware Tiingo daily price import, tested on synthetic API responses.
- [x] Python deterministic initial FCFF and provisional Sharia calculations with boundary fixtures.
- [x] Docker Compose infrastructure and portable deployment instructions.
- [ ] Obtain approved Sharia standard and review record (no default approval).
- [ ] Validate live Tiingo and SEC integration with configured credentials and usage rights.
- [ ] Implement financial fact mapping and statements, full valuation/scoring orchestration, compliance review screens, and remaining product modules in roadmap order.

The data model currently implements a subset of the logical schema suitable for the first slice. Full historical security identifiers, filing revisions, provenance manifests, data entitlements, licensing enforcement, risk, portfolio, alerts, watchlists, reports and backtests remain in the roadmap.

## Verification on development Mac

- Laravel 13.48.0 installed; 46 PHP tests passed (including the eligibility gate, quota and append-only correction tests).
- TypeScript type checking, Vite production asset build, Pint and PHPStan passed.
- Five Python calculation unit tests passed; DCF fixture matches the documentation.
- Compose configuration validates. Docker image build was attempted and blocked by Docker Desktop's virtual disk (87 GiB filesystem, 100% utilized). Debian package verification failed because the build environment had no free space. Existing Docker containers and data were preserved. Full PostgreSQL/Redis/Python container startup and Intel architecture execution remain to be verified on the dedicated Mac or after Docker storage capacity is available.
- A loopback-only PHP development preview with a separate SQLite database was started at http://127.0.0.1:8019; HTTP home and health returned 200, and the guest screener redirected to login. This is a preview environment; the target container database remains PostgreSQL.

## Home deployment hardening update

The Docker build-stage cache directories are created before Composer and Wayfinder, following a reproduced clean build-context failure. Explicit proxy trust, approved hosts, basic security headers and closed-registration settings have been added and tested. A signed HTTPS verification link fails from an untrusted peer and succeeds through an allowlisted proxy in the regression fixture. Actual proxy IP and owner registration settings are configured on the home Mac, and the remaining infrastructure hardening/backup gates are pending.

## Halal-first data milestone

The live SPUS CSV format was verified (217 source rows on the 2026-12-17 snapshot, 214 syntactically valid candidate symbols after removing three non-equity entries). Implemented source reconciliation and snapshot history, durable request quotas, queued SEC/Tiingo collection, SEC financial fact and filing lineage, owner-only web operations, explicit reviewed Sharia assessment workflow, automated annual P/E peer model, recorded FCFF scenarios, and a ranked opportunity dashboard. Actual API imports and qualification remain pending on the home Mac. The full TTM, independently verified activity classification, historical point-in-time data, automated FCFF forecasts and normalized ranking score remain open.

## Simplified research workflow

Added a one-click dashboard refresh, hourly relative valuation refresh with scheduling enabled, and an optional external SPUS holdings policy with dated evidence and automatic expiry. The independent qualified review workflow remains the default. Relative valuations record their selected policy and require current peer eligibility.
