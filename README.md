# Server Site Checker

A local, read-only Laravel dashboard for recording server and application health before and after PHP updates on a Laravel Forge server.

The intended first workflow is:

1. Record a baseline on remote PHP 8.2.27.
2. Apply the Forge PHP patch update outside this application.
3. Record a post-update snapshot on PHP 8.2.35.
4. Compare the snapshots.
5. Optionally install PHP 8.3 alongside 8.2 and run a read-only candidate-runtime snapshot before switching any live site.

## Requirements

- Windows 11 and Laravel Herd
- PHP 8.2 or later
- Composer and Node.js
- An SSH private key accepted by the Forge server
- SQLite

## Herd setup

The project is served by Herd at:

```text
http://server-site-checker.test
```

Install dependencies and prepare the application:

```powershell
composer install
npm install
Copy-Item .env.example .env
php artisan key:generate
```

Set these local application values in `.env`:

```dotenv
APP_NAME="Server Site Checker"
APP_ENV=local
APP_URL=http://server-site-checker.test
APP_TIMEZONE=Africa/Johannesburg
DB_CONNECTION=sqlite
QUEUE_CONNECTION=database
DB_QUEUE_RETRY_AFTER=7200
```

## SQLite setup

Create the SQLite file if it does not exist, then migrate:

```powershell
New-Item -ItemType File -Path database/database.sqlite -Force
php artisan migrate
```

The database stores local users, queue jobs, snapshots and sanitized check results. It never stores the SSH private key.

## Local administrator

Add a unique local password of at least 12 characters to `.env`:

```dotenv
ADMIN_NAME="Your Name"
ADMIN_EMAIL="you@example.com"
ADMIN_PASSWORD="use-a-unique-local-password"
```

Create or update the account:

```powershell
php artisan db:seed
```

The seeder is idempotent for the configured email address. Do not commit `.env`.

## SSH configuration

Configure the Forge server in `.env`:

```dotenv
CHECKER_ENABLED=true
CHECKER_SSH_HOST=
CHECKER_SSH_PORT=22
CHECKER_SSH_USER=forge
CHECKER_SSH_PRIVATE_KEY_PATH="C:/Users/you/.ssh/forge-checker"
CHECKER_REMOTE_PHP=/usr/bin/php8.2
CHECKER_REMOTE_COMPOSER=/usr/local/bin/composer
CHECKER_TIMEOUT=30
CHECKER_OUTPUT_LIMIT_BYTES=65536
CHECKER_RESPONSE_REGRESSION_PERCENT=25
CHECKER_RESPONSE_REGRESSION_MINIMUM_MS=200
```

Use forward slashes in a quoted Windows key path. The key contents and passphrases must never be added to configuration, the database or logs.

The dashboard refuses to queue a snapshot until the host, user, port, readable key path and at least one non-placeholder application are configured. This readiness check does not connect to SSH.

## Applications

Applications are defined in `config/site-checker.php`. Each entry contains:

- Stable ID and display name
- Public URL
- Exact Forge application-root path
- Isolated Forge system user that owns and runs the application
- Deployment branch
- Codebase group
- Expected HTTP statuses
- Enabled flag

Example:

```php
[
    'id' => 'campus-africa-live',
    'name' => 'Campus Africa live',
    'url' => 'https://apply.campusafrica.co.za',
    'path' => '/exact/forge/application/path',
    'system_user' => 'campusafrica',
    'branch' => 'master',
    'codebase_group' => 'campus-africa',
    'expected_http_statuses' => [200, 302],
    'enabled' => true,
],
```

Do not infer a path from a domain or Forge label. Copy or verify the exact Forge application path before enabling the entry. It may be a normal site directory or a symlink when Forge zero-downtime deployments are enabled.

Server-wide checks connect as `CHECKER_SSH_USER`. Application checks open a separate SSH connection as each configured `system_user`, using the same private key, so Laravel runs with the same filesystem access as the isolated Forge site.

## Running the dashboard

Start the application, queue worker and Vite together:

```powershell
composer dev
```

Alternatively, with Herd serving the site, run the required queue separately:

```powershell
php artisan queue:work --queue=takeover,site-checker,default --tries=1
```

The local worker command runs checker and takeover-inventory jobs only. The application never starts or restarts a remote queue worker.

## Baseline and post-update workflow

1. Confirm the dashboard readiness panel is clear.
2. Start a **Baseline** snapshot while the server is on PHP 8.2.27.
3. Keep the local queue worker running until the snapshot completes.
4. Review all failures and preserve the baseline.
5. Apply the PHP 8.2.35 patch through Forge. This happens outside the checker.
6. Start a **Post-update** snapshot.
7. Open **Compare**, with the baseline on the left and post-update snapshot on the right.

## Forge/Xneelo takeover workflow

The **Takeover** workspace is a separate, disabled-by-default workflow for
moving management of the existing Xneelo VPS into an account controlled by the
operator. Its authenticated **How to** page is the operator-facing source of
truth for setup, backup phases, Forge evidence, verification and recovery.

Enable read-only inventory only after reviewing the configured applications:

```dotenv
TAKEOVER_ENABLED=true
```

The inventory uses a fixed command allowlist and records server metadata,
application paths, Git remotes/branches/commits, directory sizes, `.env`
metadata (never contents), and database identity (never credentials).

Secret export, database dumps and bulk file transfer have independent gates
that default to `false`. They are terminal-only operations and are never
started by an HTTP request. A destination can be configured as either:

- `takeover_local`: an external drive or mounted private home-server share;
- `takeover_s3`: private S3-compatible object storage or private MinIO.

