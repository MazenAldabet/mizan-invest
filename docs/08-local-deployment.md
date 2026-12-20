# 08 — Local Docker deployment

## Target computers

The development machine is an Apple M1 Max with 32 GB RAM. The proposed dedicated server is a 2015 Intel Mac with 16 GB RAM. Both architectures use native Linux container images from the same Compose project. No host OS replacement or AWS account is required. The Intel Mac must have a Docker runtime that supports its installed macOS version. Allocate approximately 8 GB RAM and four virtual CPU cores where supported, and reserve sufficient disk space for images, data and backups. An initial 50–100 stock cohort keeps data volume small.

The stack includes web (PHP/Apache), queue worker, scheduler, PostgreSQL, Redis, and a private Python service. Only the web port is published, bound to loopback by default. This is an initial private deployment; use a trusted LAN or secure remote access and configure TLS before exposing it publicly.

## Fresh setup

Copy the source directory to the target machine, excluding node_modules, vendor, public/build, local database files, logs and local secrets. Docker builds the proper architecture from the lock files.

Requirements: Docker Engine/Desktop compatible with host macOS, Docker Compose v2 and a terminal. In the project folder:

```sh
cp .env.example .env
```

Generate independent secrets and edit the indicated values in .env:

```sh
openssl rand -base64 32  # APP_KEY=base64:<output>
openssl rand -hex 32     # DB_PASSWORD=<output>
openssl rand -hex 32     # ANALYTICS_TOKEN=<output>
```

Set APP_URL=http://localhost:8080 and APP_BIND_ADDRESS=127.0.0.1 for access on the server itself. For access from the development Mac, set APP_URL to the server's LAN hostname/IP and port, APP_BIND_ADDRESS to the server LAN IP (or 0.0.0.0 if required), and use the local firewall to restrict access to the trusted network. Keep APP_DEBUG=false. Set SEC_USER_AGENT to the project name and your email; enter the Tiingo token only on the machine. Configure a mail transport if you want email verification delivered to your inbox; the default mail log is for private development, and the verification URL can be found in the local app logs.

Start the database and cache, build and migrate once, then start all services.

```sh
docker compose up -d postgres redis
docker compose build web analytics
docker compose run --rm --no-deps --user www-data web php artisan migrate --force
docker compose up -d --no-build
docker compose ps
```

Open http://localhost:8080 and create your account. Use a trusted SMTP service for actual delivery; when using the log mailer, retrieve the verification link locally from the app storage log while developing.

Stop services without deleting data via `docker compose down`. Named volumes retain PostgreSQL, Redis queues and application storage.

## First data import

After configuring SEC_USER_AGENT and TIINGO_API_TOKEN (subject to provider terms), explicitly choose sample candidate ticker symbols. The following example represents data test candidates, with no compliance determination implied:

```sh
docker compose exec --user www-data web php artisan market:import-sec AAPL MSFT
docker compose exec --user www-data web php artisan market:import-tiingo AAPL --start=2025-01-01 --end=2025-12-31
```

Tiingo uses the configured request budget with no automatic retries. A repeat import skips identical observations and records changed values as new revisions. The current importer does not establish complete historical point-in-time coverage: the observed knowledge date is the import time. Financial fact normalization, historical membership and corporate action handling are subsequent work.

The public screener only renders a current pass under the explicitly selected, approved Sharia policy. SHARIA_POLICY_VERSION is blank until a qualified review is recorded. The provisional Python ratio engine is available for testing but cannot publish a review or mark a company eligible.

## Transfer data to another Mac

For a clean deployment, transfer only the source and follow fresh setup. To migrate a populated server, stop writes and export PostgreSQL with pg_dump:

```sh
docker compose stop worker scheduler web
docker compose exec -T postgres pg_dump -U investment -d investment_intelligence -Fc > investment.dump
```

Store the dump, application secret and any required local files securely. Restore into an empty, compatible PostgreSQL instance (after starting postgres on the target, before running application migrations):

```sh
docker compose exec -T postgres pg_restore --exit-on-error -U investment -d investment_intelligence < investment.dump
docker compose run --rm --no-deps --user www-data web php artisan migrate --force
docker compose up -d --no-build
```

Use the same APP_KEY for encrypted existing user data; secure the transfer. Review pending jobs before migration and recreate or drain them as appropriate. Never copy database volume filesystem files between different platforms. Back up database and private app storage regularly.

## Verification

Web health: GET /up. Python health is internal to the Compose network. Local development checks:

```sh
php artisan test
npm run types:check
npm run build
(cd analytics && python3 -m unittest discover -s tests)
```

Tests use SQLite in memory for Laravel feature tests and explicit synthetic values for finance fixtures. PostgreSQL runtime verification and container checks are tracked in the implementation status.

## Optional local preview while Docker is unavailable

Use the already built frontend and Composer dependencies on the development Mac. This mode is only for a local smoke test; target deployment is PostgreSQL with Redis.

```sh
touch database/preview.sqlite
export DB_CONNECTION=sqlite DB_DATABASE="$PWD/database/preview.sqlite"
export CACHE_STORE=database SESSION_DRIVER=database QUEUE_CONNECTION=database
export APP_URL=http://127.0.0.1:8019
php artisan migrate --force
php artisan serve --host=127.0.0.1 --port=8019 --no-reload
```

Do not transfer the preview SQLite file as a PostgreSQL database. If Docker reports invalid signed repository metadata, check Docker Desktop's virtual disk allocation and available capacity before retrying. Preserve other projects' containers and volumes.
