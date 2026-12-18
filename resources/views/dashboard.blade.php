@extends('layouts.app')

@php
    use App\Enums\CheckerRunProfile;
    use App\Enums\CheckerRunType;
    use App\Enums\CheckKey;
    $formatBytes = static function (?int $bytes): string {
        if ($bytes === null) return 'Not checked';
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $power = $bytes > 0 ? min((int) floor(log($bytes, 1024)), count($units) - 1) : 0;
        return number_format($bytes / (1024 ** $power), $power >= 3 ? 1 : 0).' '.$units[$power];
    };
    $formatUptime = static function (?int $seconds): string {
        if ($seconds === null) return 'Not checked';
        $days = intdiv($seconds, 86400);
        $hours = intdiv($seconds % 86400, 3600);
        return $days > 0 ? "{$days}d {$hours}h" : "{$hours}h";
    };
    $memory = $resources->get(CheckKey::MemoryUsage->value);
    $cpu = $resources->get(CheckKey::CpuInfo->value);
    $disk = $resources->get(CheckKey::DiskUsage->value);
    $uptime = $resources->get(CheckKey::Uptime->value);
    $os = $resources->get(CheckKey::OperatingSystem->value);
    $kernel = $resources->get(CheckKey::KernelVersion->value);
    $updates = $resources->get(CheckKey::PendingUpdates->value);
    $devices = $resources->get(CheckKey::BlockDevices->value);
@endphp