The workspace reads destination metadata and reports counts of real environment
files, fresh dumps, Git bundles, storage trees and server archives. Empty
placeholder folders never count as successful backups. Do not place takeover
backups inside the repository, `public`, or another web-accessible directory.
The checker database stores run metadata and hashes, not database dumps,
plaintext `.env` files or the document collection.

The complete server-specific plan and historical ownership discussion remain in
the ignored local `temp` directory. They may contain operating context but must
not contain private keys or pasted credentials.

The authenticated **Backup costs** view compares the existing external drive,
Google Drive, Backblaze B2, Cloudflare R2, DigitalOcean Spaces, Wasabi and AWS
Glacier Deep Archive. Published rates and official links live in
`config/backup-options.php`. ZAR figures are planning estimates; update
`BACKUP_USD_TO_ZAR` locally when exchange rates materially change.
8. Review PHP/extensions, pass-to-fail changes, Composer, HTTP, response times, workers and migrations.

Summaries are deterministic plain text and Markdown. No external AI service is called.

## PHP 8.3 candidate check

The checker does not install or select PHP versions. To preflight PHP 8.3 safely:

1. Install PHP 8.3 alongside PHP 8.2 through Forge without changing site defaults.
2. Set `CHECKER_REMOTE_PHP=/usr/bin/php8.3` locally.
3. Run a **Manual** snapshot.
4. The SSH checks boot Artisan and run Composer platform checks with PHP 8.3, while the live site remains on its existing configured runtime.
5. Compare the candidate snapshot with the stable 8.2.35 snapshot.
6. Restore `CHECKER_REMOTE_PHP=/usr/bin/php8.2` when finished.

The HTTP check continues to observe the live public site, so treat it as availability evidence rather than proof that the site is serving traffic through PHP 8.3.

## What “read-only” means

Remote commands come exclusively from an enum-backed allowlist in application code. Configured paths are validated and POSIX-quoted. There is no remote command input in the UI or request API.

The checker reads:

- Configured and default PHP versions and paths
- Loaded PHP modules
- Disk usage
- Queue process inventory
- Configured application directory and its canonical resolved path
- Laravel version
- Composer platform requirements
- Scheduler listing
- Migration status
- Storage and cache-directory write permissions using `test -w`
- Public URL status, redirects and response time

It stores command exit codes, redacted/truncated output and structured results locally.

## Deliberately prohibited remote commands

The checker never runs:

- `artisan migrate`
- `artisan test`
- `artisan schedule:run`
- `artisan queue:work`
- `artisan queue:restart`
- Artisan optimize or cache-clearing commands
- `composer install` or `composer update`
- npm commands
- sudo commands
- Git commands

## Security controls

- Authentication is required for all dashboard, run and comparison routes.
- Public registration and password reset are not exposed.
- Production-like environments require `CHECKER_ENABLED=true`; local/testing environments are allowed for development.
- Only fixed `CheckKey` enum values can reach SSH command construction.
- Raw output is redacted and byte-limited before persistence.
- Logs contain check identifiers, durations and exit status, not command strings or output.
- A database/cache lock, unique queue job and overlap middleware prevent concurrent runs.
- A failure in one application is recorded while remaining checks continue.

## Tests and frontend assets

```powershell
php artisan test
vendor/bin/pint --test
npm run build
```

Tests fake SSH and HTTP. They must never connect to the Forge server or public applications.

## Troubleshooting

### SSH key permissions or authentication

- Confirm `CHECKER_SSH_PRIVATE_KEY_PATH` points to the private key, not the `.pub` file.
- Confirm the file is readable by the Windows user running Herd/CLI.
- Confirm the corresponding public key is installed for the configured Forge SSH user.
- Confirm the Forge SSH port and public IP/hostname.
- Test the key manually with your normal SSH client before enabling a dashboard run.
- Never paste a private key into logs, the dashboard or an issue report.

### Forge application paths and zero-downtime deployments

- Configure the exact Forge application root shown or used by the site's deployment configuration.
- The checker runs `readlink -f` to record the canonical path. A normal directory resolves to itself; a zero-downtime symlink resolves to its active release.
- Queue matching checks both the configured path and canonical resolved path.
- If the path does not resolve, confirm the Forge deployment completed and the SSH user can traverse every parent directory.
- Git is deliberately not used, avoiding ownership warnings in managed deployment directories.

### Snapshot stays queued

Run the local worker:

```powershell
php artisan queue:work --queue=takeover,site-checker,default --tries=1
```

Do not start another snapshot while one is queued or running.

### One-time root configuration export

Never store the server sudo password in `.env`, Forge, the application database
or a queued job. Root configuration export is an interactive CLI-only operation.

Enable the sensitive-export gate locally, clear cached configuration, and run:

```powershell
php artisan config:clear
php artisan takeover:export-root-config
```

The command asks for confirmation and then prompts for the sudo password without
echoing it. The password is passed only to the remote `sudo` process over SSH and
is discarded when the command exits. The resulting archive and SHA-256 checksum
are written under the configured `TAKEOVER_LOCAL_ROOT/server-config` directory.

The export includes root/application crontabs, service configuration, database
grants and generated server inventory. It deliberately excludes `/etc/shadow`,
SSH private keys, TLS private keys and Forge-hosted control-plane records.

### Configuration cache

After changing `.env` or `config/site-checker.php`, restart the local development process. If configuration was explicitly cached locally, rebuild that local cache before running a snapshot.

## Project status

This repository is intentionally local-only. Do not deploy it to the managed Forge server being inspected unless its security model and access controls are reviewed separately.
