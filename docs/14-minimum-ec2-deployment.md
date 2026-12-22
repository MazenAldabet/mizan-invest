# Minimum EC2 deployment for Mizan Invest

## 1. Recommended configuration

Run the existing Compose stack on one Linux EC2 instance for personal research. This includes Laravel/Apache, a single Laravel queue worker, scheduler, PostgreSQL 18, Redis 7.4, Python analytics and optional private Mailpit. React is built once into static assets. The current calculations use CPU resources and deterministic Python services.

| AWS setting | Selection |
|---|---|
| Region | US East (N. Virginia), `us-east-1` |
| AMI | Official Canonical Ubuntu Server 24.04 LTS, x86-64 |
| Instance | `t3a.medium`, 2 vCPU, 4 GiB RAM |
| Purchase option | On-Demand, Standard CPU credits |
| EBS root disk | 50 GiB encrypted gp3, default 3,000 IOPS and 125 MiB/s |
| Network | Public subnet with Internet Gateway route and automatically assigned public IPv4 |
| Security group | Zero inbound rules; outbound HTTPS and DNS as needed (default outbound during setup) |
| Administration | AWS Systems Manager Session Manager with instance IAM role |
| Web access | Tailscale Serve HTTPS, approved owner devices only |
| Backup | Daily PostgreSQL dump and EBS snapshots, encrypted, with tested restore |
| Availability | Single availability zone with recovery by backup |

4 GiB is the proposed minimum for the full stack, including simultaneous SEC data processing and a browser request. It is an engineering estimate and requires measurement. `t3a.small` (2 GiB) is a trial option with prebuilt images, one worker, small imports and swap; it may need resizing if large SEC responses or asset builds cause memory pressure. Starting with x86-64 matches the home Intel deployment. ARM Graviton is a later cost option after an ARM build and provider smoke test.

```mermaid
flowchart LR
    Owner[Owner browser] -->|Private HTTPS| TS[Tailscale Serve on EC2]
    Admin[AWS Session Manager] --> EC2
    subgraph EC2[One EC2 instance]
        TS --> Web[Laravel + React]
        Worker[Worker + scheduler] --> DB[(PostgreSQL)]
        Web --> DB
        Web --> Redis[(Redis)]
        Worker --> Redis
        Worker --> Python[Python analytics]
        Web --> Mail[Private Mailpit optional]
    end
    Worker -->|HTTPS| Sources[SPUS / SEC / Tiingo]
    DB --> Backup[Encrypted backups and snapshots]
```

## 2. Monthly budget

Illustrative USD On-Demand rates in `us-east-1`, 730 hours/month, before taxes or account discounts.

| Item | `t3a.small` trial | `t3a.medium` recommended |
|---|---:|---:|
| EC2 ($0.0188 or $0.0376/hour) | $13.72 | $27.45 |
| 50 GiB gp3 at $0.08/GiB-month | $4.00 | $4.00 |
| Public IPv4 at $0.005/hour | $3.65 | $3.65 |
| Estimated base | $21.37 | $35.10 |
| Backup allowance (20–60 GB billed snapshots at $0.05/GB-month) | $1–3 | $1–3 |
| Planning total | **$22–25** | **$36–39** |

