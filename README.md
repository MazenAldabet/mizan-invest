# Investment Intelligence

A Halal-first US equity research application built with Laravel 13, React, TypeScript, Inertia, Tailwind and shadcn/ui. PostgreSQL and Redis back the application; a private Python service hosts deterministic financial calculations.

## Initial implementation

- Registration, authentication, email verification, account settings and personal workspace creation.
- Research dashboard and screened-only stock discovery, including an approved-policy publication gate, search and pagination.
- Explicit SEC candidate reference import and Tiingo EOD price history import with request quotas, validation and append-only corrections.
- Private Python calculation endpoints with initial FCFF discounting and provisional Sharia ratio evaluation; these calculations are not yet connected to automated research publication.

The screener intentionally starts empty. Importing a company does not establish eligibility. A reviewed policy and a current, evidenced approval are required before investment discovery. The first implementation does not seed fabricated data or publish valuation recommendations.

See [planning documents](docs/README.md) for the full project specification and [local deployment guide](docs/08-local-deployment.md) for setup and transferring the project to the Intel Mac.

For secure remote access on the home Intel Mac, follow the [home deployment and security plan](docs/10-secure-home-deployment.md).

For the optional authenticated private email inbox, see [Mailpit setup](docs/11-mailpit.md).
