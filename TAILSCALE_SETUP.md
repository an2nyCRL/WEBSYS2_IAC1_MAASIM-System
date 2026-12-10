# MAASIM on Docker Desktop and Tailscale

Use these steps on the Mac hosting MAASIM. MAASIM keeps running with PHP on the Mac. Docker runs its Tailscale connection and a relay. Your existing EC-IPOMS containers have their own configuration.

This guide uses the combined `MAASIM_Docker_Update.zip`. It contains the UI and Brevo update, PHP dependencies, built frontend files, the HTTPS fix, and the Docker connection files. Apply it to an existing MAASIM project. It is not a complete project for an empty folder.

## 1. Apply the update

Keep Docker Desktop open. Stop the MAASIM PHP process with Ctrl+C if it is running. Make a backup copy of your current MAASIM folder, then open the original folder in VS Code and open its terminal. The folder must contain `artisan` and `serve.php`.

With the ZIP in Downloads, run:

```bash
ditto -x -k "$HOME/Downloads/MAASIM_Docker_Update.zip" .
```

The final dot means the current project folder. The update does not contain your actual `.env`, database, uploads, or Git history. Your existing database and Brevo settings are reused. If you applied the recent UI/HTTPS update already, this package includes the same application files plus the Docker connection files.

## 2. Start the app in Terminal A

Run each command separately:

```bash
php artisan config:clear
php artisan package:discover
php artisan view:clear
rm -f public/hot
php serve.php 8000
```

Leave Terminal A running. You can check that the login page loads at http://127.0.0.1:8000. If port 8000 is already occupied, stop the older MAASIM PHP process before starting this one. Do not terminate an unidentified process.

## 3. Start the connection in Terminal B

Open a second VS Code terminal in the same MAASIM folder. Call this Terminal B.

```bash
docker compose -p maasim-tunnel -f compose.tailscale.yml up -d
```

This starts `maasim-remote-tunnel` and `maasim-web-relay` in their own Compose project. Their connection state uses a separate persistent volume. There are no published laptop ports.

Check that Docker can reach the app and that HTTPS links work through the relay:

```bash
php check-tailscale.php
```

Expected output:

```text
MAASIM connection: OK. Docker can reach the app and HTTPS links are correct.
```

If it fails, keep Terminal A running and check that both MAASIM containers are running. Do not continue to public sharing until this check passes.

## 4. Sign in through the Tailscale website

In Terminal B:

```bash
docker exec -it maasim-remote-tunnel tailscale up --hostname=maasim-host --accept-dns=false
```

Open the login link printed in the terminal. Sign in to the same Tailscale account used for EC-IPOMS and approve the new device. The command may wait for you to finish in the browser. Keep it running while you sign in.

No Tailscale Mac app or auth key pasted into the project is needed.

## 5. Get the HTTPS address

In Terminal B:

```bash
docker exec -it maasim-remote-tunnel tailscale serve --bg http://127.0.0.1:9090
```

If an HTTPS enablement link appears, open it and follow the instructions. Rerun the same command if it returned without showing success.

Copy the exact HTTPS URL printed by the command. It will identify the MAASIM node, not EC-IPOMS. This is still a private preview; a browser outside the tailnet may not open it yet. Funnel in step 7 makes the same address public.

## 6. Set the app address

Open the existing MAASIM `.env`. Update these existing entries without adding duplicates:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://PASTE-THE-EXACT-URL-FROM-STEP-5-HERE
SESSION_SECURE_COOKIE=true
```

Replace the entire example APP_URL value with the copied address, without a trailing slash. Keep the existing APP_KEY, database, mail and file storage values.

Return to Terminal A and press Ctrl+C. Run:

```bash
php artisan config:clear
php artisan view:clear
php serve.php 8000
```

Leave Terminal A running. Use the HTTPS address for signing in after this change.

## 7. Make the address public

In Terminal B, run the connection check again after the environment change:

```bash
php check-tailscale.php
```

When it reports OK, run:

```bash
docker exec -it maasim-remote-tunnel tailscale funnel --bg http://127.0.0.1:9090
```

Open any Funnel approval link it provides and approve it. Rerun the same command if it returned without success. Then check:

```bash
docker exec maasim-remote-tunnel tailscale funnel status
```

Look for `Funnel on` and the MAASIM HTTPS URL. Public traffic reaches the Docker relay at port 9090, and the relay forwards it to MAASIM on the Mac at port 8000.

## 8. Test the public URL

Open the new HTTPS URL on a phone using mobile data. Check that you can sign in, navigate, preview/download an asset, and open a new password-reset email link. Recipients use the HTTPS URL and their MAASIM accounts; they do not install Tailscale.

Keep the laptop awake and online, Docker Desktop running, and Terminal A's PHP process running. The browser containing Tailscale's website can be closed. Terminal B can be closed once Funnel is running in the background.

## Starting it again later

Open Docker Desktop, then run this in a terminal inside the same MAASIM project:

```bash
docker compose -p maasim-tunnel -f compose.tailscale.yml up -d
php serve.php 8000
```

The saved Tailscale state keeps the login and background Funnel configuration across ordinary container restarts. Keep its volume. If the public URL stops working, inspect MAASIM's Funnel status and make sure the PHP process is running.

To stop only MAASIM's public sharing:

```bash
docker exec -it maasim-remote-tunnel tailscale funnel --https=443 off
```

To turn it back on:

```bash
docker exec -it maasim-remote-tunnel tailscale funnel --bg http://127.0.0.1:9090
```

## Checks and limits

The Laravel HTTPS change has focused regression coverage. The Docker configuration has been reviewed against official Docker, Tailscale and Caddy documentation. Docker was unavailable in the preparation workspace, so the live Docker Desktop connection is verified by `php check-tailscale.php` on the hosting Mac before public sharing.

The runtime files here are for Docker Desktop's host connection. Native Linux Docker networking differs and needs a separate setup.

No setup rerun, migrations, seeding, key regeneration, Composer install or npm build is required for this bundled update.

References:

- https://tailscale.com/docs/reference/tailscale-cli/funnel
- https://tailscale.com/docs/features/containers/docker/docker-params
- https://caddyserver.com/docs/caddyfile/directives/reverse_proxy
- https://github.com/docker/compose/blob/main/docs/extension.md