Allow $40/month initially and configure AWS Budgets notifications at $30 and $40 and forecast notifications at $40. Actual spend can include egress, storage growth, backup copies, optional log collection and provider/API subscriptions. Standard credits limit CPU burst when the credit balance is exhausted. If switched to Unlimited, sustained activity can incur surplus-credit charges. Existing AWS credits/free-tier eligibility should be checked in Billing. Rates can be rechecked in the [AWS calculator](https://calculator.aws/).

AWS references: [T3/T3a prices](https://aws.amazon.com/ec2/instance-types/t3/), [EBS price and snapshot storage](https://aws.amazon.com/ebs/pricing/), [gp3 pricing details](https://docs.aws.amazon.com/prescriptive-guidance/latest/optimize-costs-microsoft-workloads/ebs-migrate-gp2-gp3.html), [public IPv4 rates](https://aws.amazon.com/vpc/pricing/).

Use the existing VPC and the instance's public IPv4 for outbound provider/API access. Tailscale supplies private HTTPS and the stable tailnet hostname. The design requires one instance, one volume and backups, and avoids recurring managed-database, load-balancer and NAT gateway costs.

## 3. Create the EC2 instance

1. Sign into AWS with MFA using a suitably scoped administrator. Open Billing and create the budget above.
2. Create an EC2 IAM role with the AWS-managed `AmazonSSMManagedInstanceCore` policy and EC2 as trusted service. Keep routine administrative IAM access scoped to this instance.
3. In EC2, launch `mizan-invest` with the selections in section 1. Select an existing subnet with a default Internet Gateway route and enable auto-assigned public IPv4. Select a new security group with all inbound rules removed. Under advanced details, choose the instance role, require IMDSv2, and set credit specification Standard. Enable termination protection and encryption for the EBS volume. Use an instance tag such as `Project=MizanInvest` for costs and backups.
4. Wait for instance status checks and Systems Manager managed node registration. Canonical Ubuntu AWS images commonly include SSM Agent; confirm that the agent is online and use the official installation instructions if needed. Connect with EC2 **Connect → Session Manager**. Use `sudo` only for administration, and restrict AWS console access to trusted MFA-protected identities.

Reference: [AWS Session Manager](https://docs.aws.amazon.com/systems-manager/latest/userguide/session-manager.html), [SSM Agent on Ubuntu](https://docs.aws.amazon.com/systems-manager/latest/userguide/agent-install-ubuntu-64.html).

## 4. Prepare Ubuntu and Docker

Connect via Session Manager. Run:

```sh
sudo apt update
sudo apt upgrade -y
sudo apt install -y ca-certificates curl git apache2-utils age unattended-upgrades
sudo systemctl enable --now unattended-upgrades
```

Install Docker Engine, Buildx and the Compose plugin from [Docker's official Ubuntu repository](https://docs.docker.com/engine/install/ubuntu/). Verify the installation and enable startup:

```sh
sudo systemctl enable --now docker
sudo docker version
sudo docker compose version
```

Run project commands from a trusted dedicated deploy account with Docker access. Membership in the docker group is effectively root access. Alternatively continue using `sudo docker` commands. Create 2 GiB swap on the encrypted volume if no swap already exists, as protection against short-lived build/ingestion spikes:

```sh
swapon --show
# Only run the following if there is no existing swap file or partition.
sudo fallocate -l 2G /swapfile
sudo chmod 600 /swapfile
sudo mkswap /swapfile
sudo swapon /swapfile
echo '/swapfile none swap sw 0 0' | sudo tee -a /etc/fstab
```

Set Docker daemon log rotation (`json-file`, `max-size: 10m`, `max-file: 3`) in `/etc/docker/daemon.json`, merging any existing configuration. Validate with `sudo dockerd --validate --config-file /etc/docker/daemon.json`, then restart Docker before deploying. Verify disk space and memory with `df -h`, `free -h` and `swapon --show`.

## 5. Download and configure Mizan Invest

Use a read-only GitHub deploy key for the private repository if needed. Generate the SSH key on the EC2 deploy account, add the public key to the repository's Deploy keys, and verify the GitHub SSH host fingerprint against GitHub's published fingerprints before accepting it. Run from the chosen deploy account:

```sh
mkdir -p ~/apps
cd ~/apps
git clone git@github.com:MazenAldabet/mizan-invest.git
cd mizan-invest
umask 077
cp .env.example .env
chmod 600 .env
```

For a fresh instance, generate unique values using `openssl rand -base64 32` for APP_KEY (prefix `base64:`) and `openssl rand -hex 32` separately for DB_PASSWORD and ANALYTICS_TOKEN. Enter them securely in `.env`. For a database migration from home, preserve the source APP_KEY securely, because existing encrypted application data may depend on it.

Keep the defaults for the container database, Redis and internal analytics names. Set:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_BIND_ADDRESS=127.0.0.1
APP_PORT=8080
APP_URL=https://YOUR-EC2-TAILSCALE-NAME.ts.net
ASSET_URL=https://YOUR-EC2-TAILSCALE-NAME.ts.net
SESSION_SECURE_COOKIE=true
SESSION_ENCRYPT=true
ALLOW_REGISTRATION=true
LOG_LEVEL=warning
MARKET_AUTO_REFRESH=false
MARKET_REFRESH_COHORT_LIMIT=10
RESEARCH_OPERATOR_EMAIL=your-verified-email@example.com
SEC_USER_AGENT="Mizan Invest your-contact@example.com"
TIINGO_API_TOKEN=your-token
```

Replace placeholders with actual values. Configure `TRUSTED_PROXY_IPS` later using the observed direct proxy IP. `ALLOW_REGISTRATION=true` is temporary for creating the first account through the restricted tailnet only. With an existing restored owner account, keep it false. OpenAI API access is optional for the current research pipeline. If choosing external SPUS fund holdings as the screening source, set `SHARIA_POLICY_VERSION=spus-external-v1`; otherwise use the independent qualified review workflow in [data operations](13-data-operations.md).

For email verification, follow [private Mailpit setup](11-mailpit.md) including `COMPOSE_PROFILES=mailpit`, the `.mailpit-auth` file and allowed hostname. For real email delivery configure an authenticated SMTP provider instead. Mailpit captures messages locally and can be opened through private HTTPS on port 8444.

## 6. Deploy and establish private HTTPS

Install Tailscale using the official signed Ubuntu packages from [Tailscale installation](https://tailscale.com/kb/1347/installation). Authenticate the server with your tailnet, use a dedicated hostname (e.g. `mizan-ec2`), set narrow grants for the owner's approved devices and enable MagicDNS and HTTPS certificates.

```sh
sudo tailscale up --hostname=mizan-ec2
sudo tailscale serve --bg --https=443 http://127.0.0.1:8080
sudo tailscale serve status
```

Set APP_URL and ASSET_URL in `.env` to the actual printed HTTPS URL before using browser authentication. If Mailpit is enabled, add the actual hostname to MAILPIT_ALLOWED_HOSTS, then run `sudo tailscale serve --bg --https=8444 http://127.0.0.1:8025`. Keep both destinations loopback-bound and keep the EC2 security group's inbound rules empty. [Tailscale private Docker service](https://tailscale.com/docs/solutions/host-private-server-docker).

Run from the project root (examples assume Docker access):

```sh
docker compose config --quiet
docker compose build web analytics
docker compose up -d postgres redis
docker compose run --rm --no-deps --user www-data web php artisan migrate --force
docker compose up -d --no-build
docker compose ps
curl -fsS http://127.0.0.1:8080/up
```

For a fresh setup, this is the initial empty database migration. When copying an existing database from home, restore it before applying new migrations and starting the application; see section 8.

Request `/up` over actual Tailscale HTTPS from an approved device, then inspect the direct proxy address on EC2:

```sh
docker compose logs --no-log-prefix --tail=40 web | awk '/"GET \/up HTTP/ {print $1}' | tail -1
```

Set `TRUSTED_PROXY_IPS` to the observed direct Docker proxy IP (no wildcard). Recreate the application containers to apply the environment:

```sh
docker compose up -d --no-build --force-recreate --no-deps web worker scheduler
```

Check HTTPS and asset loading, register the owner and verify the new email via private Mailpit. Enable MFA for the owner. Set ALLOW_REGISTRATION=false and recreate those three containers again. Request a fresh verification link if the HTTPS hostname has changed. Test that a device disconnected from the tailnet cannot reach the application or Mailpit.

## 7. Start research and validate minimum sizing

1. Confirm the current SPUS snapshot, live SEC/Tiingo credentials and selected Sharia policy in the portal. Click **Refresh research** and validate the initial ten candidates in **Data operations**.
2. Inspect `docker compose ps`, `docker stats --no-stream`, `free -h`, `df -h`, `docker compose logs --tail=100 worker scheduler` and `docker compose exec --user www-data web php artisan queue:failed`. Verify financial statements, price freshness and evidence dates.
3. After the sample succeeds, set `MARKET_AUTO_REFRESH=true` and `MARKET_REFRESH_COHORT_LIMIT=400`, then recreate web, worker and scheduler. The actual cohort is limited to matched holdings and provider quotas. The first backfill may take hours. Review the **Screener** and **Top Opportunities** when valuations are ready. An empty ranking can be legitimate if valuation evidence is insufficient.
4. Monitor a full backfill and a complete daily schedule. Watch CPU credit balance in CloudWatch and measure RAM, swap, disk, response time and queue backlog. Keep at least 20% free disk. Persistent swap activity, out-of-memory events, low CPU credits or failed jobs indicate a capacity change is required. Consider 2 GiB only after a representative workload shows sustained headroom; resize only after a backup and controlled shutdown. Use `t3a.large` temporarily if 4 GiB cannot build images; prebuild future release images in GitHub Actions if adequate resources are available.
5. Reboot once during a maintenance window and verify Docker, Tailscale, database, worker, scheduler and private HTTPS resume. The Compose services use restart policies.

## 8. Migration, backups and maintenance

If the home database has existing users, valuations or evidence, select a single active host for scheduled ingestion and ownership. Before cutover stop home web, worker and scheduler; take a consistent PostgreSQL dump, encrypted app secrets and private storage archive using the [secure home deployment backup procedure](10-secure-home-deployment.md#8-backups-and-recoverability). Transfer encrypted copies over a trusted private path. On EC2, restore the source database into an empty PostgreSQL volume, restore private files and permissions, preserve the source APP_KEY, update hostname/proxy settings, then migrate and start. Redis sessions and queued jobs can be recreated after cutover, avoiding duplicate provider requests. Verify data counts, owner authentication and a single import before enabling the new scheduler. Keep a recoverable home copy until EC2 validation passes.

Set a nightly encrypted database dump and store a copy independent of the instance, for example a private encrypted S3 bucket with a narrowly scoped instance role and lifecycle retention (7 daily and 4 weekly). Avoid long-lived AWS keys on EC2. Configure daily encrypted EBS snapshots via [Amazon Data Lifecycle Manager](https://docs.aws.amazon.com/ebs/latest/userguide/snapshot-lifecycle.html). Keep seven daily snapshots initially and test restoration in an isolated environment. Record the application revision and configuration needed for recovery. Aim for 24-hour recovery point and four-hour recovery time for personal use. A single instance is a reasonable first hosting model with downtime during host failure or maintenance.

For updates, create a pre-release backup, then use `git pull --ff-only origin main`, build images, migrate and recreate application services as in section 6. Monitor disk, CPU credits, data staleness, failures and AWS costs. Schedule monthly Ubuntu and image patch reviews. See the remaining [application hardening gates](10-secure-home-deployment.md) before expanding beyond the owner. If stopping the instance to save money, EBS and backup storage still incur charges and the research schedule cannot run until it starts again.

## 9. Completion criteria

- EC2 accessible through Session Manager and owner-only tailnet HTTPS; zero security group inbound rules, no public database or mailbox.
- Valid secure cookie and email verification flow; MFA and closed registration verified.
- Ten-stock live import succeeds, then full selected cohort progresses within Tiingo/SEC limits.
- Data refresh and hourly valuations run automatically, and the portal shows dated eligibility and fair-value evidence where supported.
- Successful reboot and isolated backup restoration recorded.
- Costs and resource usage monitored after 24–48 hours of representative scheduled work.

This plan is prepared for a future deployment. EC2 resources have not been provisioned and minimum sizing has not yet been load-tested.
