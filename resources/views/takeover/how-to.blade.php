@extends('layouts.app')

@section('body')
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3 sm:px-6 lg:px-8">
            <div><p class="font-semibold tracking-tight">Server Site Checker</p><p class="text-xs text-slate-500">Takeover operating guide</p></div>
            <nav class="flex items-center gap-4 text-sm font-medium"><a href="{{ route('dashboard') }}" class="text-slate-600 hover:text-slate-950">Overview</a><a href="{{ route('snapshots.index') }}" class="text-slate-600 hover:text-slate-950">Snapshots</a><a href="{{ route('takeover.index') }}" class="text-slate-600 hover:text-slate-950">Takeover</a><a href="{{ route('takeover.how-to') }}" class="text-slate-950">How to</a><a href="{{ route('takeover.backup-options') }}" class="text-slate-600 hover:text-slate-950">Backup costs</a></nav>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:px-8">
        <div class="border-b border-slate-200 pb-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Operator handbook</p>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight">How to run a server takeover backup</h1>
            <p class="mt-2 max-w-3xl text-sm text-slate-600">Use this sequence for the current server and future recovery points. The web UI never accepts sudo passwords or starts sensitive transfers.</p>
        </div>

        <aside class="my-5 border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950">
            <p class="font-semibold">Rules for every phase</p>
            <ul class="mt-2 list-disc space-y-1 pl-5"><li>Never add a sudo password, database password, API token or private-key content to <code>.env</code>.</li><li>Enable only the required phase gate and turn it off afterward.</li><li>Keep the destination connected and treat it as confidential while unencrypted.</li><li>The browser runs only the fixed read-only inventory; protected work stays in the terminal.</li></ul>
        </aside>

        <nav class="mb-6 border border-slate-200 bg-white p-4 text-sm" aria-label="Guide sections">
            <p class="font-semibold">Sections</p>
            <div class="mt-2 flex flex-wrap gap-x-5 gap-y-2"><a class="text-blue-700" href="#setup">Setup</a><a class="text-blue-700" href="#inventory">Inventory</a><a class="text-blue-700" href="#critical">Critical artifacts</a><a class="text-blue-700" href="#databases">Databases</a><a class="text-blue-700" href="#files">Files</a><a class="text-blue-700" href="#root-export">Root export</a><a class="text-blue-700" href="#forge">Forge evidence</a><a class="text-blue-700" href="#verify">Verification</a><a class="text-blue-700" href="#restore">Recovery</a></div>
        </nav>

        <div class="space-y-8">
            <section id="setup" class="scroll-mt-4 border-b border-slate-200 pb-7">
                <h2 class="text-lg font-semibold">1. Setup</h2>
                <p class="mt-2 text-sm text-slate-600">Configure paths and booleans in the local application <code>.env</code>. Store the private-key path, never its contents.</p>
                <pre class="mt-3 overflow-x-auto bg-slate-950 p-4 text-xs text-slate-100">CHECKER_ENABLED=true
