# Mizan Invest — secure home deployment plan

**Prepared:** 2026-12-20
**Repository:** [MazenAldabet/mizan-invest](https://github.com/MazenAldabet/mizan-invest) (configured Git origin, branch main)
**Target:** 2015 Intel Mac, 16 GB RAM, at home
**Scope:** Personal/private deployment accessible when away from home. The application remains in its initial development stage.

## 1. Architecture decision

Use Tailscale as the private access network, Tailscale Serve as the HTTPS reverse proxy, and Docker Compose to run Mizan Invest on the home machine. The web service publishes only to loopback. Neither a domain purchase nor a router port forward is required. Only approved devices and the owner's identity receive network access, and the Laravel application continues to require its own authentication.

```mermaid
flowchart LR
    U["Your Mac / phone<br/>Tailscale client + browser"] -->|"Encrypted private network + HTTPS"| T["Tailscale Serve<br/>443 within tailnet"]
    subgraph H["Home Intel Mac — dedicated server"]
      T -->|"HTTP loopback 127.0.0.1:8080"| W["Laravel + React<br/>Docker web"]
      W --> P[("PostgreSQL")]
      W --> R[("Redis")]
      R --> Q["Laravel workers and scheduler"]
      Q --> P
      Q --> A["Python analytics"]
      P --> B["Encrypted backup<br/>off-device copy"]
    end
    Q -->|"Outbound HTTPS only"| E["SEC / Tiingo / OpenAI"]
    G["GitHub private repository"] -->|"Read-only deploy key"| H
```

### Host selection

The exact Mac model, macOS version and storage still need confirmation. Current Docker Desktop supports the latest three major macOS releases. Current Tailscale on macOS requires at least Ventura. Older releases lacking security maintenance are unsuitable for a sensitive, remotely accessible server. Consult the [Apple security releases](https://support.apple.com/en-us/100100), [Docker Desktop macOS requirements](https://docs.docker.com/desktop/setup/install/mac-install/) and [Tailscale macOS variants](https://tailscale.com/docs/concepts/macos-variants).

| Option | When to use | Recommendation |
|---|---|---|
| Current supported macOS + Docker Desktop + Tailscale | Only if exact host model/OS receives current security fixes and both runtimes support it | Simplest supported setup |
| macOS + Ubuntu 24.04 LTS AMD64 virtual machine + Docker Engine + Tailscale running inside VM | Compatible maintained hypervisor available; owner wants to preserve macOS | Recommended route for a typical 2015 Mac, after verifying the host's support and security posture |
| Ubuntu LTS installed natively on the Mac | Owner agrees to a separate disk/OS installation and compatibility check | Stronger long-term option if the host macOS is unsupported; no disk changes without owner agreement |
| A supported replacement device | No secure host or maintained hypervisor available | Appropriate for the long-term remote server |

A Linux VM enables an updated guest OS, but a compromised or unpatched host can still compromise the guest. Where macOS cannot receive security fixes, treat the VM as a limited private transition environment with host exposure minimized, and prefer moving the persistent service to a maintained Linux host for regular remote use. Use NAT/shared networking for the VM, with no host-to-guest port forwarding. Install Tailscale in the guest so the host does not need Tailscale. Avoid unsupported virtualization software. No host reinstall is assumed in this plan.

### Capacity and hosting cost

Start with 4 vCPUs if supported by the physical processor, 8 GB RAM and 100 GB allocated VM disk (minimum 60 GB for a small pilot). Leave enough resources for macOS and keep VM storage above 20% free. If using Docker Desktop directly, allocate about 8 GB memory and set a disk limit with adequate headroom. Start with 50–100 SEC issuer candidates and scheduled EOD jobs when implemented. Never prune unrelated Docker volumes to recover storage.

Tailscale offers a free personal plan ([pricing](https://tailscale.com/pricing)). There is no AWS charge and no domain purchase for this private setup; actual costs include electricity, any AI usage, permitted financial data licensing and optional off-device backup storage.

## 2. Preflight on the home Mac

Run locally before choosing a host path:

```sh
sw_vers
sysctl -n hw.model
sysctl -n hw.memsize
sysctl -n hw.ncpu
sysctl -n kern.hv_support
df -h /
```

If macOS Docker is already installed, also verify its current supported version and actual engine capacity with:

```sh
docker version
docker compose version
docker system df
docker run --rm alpine df -h /
```

Confirm the macOS security-release status, hypervisor availability, disk health, free capacity and network connection. Record the model identifier and OS version; no serial number or account credential is needed.

- Enable native full-disk encryption (FileVault on macOS; encrypted disk/VM storage where practical), store the recovery key securely outside the host and verify recovery.
- Use Ethernet if possible. Enable the macOS firewall. Disable unused sharing, remote login, AirDrop, guest accounts and unnecessary user services.
- Use a dedicated deployment account, strong login password, screen lock and account MFA where available. Do not enable automatic macOS login to bypass disk encryption.
- Prevent system sleep while plugged in and configure restart after power failure if hardware supports it. Confirm display sleep does not suspend services. A laptop battery/UPS and stable power are beneficial.
- FileVault and encrypted VM disks may require local unlock after a full power cycle; explicitly test recovery and accept that unattended boot may require intervention.

**Exit gate:** Confirm supported runtime, disk space, network, console access and safe host strategy. If a maintained macOS runtime is unavailable, use a supported Ubuntu environment before remote deployment.

## 3. Provision the Linux guest (if selected)

Create a 64-bit Ubuntu Server 24.04 LTS virtual machine using a compatible maintained hypervisor. Select hardware-assisted Intel virtualization rather than CPU emulation. Start with NAT/shared network, no bridged access, no host folder sharing for application secrets, and no VM inbound port-forward rule. Take an initial clean snapshot after installation and updates.

Ubuntu guest commands:

```sh
sudo apt update
sudo apt upgrade
sudo apt install git curl ca-certificates openssl age ufw unattended-upgrades
sudo dpkg-reconfigure unattended-upgrades
```

Install Docker Engine and Compose plugin from Docker's signed repository following the [official Ubuntu instructions](https://docs.docker.com/engine/install/ubuntu/). Use Docker Engine 28+ (current maintained patch release), since older releases have an isolation issue with published loopback ports ([Docker port publishing](https://docs.docker.com/engine/network/port-publishing/)). Verify the engine and architecture:

```sh
sudo systemctl enable --now docker
sudo docker version
sudo docker compose version
uname -m
```

For all Linux commands below, either invoke Docker using sudo or use a dedicated deployment account with Docker access. Docker's privileged socket grants root-equivalent authority; restrict it to the owner and never expose the socket via TCP or mount it into app containers. If the project is operated with sudo, run Compose from the project directory and retain environment file ownership and permissions.

If a supported macOS host path is selected, install current supported Docker Desktop from the vendor, enable start on login and verify engine capacity. Keep host admin services disabled. The remaining application and Tailscale steps are the same except the Linux package, guest firewall and systemd instructions.

## 4. GitHub deployment identity and source

Keep the Mizan Invest GitHub repository private if it contains private project work. Enable MFA or a passkey for GitHub, use branch protection/rules where available and retain a trusted recovery method. On the home server create a separate read-only SSH deploy key restricted to this repository. See [GitHub deploy keys](https://docs.github.com/en/authentication/connecting-to-github-with-ssh/managing-deploy-keys).

```sh
umask 077
mkdir -p ~/.ssh ~/apps
chmod 700 ~/.ssh ~/apps
ssh-keygen -t ed25519 -f ~/.ssh/mizan_deploy -C "mizan-home-readonly"
```

Use a suitable passphrase for interactive deployments. Add only the contents of mizan_deploy.pub in GitHub → repository Settings → Deploy keys; leave write access disabled. Keep the private key on the home server, restrict it to the deployment account and verify GitHub's published SSH host key fingerprint when first connecting ([GitHub fingerprints](https://docs.github.com/en/authentication/keeping-your-account-and-data-secure/githubs-ssh-key-fingerprints)).

```sh
GIT_SSH_COMMAND="ssh -i $HOME/.ssh/mizan_deploy -o IdentitiesOnly=yes" \
  git clone git@github.com:MazenAldabet/mizan-invest.git ~/apps/mizan-invest
cd ~/apps/mizan-invest
git config core.sshCommand "ssh -i $HOME/.ssh/mizan_deploy -o IdentitiesOnly=yes"
git status --short
git log -1 --oneline
```

Use a read-only deploy key even when deployment is manual. No GitHub password, personal access token, API token, database dump or .env file should enter Git history. The current source already includes .gitignore entries for .env and private runtime files; verify these before every push. Prefer GitHub CI builds/tests and explicitly reviewed commits for home deployment. Avoid a self-hosted GitHub Actions runner on this home server for the initial personal setup.

## 5. Private remote access using Tailscale

1. Create or use a personal Tailscale tailnet with an identity provider protected by MFA/passkeys. Install Tailscale on the M1 Max Mac and the phone/laptop you use remotely.
2. Install Tailscale on the Linux guest using the signed packages appropriate to Ubuntu 24.04 ([Tailscale stable packages](https://dl.tailscale.com/stable/)). For a supported macOS host, install the official standalone Tailscale app and grant its required network integration. Use supported current versions on all devices.
3. On the server CLI:

```sh
sudo tailscale up
tailscale status
tailscale ip -4
```

Complete the authentication locally. Rename the server to mizan-home in the Tailscale admin console. Enable MagicDNS and HTTPS certificates, then enable device approval and approve only your own devices. Revoke lost devices promptly. Maintain key rotation/expiry and local console recovery; if you later use a tagged unattended server with a different expiration policy, document and test its recovery.

Documentation: [Linux installation](https://tailscale.com/docs/install/linux), [device approval](https://tailscale.com/docs/features/access-control/device-management/device-approval), [identity and MFA](https://tailscale.com/docs/integrations/identity).

4. Restrict the tailnet access policy. In a dedicated personal tailnet, this is a minimal illustrative policy. Substitute the real sign-in identity for the example address, and assign tag:mizan-server only to the home server in the admin console.

```json
{
  "tagOwners": {
    "tag:mizan-server": ["autogroup:admin"]
  },
  "grants": [
    {
      "src": ["owner@example.com"],
      "dst": ["tag:mizan-server"],
      "ip": ["tcp:443"]
    }
  ]
}
```

If you already have a shared or configured tailnet, merge the specific grant carefully and review every existing broad grant/ACL that also targets this server. Tailscale grants add permissions; a narrow grant cannot cancel an existing allow-all rule. Use the access-policy editor to test both allowed and blocked identities before saving, and preserve access to other required devices. Do not add the whole internet, a wildcard source, or unapproved users/share links. Ordinary browsers work only when the accessing device is connected to your tailnet. [Tailscale grants](https://tailscale.com/docs/features/access-control/grants/grants-explained).

5. On Linux with local console access, configure host firewall defaults (confirm any existing remote admin requirements before applying):

```sh
sudo ufw default deny incoming
sudo ufw default allow outgoing
sudo ufw enable
sudo ufw status verbose
```

Tailscale configures its own traffic filtering and can accept tailnet traffic ahead of UFW, so enforce identity authorization with tailnet grants and keep Docker bind addresses restricted. Docker published ports may also bypass host UFW rules; inspect actual published mappings. Do not enable any inbound router forwarding, UPnP-generated mappings, public SSH, public HTTP, Tailscale Funnel, exit-node advertising or subnet routing for this deployment.

6. Once the web container is healthy on loopback and application proxy hardening in section 7 is ready:

```sh
# Linux (use the supported CLI invocation on macOS):
sudo tailscale serve --bg --https=443 http://127.0.0.1:8080
tailscale serve status
```

Serve provisions a TLS certificate and returns the actual URL, similar to https://mizan-home.your-tailnet.ts.net/. Record it as APP_URL in the application's .env. HTTPS certificates and names may appear in public certificate transparency logs; choose a hostname that contains no sensitive info. The endpoint itself remains tailnet-only. [Tailscale Serve CLI](https://tailscale.com/docs/reference/tailscale-cli/serve), [private Serve](https://tailscale.com/docs/use-cases/application-testing/share-local-dev-server-with-team).

**Remote administration:** For the first milestone, use the server's local console for setup/upgrades. Add remote shell access only if needed. On Linux, Tailscale SSH can use a narrowly scoped port-22 grant and identity-aware SSH policy for the dedicated admin account; verify both before enabling it. On macOS, use OpenSSH with authorized keys, restricted accounts and a firewall policy, and test that LAN/WAN cannot connect before turning it on. Never forward port 22 on the router. Recovery requires local console access if the VPN or host is unavailable.

## 6. Configure and run Mizan Invest

Clone the current reviewed commit, then create the secrets file locally. Use a trusted editor under the deployment account; do not provide secret values in chat or GitHub.

```sh
cd ~/apps/mizan-invest
umask 077
cp .env.example .env
chmod 600 .env
openssl rand -base64 32   # independent value, APP_KEY=base64:<value>
openssl rand -hex 32      # independent DB_PASSWORD
openssl rand -hex 32      # independent ANALYTICS_TOKEN
```

Set the key values in .env, using newly generated secrets rather than values from another machine for a fresh install:

| Variable | Intended home value |
|---|---|
| APP_ENV | production |
| APP_DEBUG | false |
| APP_URL / ASSET_URL | actual HTTPS URL printed by Tailscale Serve |
| TRUSTED_PROXY_IPS | exact direct proxy IP observed in Apache logs; never a wildcard |
| ALLOW_REGISTRATION | false after you have created your owner account |
| APP_BIND_ADDRESS | 127.0.0.1 |
| APP_PORT | 8080 |
| APP_KEY | base64: + generated secret, kept in encrypted backups |
| DB_CONNECTION / DB_HOST / DB_PORT | pgsql / postgres / 5432 |
| DB_DATABASE / DB_USERNAME | investment_intelligence / investment (initial Compose defaults; restrict runtime role per next section) |
| DB_PASSWORD | unique strong secret |
| CACHE_STORE / QUEUE_CONNECTION / SESSION_DRIVER | redis / redis / redis |
| SESSION_SECURE_COOKIE | true |
| SESSION_ENCRYPT | true |
| SESSION_SAME_SITE | lax |
| SESSION_DOMAIN | leave null so cookies remain host-bound |
| LOG_LEVEL | warning; use debug only temporarily on isolated dev |
| TIINGO_API_TOKEN | owner-provided key, permitted personal use |
| SEC_USER_AGENT | application name and dedicated contact email |
| OPENAI_API_KEY | project-specific API credential if needed |
| ANALYTICS_TOKEN | unique high-entropy shared internal credential |
| ANALYTICS_URL | http://analytics:8001 |
| SHARIA_POLICY_VERSION | leave blank until a qualified, approved methodology exists |
| MAIL_MAILER | configure a trusted authenticated email provider for verification, using TLS; log mailer is confined to first isolated local setup |

The application currently requires verified email and supports TOTP two-factor authentication/passkeys. The secure remote configuration is incomplete until the changes in section 7 are implemented and validated. For local setup only, use APP_URL=http://localhost:8080, keep the reverse proxy disabled and use the log mailer to complete the first account; switch to HTTPS config before external review. Avoid enabling debugging remotely.

Build and initialize the project:

```sh
docker compose config --quiet
docker compose up -d postgres redis
docker compose build web analytics
docker compose run --rm --no-deps --user www-data web php artisan migrate --force
docker compose up -d --no-build
docker compose ps
curl -fsS http://127.0.0.1:8080/up
```

A web/worker/scheduler image is built from locked Composer and npm dependencies for the native Intel Linux architecture. The prior development Mac's Docker build was blocked by a full Docker virtual disk; a successful home build is an explicit test gate. Verify PostgreSQL and Redis health, Python health, app page load, local registration and database migrations. Do not import all US equities; start with the approved trial cohort only. Eligibility remains empty until reviewed.

The source deployment should contain only code and lock files. Preserve the DB named volume across releases. Use `docker compose down` without volume flags for stopping; never issue `down -v`, prune or destructive cleanup as a routine deployment step.

## 7. Application and container hardening tasks

These are required configuration/implementation tasks before the secure remote-access milestone is marked complete. They are deliberately identified against the current repository.

| ID | Project area | Required change and validation |
|---|---|---|
| H1 | bootstrap/app.php, config | Correctly trust the HTTPS reverse proxy using Laravel's trusted-proxy middleware. Establish the direct REMOTE_ADDR observed inside the Docker container and trust only the controlled proxy/gateway address or narrowly scoped network; accept necessary forwarded proto/host/port headers only. Validate generated HTTPS URLs, CSRF and session cookies. Reject untrusted forwarded headers. Do not use unconditional wildcard trusted proxies. Restrict accepted Host to the actual Serve hostname and local health checker. [Laravel proxy guidance](https://laravel.com/docs/13.x/requests) |
| H2 | config/fortify.php, registration UI/actions | Add closed-registration setting with default disabled for private deployment after onboarding. First create the owner over a trusted setup session or owner-only provisioning command; enable and verify 2FA, save recovery codes offline. Enforce registration setting server-side and hide registration navigation. Test login, verification, password reset and blocked new registrations. |
| H3 | config/session.php and middleware | Secure encrypted, host-bound session cookies, HttpOnly and SameSite=Lax, enforce HTTPS origin and short idle timeout; preserve normal Inertia XSRF requirements. CSRF, login throttling and account session revocation tests. Add restrictive security headers (frame-ancestors/self as applicable, nosniff, referrer policy, HSTS on confirmed HTTPS; stage CSP and adjust allowed asset sources before enforcement). |
| H4 | compose.yaml / Dockerfile | Separate internal database/cache/analytics networks and application egress; analytics no outbound internet by default, web/worker only required external providers. No database, Redis, analytics or Docker socket host publication. No privileged containers, no writable host root mount, no host hidden credential directory mounts. Apply no-new-privileges and least-privileged users/capabilities validated for Apache. Configure memory/PID limits and log rotation so old logs cannot fill disk. Add web/worker health monitoring. Pin compatible multi-arch software and scan dependencies/images; update supported base versions regularly. |
| H5 | PostgreSQL and Redis configuration | Separate PostgreSQL runtime non-superuser account from migration/backup identity. Current Compose POSTGRES_USER initializes a superuser; create scoped roles before final access, verify web cannot create databases/roles and preserve migration access through a separate command. Require Redis authentication and avoid anonymous connections; scope network access to application services. |
| H6 | .env.example, compose secrets, build context | Scope credentials to services that need them, as current app services share .env; API keys generated per project with quota/cost caps and rotated on compromise. Ensure Docker build context never contains .env, private artifacts or dumps. Store secrets in restricted local files/secret manager; exclude from logging and image layers. Treat Docker inspect access as administrative. |
| H7 | GitHub CI / operational scripts | Protect the default branch, review approved commits, verify green PHP/TypeScript/Python tests, dependency and container scans before deploying, record commit and image ID. No root-level internet runner or arbitrary remote command webhook. |
| H8 | tests/Feature and deployment smoke checks | Ensure auth required on every research/user-data endpoint, tenant isolation, no public registration, no data leaks through errors/cache/exports. Preserve the mandatory approved Sharia gate. The implementation is early-stage, so keep access on the personal tailnet until these controls pass. |

Suggested sequence: H1–H3 → H4–H6 → H7–H8. Prepare these as a dedicated implementation milestone with code review and tests on the development Mac before the home deployment. Do not assume APP_URL alone solves a reverse proxy TLS mismatch.

### HTTPS proxy and signed verification links

The initial hardening update includes explicit trusted proxy IPs, secure response headers and closed-registration support. Verify the actual proxy address from a request through your Tailscale HTTPS hostname, not the client device's tailnet IP:

```sh
curl -fsS -o /dev/null https://YOUR-ACTUAL-TAILSCALE-HOSTNAME/up
docker compose logs --no-log-prefix --tail=40 web | awk '/"GET \/up HTTP/ {print $1}' | tail -1
```

Set TRUSTED_PROXY_IPS to the exact observed IP in .env, APP_URL and ASSET_URL to the real HTTPS hostname, SESSION_SECURE_COOKIE=true, SESSION_ENCRYPT=true, and ALLOW_REGISTRATION=false after the owner's account is created. Rebuild the web image and recreate web, worker and scheduler containers so the code and environment change take effect. Request a new verification email while signed in through HTTPS; older HTTP or previously expired verification links cannot be reused. Do not alter a signed verification URL. The remaining H4–H8 deployment gates still require implementation and verification.

## 8. Backups and recoverability

Target RPO: 24 hours; target RTO: four hours for the personal research database when physical console access is available. Backups must survive failure or theft of the home machine. Schedule one daily encrypted database backup, plus application private storage and configuration backups when changed. Retain 7 daily and 4 weekly backups initially, with at least one encrypted copy off-device (existing encrypted external disk or reputable cloud storage). Review licensed market data retention rights.

Use an independent age encryption keypair generated on a trusted device, store the private key offline/password-manager secured, and copy only the public encryption recipient to the server. Keep the Git commit and schema/application version with each backup. During a maintenance window quiesce writers and capture PostgreSQL, private storage and encrypted config. Example Linux/macOS shell recipe after installing age:

```sh
cd ~/apps/mizan-invest
set -e
set -o pipefail
umask 077
backup_dir="$HOME/mizan-backups"
stamp="$(date -u +%Y%m%dT%H%M%SZ)"
mkdir -p "$backup_dir"
chmod 700 "$backup_dir"

# Use your independent age public encryption recipient (not its private key).
recipient="age1REPLACE_WITH_YOUR_VALID_PUBLIC_RECIPIENT"
docker compose exec -T postgres pg_dump -U investment -d investment_intelligence -Fc \
  | age -r "$recipient" -o "$backup_dir/database-$stamp.dump.age"
age -r "$recipient" -o "$backup_dir/environment-$stamp.env.age" .env
docker compose run --rm --no-deps --user www-data web \
  tar -czf - -C /var/www/html/storage/app . \
  | age -r "$recipient" -o "$backup_dir/private-storage-$stamp.tar.gz.age"
git rev-parse HEAD > "$backup_dir/commit-$stamp.txt"
```

The initial Compose database account is investment; adjust backup identity when separated under H5. The recipe is an example for manual execution, not an installed scheduled job. Stop web, worker and scheduler before the combined application snapshot if consistency of files and DB matters, then restart them promptly even if backup fails. A database dump is transactionally consistent while running. Copy encrypted artifacts to an independent destination; verify backup job timestamps, file sizes and restore rather than relying on success alone. Do not include plaintext dumps in Git or cloud storage.

For recovery, use a separate empty instance of PostgreSQL with a matching major version. Decrypt the dump on the trusted recovery machine, check the archive list, restore into the temporary isolated DB with pg_restore --exit-on-error and validate counts, login, portfolio and data integrity. Restore encrypted .env with the same original APP_KEY and private storage for legitimate recovered users. Run required migrations only after validating compatibility, rotate external API credentials if the old host was compromised, and recreate caches/queues based on known jobs rather than reviving stale sessions. Test a full restore before relying on this deployment, then quarterly.

## 9. Deployment updates and rollback

Use GitHub as the source of truth. The server must pull only reviewed commits with passing CI checks.

```sh
cd ~/apps/mizan-invest
git status --short
git fetch --prune origin
git log -1 --oneline origin/main
```

If there are local tracked changes, inspect and preserve them before updating. Record the current commit and image ID, create an encrypted pre-release backup, and retain the current application image with a release-specific tag. Deploy the reviewed commit through a fast-forward:

```sh
git merge --ff-only origin/main
docker compose config --quiet
docker compose build web analytics
# For migrations, stop writes during the database change:
docker compose stop web worker scheduler
docker compose run --rm --no-deps --user www-data web php artisan migrate --force
docker compose up -d --no-build
docker compose ps
curl -fsS http://127.0.0.1:8080/up
```

After each update verify HTTPS, authentication, screener eligibility, container health and a sample provider import. If failure is code-only and schema-compatible, return to the recorded known-good commit/image and redeploy; if schema changes are incompatible, restore the pre-release backup into a fresh database following recovery review. Don't blindly run destructive migrations or overwrite the sole database. Stop Tailscale Serve while addressing a security incident—use `tailscale serve reset` on this dedicated server only after reviewing its configuration—and rotate affected credentials.

## 10. Acceptance checklist: remote, secure and operational

| Check | Expected result |
|---|---|
| Docker builds on Intel AMD64 | Application, PostgreSQL, Redis and Python services healthy; no x86/ARM binary mismatch |
| Host listener / Compose ports | Only 127.0.0.1:8080 mapped; no public DB, Redis or analytics ports; supported Docker release |
| Home LAN device without Tailscale | Cannot open the application directly on host/guest LAN IP:8080 |
| Phone using mobile data, Tailscale off | Tailnet HTTPS URL unreachable |
| Same approved phone, Tailscale on | Valid HTTPS URL opens; login and MFA required |
| Unapproved device / identity | Cannot reach server over tailnet |
| Browser developer tools | HTTPS throughout, Secure/HttpOnly session cookie, no mixed content, no debug output |
| Direct route, registration and authorization | Guest redirects to login; new signups denied; screener retains Sharia policy gate; wrong user cannot read private workspace records |
| Firewall / router | No forwarding rules for this project; no public SSH or other app ports |
| Reboot test | Docker/VM, Tailscale and app resume after supported host startup/unlock; maintenance and recovery procedure works |
| Backup | Encrypted backup present off-device; restore verified in isolated environment |
| Operations | Daily checks for disk, memory, job queues, data freshness, provider quotas, API costs and failed logins; alerts or periodic review |

For LAN checks, use a device not connected to Tailscale; inspect the guest's `sudo ss -lntp` or Mac's `lsof -nP -iTCP -sTCP:LISTEN` along with Compose port mappings. For Tailscale access, test from cellular data rather than relying on Wi-Fi only. Record expected results without copying tokens or session cookies.

## 11. Delivery order

| Stage | Approximate effort | Deliverable |
|---|---:|---|
| 1. Host preflight and OS/VM selection | 30–60 minutes | Supported host path and resource verification |
| 2. Git SSH identity and local runtime | 1–2 hours | Source checkout, Docker Engine/Compose, first local app |
| 3. Private-deployment hardening code | 1–2 focused development days | H1–H8 accepted on development machine |
| 4. Tailscale private HTTPS and owner access | 30–60 minutes | Approved-device-only portal, verified login with MFA |
| 5. Backups, update and restart drill | 1–2 hours | Isolated restore and remote access acceptance evidence |

Actual timing depends on installed macOS, VM software compatibility, disk speed and package downloads. All setup commands are proposed for the home machine and have not been executed there. The initial development environment tests do not constitute a deployed, hardened service.
