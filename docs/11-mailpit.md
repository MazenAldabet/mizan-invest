# Private Mailpit inbox

Mizan Invest supports an optional Mailpit container to capture application-generated emails (including verification and password-reset messages) for personal testing. Mailpit provides an inbox visible on the home server and through a separate private Tailscale HTTPS endpoint. It captures email internally; use a real SMTP provider when delivering reports or alerts to an ordinary email address.

## 1. Create the inbox credentials

On the home Mac, in the cloned project directory, create a separate bcrypt-protected login. The command prompts for a password without displaying it.

```sh
cd ~/apps/mizan-invest
umask 077
htpasswd -Bc .mailpit-auth mizan
chmod 600 .mailpit-auth
```

Use a strong, unique password stored in your password manager. If .mailpit-auth already exists, use `htpasswd -B .mailpit-auth mizan` to update the account without replacing other users. If htpasswd is unavailable, use the installed app image to generate a bcrypt password hash interactively or install the appropriate supported utility. Keep this file private; it is excluded from Git and from the application Docker build context. Mailpit's web UI and API use this authentication file. [Mailpit authentication](https://mailpit.axllent.org/docs/configuration/passwords/).

## 2. Configure SMTP and Mailpit

Edit the existing .env, preserving its other settings and secrets. Replace the existing mail values with:

```dotenv
COMPOSE_PROFILES=mailpit
MAILPIT_UI_PORT=8025
MAILPIT_ALLOWED_HOSTS=localhost,127.0.0.1,YOUR-TAILSCALE-HOSTNAME.ts.net

MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=mailpit
MAIL_PORT=1025
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_FROM_ADDRESS=mizan@example.com
MAIL_FROM_NAME="Mizan Invest"
```

The configured SMTP server accepts messages inside the project Docker network. The SMTP port is not published to the host. The inbox web port is published only to 127.0.0.1, and its separate password file is required. Messages are stored in a named volume, with a maximum of 100 messages and seven-day retention.

Start the inbox, then recreate the application containers to pick up the SMTP configuration. No PHP image rebuild is required for this mail configuration change.

```sh
docker compose up -d mailpit
docker compose up -d --force-recreate --no-deps web worker scheduler
docker compose ps
curl -s -o /dev/null -w 'Mailpit HTTP %{http_code}\n' http://127.0.0.1:8025/
```

An unauthenticated request should return HTTP 401. If port 8025 is already used on your Mac, change MAILPIT_UI_PORT to an available loopback port and use that port in the Serve proxy target.

## 3. Enable private access

Use a separate Tailscale Serve HTTPS port (8444), leaving the main Mizan Invest website at its configured HTTPS address. Do not use Tailscale Funnel.

```sh
tailscale serve --bg --https=8444 http://127.0.0.1:8025
tailscale serve status
```

The resulting address has the form `https://YOUR-TAILSCALE-HOSTNAME.ts.net:8444`. If the machine name changes, update MAILPIT_ALLOWED_HOSTS and recreate Mailpit. If tailnet grants restrict ports, grant only your approved identity access to TCP 8444 for the existing server tag (in addition to the existing required application port).

Open the inbox while connected to the tailnet, authenticate with username mizan and the separate password chosen earlier. Test that an unapproved device cannot reach the endpoint and that an unauthenticated HTTPS HTTP request returns 401. SMTP remains restricted to the Docker network. [Tailscale Serve](https://tailscale.com/docs/reference/tailscale-cli/serve), [Mailpit Docker image](https://mailpit.axllent.org/docs/install/docker/).

To remove only the mailbox's remote listener later:

```sh
tailscale serve --https=8444 off
```

## 4. Complete email verification

Log into Mizan Invest through its canonical HTTPS URL and click Resend verification email. Open the newest verification message in the protected Mailpit inbox and click Verify Email Address exactly as delivered. The destination should be the Mizan Invest address, not the mailbox port. If verification fails, ensure the application's APP_URL and trusted proxy settings reflect the actual Mizan Invest URL, then request a fresh link.

You can also run a safe transport check that sends only a synthetic message to the internal Mailpit inbox:

```sh
docker compose exec --user www-data web php artisan tinker --execute='Illuminate\Support\Facades\Mail::raw("Mailpit connection is working.", fn ($message) => $message->to("mailpit-test@example.com")->subject("Mizan Invest test"));'
```

Email verification and password-reset links are sensitive. Do not publish the inbox or share them. Remove messages that are no longer needed, and use the configured retention limit.

## Development verification

Compose configuration validated with and without the Mailpit profile. The official Mailpit v1.35.1 ARM64 binary was checksum-verified and run on loopback with a temporary bcrypt password file. A Laravel SMTP test message was delivered successfully; anonymous inbox API requests returned HTTP 401 and authenticated requests returned HTTP 200 with the message. The Intel Docker deployment must still be verified on the home Mac.