CHECKER_SSH_HOST=server-ip-or-hostname
CHECKER_SSH_PORT=22
CHECKER_SSH_USER=forge
CHECKER_SSH_PRIVATE_KEY_PATH="C:/path/to/private/key"
TAKEOVER_ENABLED=true
TAKEOVER_STORAGE_DISK=takeover_local
TAKEOVER_LOCAL_ROOT="E:/Whitehart-Server-Backup/server-name"
TAKEOVER_ALLOW_SECRET_EXPORT=false
TAKEOVER_ALLOW_DATABASE_BACKUP=false
TAKEOVER_ALLOW_FILE_BACKUP=false</pre>
                <p class="mt-3 text-sm">After every change:</p><pre class="mt-2 overflow-x-auto bg-slate-950 p-3 text-xs text-slate-100">php artisan config:clear</pre>
            </section>

            <section id="inventory" class="scroll-mt-4 border-b border-slate-200 pb-7">
                <h2 class="text-lg font-semibold">2. Read-only inventory</h2>
                <ol class="mt-3 list-decimal space-y-2 pl-5 text-sm text-slate-700"><li>Start the worker: <code>php artisan queue:work --queue=takeover,site-checker,default --tries=1 --timeout=3600</code>.</li><li>Open <a href="{{ route('takeover.index') }}" class="text-blue-700">Takeover</a> and run the inventory.</li><li>Review every warning. Inventory stores sanitized metadata; it does not copy data.</li></ol>
            </section>

            <section id="critical" class="scroll-mt-4 border-b border-slate-200 pb-7">
                <h2 class="text-lg font-semibold">3. Critical application artifacts</h2>
                <p class="mt-2 text-sm text-slate-600">Set <code>TAKEOVER_ALLOW_SECRET_EXPORT=true</code>, clear config, run the helper, verify environments/code/scripts, then return the gate to <code>false</code>.</p>
                <pre class="mt-3 overflow-x-auto bg-slate-950 p-3 text-xs text-slate-100">{{ config('takeover.operator_commands.critical') }}</pre>
                <p class="mt-2 text-xs text-slate-500">The helper lives under <code>temp/takeover</code> because it is server-specific operating material and is intentionally ignored by Git.</p>
            </section>

            <section id="databases" class="scroll-mt-4 border-b border-slate-200 pb-7">
                <h2 class="text-lg font-semibold">4. Fresh databases</h2>
                <ol class="mt-3 list-decimal space-y-2 pl-5 text-sm text-slate-700"><li>Set <code>TAKEOVER_ALLOW_DATABASE_BACKUP=true</code> and clear config.</li><li>Run the helper. It reads remote application credentials, streams SQL to the destination and creates SHA-256 files.</li><li>Confirm every expected application has a non-empty completed dump and matching checksum.</li><li>Return the gate to <code>false</code>.</li></ol>
                <pre class="mt-3 overflow-x-auto bg-slate-950 p-3 text-xs text-slate-100">{{ config('takeover.operator_commands.database') }}</pre>
            </section>

            <section id="files" class="scroll-mt-4 border-b border-slate-200 pb-7">
                <h2 class="text-lg font-semibold">5. Persistent files</h2>
                <ol class="mt-3 list-decimal space-y-2 pl-5 text-sm text-slate-700"><li>Set <code>TAKEOVER_ALLOW_FILE_BACKUP=true</code> and clear config.</li><li>Keep the PC awake, network connected and destination attached.</li><li>Run the resumable copy. Re-running skips unchanged files.</li><li>Run a final incremental pass to capture uploads created during the first pass.</li><li>Return the gate to <code>false</code>.</li></ol>
                <pre class="mt-3 overflow-x-auto bg-slate-950 p-3 text-xs text-slate-100">{{ config('takeover.operator_commands.files') }}</pre>
            </section>

            <section id="root-export" class="scroll-mt-4 border-b border-slate-200 pb-7">
                <h2 class="text-lg font-semibold">6. Root-readable server configuration</h2>
                <p class="mt-2 text-sm text-slate-600">The sudo password belongs only in the hidden terminal prompt. It is never stored in <code>.env</code>, the database, queue, logs or command line.</p>
                <ol class="mt-3 list-decimal space-y-2 pl-5 text-sm text-slate-700"><li>Set <code>TAKEOVER_ALLOW_SECRET_EXPORT=true</code> and clear config.</li><li>Run the command, confirm, and type the password. Nothing appears while typing.</li><li>Verify the archive and SHA-256 file under <code>server-config</code>.</li><li>Return the gate to <code>false</code> and clear config again.</li></ol>
                <pre class="mt-3 overflow-x-auto bg-slate-950 p-3 text-xs text-slate-100">{{ config('takeover.operator_commands.root_server') }}</pre>
                <p class="mt-2 text-xs text-slate-500">The archive excludes <code>/etc/shadow</code>, SSH private keys and TLS private keys. Forge-hosted account records still require manual/API evidence.</p>
            </section>

            <section id="forge" class="scroll-mt-4 border-b border-slate-200 pb-7">
                <h2 class="text-lg font-semibold">7. Forge control-plane evidence</h2>
                <p class="mt-2 text-sm text-slate-600">SSH cannot retrieve data stored only by Forge. Save pages as PDF/video/screenshots, and copy commands/configuration as text.</p>
                <ul class="mt-3 grid list-disc gap-2 pl-5 text-sm text-slate-700 md:grid-cols-2"><li>Server identity, PHP versions and limits</li><li>Firewall and network rules</li><li>SSH public keys and assigned users</li><li>Database names and users</li><li>Daemons, workers and integrations</li><li>Scheduler commands and frequencies</li><li>Backup schedule, destination and retention</li><li>Team roles and owner-only restrictions</li><li>Each site's repository and branch</li><li>Complete deployment scripts as text</li><li>Aliases, web root and PHP version</li><li>SSL domains, type and renewal status</li></ul>
                <p class="mt-3 text-sm text-slate-700">Never screenshot passwords, tokens, private keys, recovery codes or environment contents.</p>
            </section>

            <section id="verify" class="scroll-mt-4 border-b border-slate-200 pb-7">
                <h2 class="text-lg font-semibold">8. Verification</h2>
                <ul class="mt-3 list-disc space-y-2 pl-5 text-sm text-slate-700"><li>Every application has an environment, fresh SQL dump, Git bundle and storage tree.</li><li>All checksums match and no <code>.partial</code> files remain.</li><li>The root archive lists successfully and contains cron, systemd and database grants.</li><li>Compare source/destination counts after the final incremental copy.</li><li>Record owner/root/provider limitations rather than silently omitting them.</li></ul>
                @if ($artifacts['available'])<p class="mt-3 text-sm font-medium text-emerald-800">Detected now: {{ $artifacts['applications'] }} applications, {{ $artifacts['fresh_databases'] }} fresh databases, {{ $artifacts['git_bundles'] }} Git bundles and {{ $artifacts['root_server_archives'] }} root archive(s).</p>@endif
            </section>

            <section id="restore" class="scroll-mt-4 pb-7">
                <h2 class="text-lg font-semibold">9. Recovery test and transfer</h2>
                <ol class="mt-3 list-decimal space-y-2 pl-5 text-sm text-slate-700"><li>Restore at least one SQL dump into an isolated database.</li><li>Clone a Git bundle and boot a representative application locally.</li><li>Push repositories to private accounts you control.</li><li>Use Forge's supported ownership transfer; do not reprovision the live server.</li><li>Reconnect integrations and rotate credentials only after validation.</li><li>Keep this backup unchanged as the pre-transfer recovery point.</li></ol>
            </section>
        </div>
    </main>
@endsection