@section('body')
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-[90rem] flex-col gap-3 px-4 py-3 sm:px-6 md:flex-row md:items-center md:justify-between lg:px-8">
            <div><p class="font-semibold tracking-tight">Server Site Checker</p><p class="text-xs text-slate-500">On-demand operations console</p></div>
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                <nav class="flex flex-wrap items-center gap-4 text-sm font-medium"><a href="{{ route('dashboard') }}" class="text-slate-950">Overview</a><a href="{{ route('snapshots.index') }}" class="text-slate-600 hover:text-slate-950">Snapshots</a><a href="{{ route('comparisons.index') }}" class="text-slate-600 hover:text-slate-950">Compare</a><a href="{{ route('takeover.index') }}" class="text-slate-600 hover:text-slate-950">Takeover</a></nav>
                <span class="hidden text-sm text-slate-500 lg:inline">{{ auth()->user()->email }}</span>
                <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="text-sm font-medium text-slate-600 hover:text-slate-950">Sign out</button></form>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-[90rem] px-4 py-6 sm:px-6 lg:px-8">
        @if (session('status'))<div class="mb-5 border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-900" role="status">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="mb-5 border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900" role="alert">{{ $errors->first() }}</div>@endif

        <div class="flex flex-col justify-between gap-4 border-b border-slate-200 pb-5 md:flex-row md:items-end">
            <div><p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Operations</p><h1 class="mt-1 text-2xl font-semibold tracking-tight">Server overview</h1><p class="mt-1 max-w-3xl text-sm text-slate-600">Saved results load instantly. Data changes only when you choose a refresh; this page does not continuously query the production server.</p></div>
            <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">Server
                <select class="mt-1 block min-w-56 border border-slate-300 bg-white px-3 py-2 text-sm font-medium normal-case tracking-normal" disabled>
                    <option>{{ $server['name'] ?? 'Primary server' }}</option>
                </select>
                <span class="mt-1 block text-[11px] font-normal normal-case tracking-normal text-slate-400">One server configured</span>
            </label>
        </div>

        @if (! $readiness->ready())
            <section class="border-b border-amber-200 bg-amber-50 px-4 py-4 text-sm text-amber-950"><h2 class="font-semibold">Configuration required before refreshing</h2><ul class="mt-2 list-disc space-y-1 pl-5">@foreach ($readiness->issues as $issue)<li>{{ $issue }}</li>@endforeach</ul></section>
        @endif

        <details class="mt-4 border border-slate-200 bg-white p-4 text-sm" @if (collect($readiness->issues)->contains(fn ($issue) => str_contains($issue, 'private-key'))) open @endif>
            <summary class="cursor-pointer font-semibold">Set up the checker SSH key</summary>
            <ol class="mt-3 list-decimal space-y-2 pl-5 text-slate-700">
                <li>On the checker host, open a terminal as the site user and enter the active app directory containing <code>artisan</code>. For a release-based deployment, use <code>current</code>. Run <code>php artisan checker:ssh-key</code> to create a dedicated key in the site user’s home directory or show its existing public key.</li>
                <li>Copy the <code>ssh-ed25519</code> public key line to the monitored server. In Forge, add it under that server’s SSH keys and assign it to the account in <code>CHECKER_SSH_USER</code> and the isolated site users used by site and backup checks.</li>
                <li>Set <code>CHECKER_SSH_PRIVATE_KEY_PATH</code> in the environment file shared across releases. If the web process restricts access to the site’s private directory, copy the key into a private folder under <code>deploy/shared</code>, set file permissions to <code>600</code>, and use that absolute path. Both the web process and queue worker need read access.</li>
                <li>Run <code>php artisan config:clear</code> (or rebuild the config cache if your deployment uses one). Restart the checker’s queue worker so it loads the new settings, then refresh this page and try a check.</li>
            </ol>
        </details>

        <details class="mt-4 border border-slate-200 bg-white p-4 text-sm" open>
            <summary class="cursor-pointer font-semibold">Troubleshoot SSH and the queue</summary>
            <p class="mt-2">Queue connection <code>{{ config('queue.default') }}</code>. Refresh jobs use <code>site-checker</code>.</p>
            @if ($latestRun)
                <p class="mt-2"><a class="text-blue-700 underline" href="{{ route('snapshots.index', ['snapshot' => $latestRun->id]) }}">Latest run #{{ $latestRun->id }}</a> · {{ ucfirst($latestRun->status->value) }} · {{ $latestRun->completed_checks }} of {{ $latestRun->total_checks }} checks.</p>
            @endif
            <form method="POST" action="{{ route('checker.diagnostics.store') }}" data-checker-diagnostics class="mt-3">
                @csrf
                <button type="submit" class="border border-slate-300 px-3 py-2 font-semibold hover:bg-slate-50 disabled:opacity-50">Test SSH and queue worker</button>
                <div class="mt-2 space-y-1" role="status" aria-live="polite">
                    <p data-diagnostic-ssh></p>
                    <p data-diagnostic-queue></p>
                </div>
            </form>
            <details class="mt-3">
                <summary class="cursor-pointer font-medium">Worker setup for release-based deployments</summary>
                <p class="mt-2">On the host running the checker, configure your process supervisor to run <code>php artisan queue:work --queue=site-checker,default --tries=1</code> as the checker site user. Use the absolute path to <code>current</code> as its working directory and the PHP CLI version configured for the app.</p>
                <p class="mt-2">After switching releases, restart the supervised worker so it starts from the new <code>current</code>. The web app and worker need the same shared environment, queue backend, and cache.</p>
            </details>
        </details>

        @if ($activeRun)
            <section class="mt-5 border border-blue-200 bg-blue-50 p-4" data-run-progress data-status-url="{{ route('runs.status', $activeRun) }}">
                <div class="flex flex-wrap items-center justify-between gap-3"><div><p class="text-sm font-semibold text-blue-950">Refreshing {{ $activeRun->profile->label() }}</p><p data-progress-count class="text-xs text-blue-800">{{ $activeRun->completed_checks }} of {{ $activeRun->total_checks ?: 'pending' }} checks</p></div><span data-progress-percent class="text-sm font-semibold text-blue-950">{{ $activeRun->progress }}%</span></div>
                <div class="mt-3 h-2 overflow-hidden bg-blue-100" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $activeRun->progress }}"><div data-progress-bar class="h-full bg-blue-600 transition-[width]" style="width: {{ $activeRun->progress }}%"></div></div>
                @if ($activeRun->status === \App\Enums\CheckerRunStatus::Queued)
                    <p class="mt-2 text-xs text-blue-800">Waiting for a worker on the <code>site-checker</code> queue since {{ $activeRun->created_at?->diffForHumans() }}.</p>
                @endif
            </section>
        @endif

        <div class="grid gap-5 py-5 xl:grid-cols-12">
            <section class="border border-slate-200 bg-white xl:col-span-7">
                <div class="flex items-start justify-between gap-4 border-b border-slate-200 p-4">
                    <div><p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Recovery</p><h2 class="mt-1 text-lg font-semibold">B2 backups</h2><p class="mt-1 text-sm text-slate-600">Confirms the latest script log reached verified completion and is no older than 36 hours.</p></div>
                    <form method="POST" action="{{ route('runs.store') }}">@csrf<input type="hidden" name="type" value="{{ CheckerRunType::Manual->value }}"><input type="hidden" name="profile" value="{{ CheckerRunProfile::Backups->value }}"><button @disabled(! $readiness->ready() || $activeRun) class="whitespace-nowrap border border-slate-300 px-3 py-2 text-sm font-semibold hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50">Refresh backups</button></form>
                </div>
                <div class="divide-y divide-slate-100">
                    @foreach ($backups as $backup)
                        @php($result = $backup['result'])
                        <div class="grid gap-3 p-4 sm:grid-cols-[1fr_auto] sm:items-center">
                            <div><div class="flex flex-wrap items-center gap-2"><h3 class="font-semibold">{{ $backup['application']->name }}</h3><x-status-badge :status="$result?->status ?? 'pending'" /></div>
                                <p class="mt-1 text-sm text-slate-500">
                                    @if (data_get($result, 'data.verified') && data_get($result, 'data.completed_at'))
                                        Last verified {{ \Illuminate\Support\Carbon::parse(data_get($result, 'data.completed_at'))->diffForHumans() }}
                                    @elseif ($result)
                                        {{ data_get($result, 'data.diagnostic') ?? 'No verified completion found. Open the latest run for details.' }}
                                    @else
                                        No backup check saved yet
                                    @endif
                                </p>
                            </div>
                            <div class="text-left sm:text-right"><p class="text-xs uppercase tracking-wide text-slate-400">Remote verification</p><p class="mt-1 text-sm font-medium">{{ data_get($result, 'data.verified') ? 'Completed successfully' : ($result ? 'Unverified' : 'Awaiting check') }}</p></div>
                        </div>
                    @endforeach
                </div>
                <div class="border-t border-slate-200 bg-slate-50 px-4 py-3 text-xs text-slate-500">Last refreshed: {{ $backupRun?->completed_at?->format('Y-m-d H:i:s') ?? 'Never' }} · This verifies the backup run log; periodic restore tests remain the strongest recovery proof.</div>
            </section>

            <section class="border border-slate-200 bg-white xl:col-span-5">
                <div class="flex items-start justify-between gap-4 border-b border-slate-200 p-4">
                    <div><p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Host</p><h2 class="mt-1 text-lg font-semibold">Resources</h2><p class="mt-1 text-sm text-slate-600">Capacity, load and operating-system facts.</p></div>
                    <form method="POST" action="{{ route('runs.store') }}">@csrf<input type="hidden" name="type" value="{{ CheckerRunType::Manual->value }}"><input type="hidden" name="profile" value="{{ CheckerRunProfile::Resources->value }}"><button @disabled(! $readiness->ready() || $activeRun) class="whitespace-nowrap border border-slate-300 px-3 py-2 text-sm font-semibold hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50">Refresh resources</button></form>
                </div>
                <dl class="grid grid-cols-2 gap-px bg-slate-200">
                    <div class="bg-white p-4"><dt class="text-xs font-semibold uppercase text-slate-500">Memory</dt><dd class="mt-1 text-xl font-semibold">{{ $formatBytes(data_get($memory, 'data.used_bytes')) }}</dd><dd class="text-xs text-slate-500">@if (data_get($memory, 'data.total_bytes'))of {{ $formatBytes(data_get($memory, 'data.total_bytes')) }} · {{ data_get($memory, 'data.used_percent', '—') }}% used @else Not checked @endif</dd></div>
                    <div class="bg-white p-4"><dt class="text-xs font-semibold uppercase text-slate-500">CPU</dt><dd class="mt-1 text-xl font-semibold">{{ data_get($cpu, 'data.logical_cpus', '—') }} <span class="text-sm font-normal text-slate-500">vCPUs</span></dd><dd class="truncate text-xs text-slate-500" title="{{ data_get($cpu, 'data.model') }}">{{ data_get($cpu, 'data.model', 'Not checked') }}</dd></div>
                    <div class="bg-white p-4"><dt class="text-xs font-semibold uppercase text-slate-500">Root disk</dt><dd class="mt-1 text-xl font-semibold">{{ data_get($disk, 'data.used_percent', '—') }}<span class="text-sm font-normal text-slate-500">%</span></dd><dd class="text-xs text-slate-500">@if (data_get($disk, 'data.available') && data_get($disk, 'data.size')){{ data_get($disk, 'data.available') }} available of {{ data_get($disk, 'data.size') }} @else Not checked @endif</dd></div>
                    <div class="bg-white p-4"><dt class="text-xs font-semibold uppercase text-slate-500">Uptime / load</dt><dd class="mt-1 text-xl font-semibold">{{ $formatUptime(data_get($uptime, 'data.uptime_seconds')) }}</dd><dd class="text-xs text-slate-500">@if (data_get($uptime, 'data.load_1') !== null){{ data_get($uptime, 'data.load_1') }} · {{ data_get($uptime, 'data.load_5') }} · {{ data_get($uptime, 'data.load_15') }} @else Not checked @endif</dd></div>
                </dl>
                <div class="space-y-2 border-t border-slate-200 p-4 text-sm"><p><span class="text-slate-500">OS:</span> {{ data_get($os, 'data.operating_system', 'Not checked') }}</p><p><span class="text-slate-500">Kernel:</span> {{ data_get($kernel, 'data.kernel_version', 'Not checked') }}</p><p><span class="text-slate-500">Cached updates:</span> {{ data_get($updates, 'data.count', 'Not checked') }} @if (data_get($updates, 'data.count', 0) > 0)<x-status-badge status="warning" />@endif</p><p><span class="text-slate-500">Storage type:</span> @php($firstDevice = data_get($devices, 'data.devices.0')) {{ $firstDevice ? (data_get($firstDevice, 'rotational') ? 'Rotational disk' : 'SSD / NVMe').' · '.$formatBytes(data_get($firstDevice, 'size_bytes')) : 'Not checked' }}</p></div>
                <div class="border-t border-slate-200 bg-slate-50 px-4 py-3 text-xs text-slate-500">Last refreshed: {{ $resourceRun?->completed_at?->format('Y-m-d H:i:s') ?? 'Never' }} · Update count uses the server's current APT cache and does not run <code>apt update</code>.</div>
            </section>
        </div>

        <section class="border border-slate-200 bg-white">
            <div class="flex flex-col justify-between gap-4 border-b border-slate-200 p-4 sm:flex-row sm:items-start">
                <div><p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Applications</p><h2 class="mt-1 text-lg font-semibold">Site health</h2><p class="mt-1 text-sm text-slate-600">HTTP, Laravel, Composer, database, scheduler and queue checks for configured sites.</p></div>
                <form method="POST" action="{{ route('runs.store') }}">@csrf<input type="hidden" name="type" value="{{ CheckerRunType::Manual->value }}"><input type="hidden" name="profile" value="{{ CheckerRunProfile::Sites->value }}"><button @disabled(! $readiness->ready() || $activeRun) class="whitespace-nowrap border border-slate-300 px-3 py-2 text-sm font-semibold hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50">Refresh sites</button></form>
            </div>
            <div class="overflow-x-auto"><table class="min-w-full divide-y divide-slate-200 text-sm"><thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr><th class="px-4 py-2.5">Site</th><th class="px-3 py-2.5">HTTP</th><th class="px-3 py-2.5">Laravel</th><th class="px-3 py-2.5">Composer</th><th class="px-3 py-2.5">Database</th><th class="px-3 py-2.5">Scheduler</th><th class="px-3 py-2.5">Queue</th><th class="px-4 py-2.5">Overall</th></tr></thead><tbody class="divide-y divide-slate-100">@forelse ($siteRows as $row)<tr><td class="whitespace-nowrap px-4 py-3 font-medium">{{ $row['name'] }}</td>@foreach (['http', 'laravel', 'composer', 'database', 'scheduler', 'queue', 'overall'] as $column)<td class="px-3 py-3"><x-status-badge :status="$row[$column]" /></td>@endforeach</tr>@empty<tr><td colspan="8" class="px-4 py-10 text-center text-slate-500">No saved site-health refresh yet.</td></tr>@endforelse</tbody></table></div>
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 bg-slate-50 px-4 py-3 text-xs text-slate-500"><span>Last refreshed: {{ $siteRun?->completed_at?->format('Y-m-d H:i:s') ?? 'Never' }}</span><a href="{{ route('snapshots.index', $siteRun ? ['snapshot' => $siteRun->id] : []) }}" class="font-semibold text-blue-700 hover:text-blue-900">View detailed results →</a></div>
        </section>

        <section class="mt-5 grid gap-px border border-slate-200 bg-slate-200 md:grid-cols-3">
            <a href="{{ route('snapshots.index') }}" class="bg-white p-4 hover:bg-slate-50"><p class="text-xs font-semibold uppercase text-slate-500">History</p><h2 class="mt-1 font-semibold">Snapshots and comparisons</h2><p class="mt-1 text-sm text-slate-600">Review raw output and retain before/after PHP update evidence.</p></a>
            <a href="{{ route('takeover.index') }}" class="bg-white p-4 hover:bg-slate-50"><p class="text-xs font-semibold uppercase text-slate-500">Archive</p><h2 class="mt-1 font-semibold">Server takeover</h2><p class="mt-1 text-sm text-slate-600">Open the preserved inventory, backup, ownership and recovery playbook.</p></a>
            <a href="{{ route('takeover.backup-options') }}" class="bg-white p-4 hover:bg-slate-50"><p class="text-xs font-semibold uppercase text-slate-500">Planning</p><h2 class="mt-1 font-semibold">Backup options</h2><p class="mt-1 text-sm text-slate-600">Revisit storage cost comparisons, retention choices and provider links.</p></a>
        </section>
    </main>
@endsection
