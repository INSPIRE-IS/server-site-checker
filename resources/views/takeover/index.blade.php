@extends('layouts.app')

@section('body')
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-[90rem] items-center justify-between px-4 py-3 sm:px-6 lg:px-8">
            <div>
                <p class="font-semibold tracking-tight">Server Site Checker</p>
                <p class="text-xs text-slate-500">Operations and recovery workspace</p>
            </div>
            <div class="flex items-center gap-4">
                <nav class="flex items-center gap-4 text-sm font-medium">
                    <a href="{{ route('dashboard') }}" class="text-slate-600 hover:text-slate-950">Overview</a>
                    <a href="{{ route('snapshots.index') }}" class="text-slate-600 hover:text-slate-950">Snapshots</a>
                    <a href="{{ route('comparisons.index') }}" class="text-slate-600 hover:text-slate-950">Compare</a>
                    <a href="{{ route('takeover.index') }}" class="text-slate-950">Takeover</a>
                    <a href="{{ route('takeover.how-to') }}" class="text-slate-600 hover:text-slate-950">How to</a>
                    <a href="{{ route('takeover.backup-options') }}" class="text-slate-600 hover:text-slate-950">Backup costs</a>
                </nav>
                <span class="hidden text-sm text-slate-500 sm:inline">{{ auth()->user()->email }}</span>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-[90rem] px-4 py-6 sm:px-6 lg:px-8">
        @if (session('status'))
            <div class="mb-5 border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-900" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="mb-5 border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900" role="alert">{{ $errors->first() }}</div>
        @endif

        <div class="flex flex-col justify-between gap-4 border-b border-slate-200 pb-5 sm:flex-row sm:items-end">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Ownership transition</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight">Server takeover workspace</h1>
                <p class="mt-1 max-w-3xl text-sm text-slate-600">Inventory, preserve, verify and document a Forge-managed server before ownership or repository changes.</p>
            </div>
            <a href="{{ route('takeover.how-to') }}" class="border border-slate-300 bg-white px-4 py-2 text-center text-sm font-semibold text-slate-800 hover:bg-slate-50">Open complete how-to</a>
        </div>

        <section class="border-b border-slate-200 py-5">
            <div class="mb-4"><h2 class="font-semibold">Takeover process library</h2><p class="mt-1 max-w-3xl text-sm text-slate-600">The transfer is complete. These preserved tools explain what each phase achieved and provide the evidence and procedures needed for a future server move or recovery.</p></div>
            <div class="grid gap-px border border-slate-200 bg-slate-200 sm:grid-cols-2 xl:grid-cols-4">
                <a href="#inventory" class="bg-white p-4 hover:bg-slate-50"><p class="text-xs font-semibold uppercase text-slate-500">Discover</p><h3 class="mt-1 font-semibold">Inventory evidence</h3><p class="mt-1 text-sm text-slate-600">Review saved server, application, repository and configuration inventory.</p></a>
                <a href="{{ route('takeover.how-to') }}" class="bg-white p-4 hover:bg-slate-50"><p class="text-xs font-semibold uppercase text-slate-500">Operate</p><h3 class="mt-1 font-semibold">Complete how-to</h3><p class="mt-1 text-sm text-slate-600">Repeat the guarded terminal and browser workflow safely.</p></a>
                <a href="{{ route('takeover.backup-options') }}" class="bg-white p-4 hover:bg-slate-50"><p class="text-xs font-semibold uppercase text-slate-500">Plan</p><h3 class="mt-1 font-semibold">Backup options</h3><p class="mt-1 text-sm text-slate-600">Compare providers, costs, retention and recovery trade-offs.</p></a>
                <a href="{{ route('takeover.how-to') }}#verify" class="bg-white p-4 hover:bg-slate-50"><p class="text-xs font-semibold uppercase text-slate-500">Recover</p><h3 class="mt-1 font-semibold">Verification and restore</h3><p class="mt-1 text-sm text-slate-600">Confirm checksums, database imports and recovery acceptance criteria.</p></a>
            </div>
        </section>

        <section class="border-b border-slate-200 py-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-semibold">Backup evidence on the configured destination</h2>
                    <p class="mt-1 text-sm text-slate-600">Counts real artifacts. Empty placeholder folders do not count as completed backups.</p>
                </div>
                <x-status-badge :status="$artifacts['available'] ? 'passed' : 'warning'" />
            </div>

            @if ($artifacts['available'])
                <dl class="mt-4 grid gap-px border border-slate-200 bg-slate-200 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="bg-white p-3"><dt class="text-xs font-semibold uppercase text-slate-500">Applications</dt><dd class="mt-1 text-xl font-semibold">{{ $artifacts['applications'] }}</dd></div>
                    <div class="bg-white p-3"><dt class="text-xs font-semibold uppercase text-slate-500">Environment files</dt><dd class="mt-1 text-xl font-semibold">{{ $artifacts['environments'] }}</dd></div>
                    <div class="bg-white p-3"><dt class="text-xs font-semibold uppercase text-slate-500">Fresh databases</dt><dd class="mt-1 text-xl font-semibold">{{ $artifacts['fresh_databases'] }}</dd></div>
                    <div class="bg-white p-3"><dt class="text-xs font-semibold uppercase text-slate-500">Git bundles</dt><dd class="mt-1 text-xl font-semibold">{{ $artifacts['git_bundles'] }}</dd></div>
                    <div class="bg-white p-3"><dt class="text-xs font-semibold uppercase text-slate-500">Storage trees</dt><dd class="mt-1 text-xl font-semibold">{{ $artifacts['storage_trees'] }}</dd></div>
                    <div class="bg-white p-3"><dt class="text-xs font-semibold uppercase text-slate-500">Readable config archives</dt><dd class="mt-1 text-xl font-semibold">{{ $artifacts['readable_server_archives'] }}</dd></div>
                    <div class="bg-white p-3"><dt class="text-xs font-semibold uppercase text-slate-500">Root config archives</dt><dd class="mt-1 text-xl font-semibold">{{ $artifacts['root_server_archives'] }}</dd></div>
                    <div class="bg-white p-3"><dt class="text-xs font-semibold uppercase text-slate-500">Forge manual evidence</dt><dd class="mt-1 text-sm font-semibold">{{ $artifacts['forge_manual_present'] ? 'Guide present' : 'Not recorded' }}</dd></div>
                </dl>
                <p class="mt-2 break-all text-xs text-slate-500">Destination: {{ $workspaceConfiguration['destination'] }} · Latest critical artifact: {{ $artifacts['latest_change'] ?? 'unknown' }}</p>
            @else
                <p class="mt-3 text-sm text-amber-800">The configured destination is not connected. Attach it before relying on backup status.</p>
            @endif
        </section>

        <section class="border-b border-slate-200 py-5">
            <div class="mb-4">
                <h2 class="font-semibold">Safety gates</h2>
                <p class="mt-1 text-sm text-slate-600">Edit only these booleans in the local <code>.env</code>. Never put a sudo password in the file.</p>
            </div>
            <div class="overflow-x-auto border border-slate-200 bg-white">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr><th class="px-3 py-2.5">Gate</th><th class="px-3 py-2.5">Status</th><th class="px-3 py-2.5">Purpose</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($workspaceConfiguration['gates'] as $gate)
                            <tr><td class="px-3 py-3 font-mono text-xs">{{ $gate['key'] }}={{ $gate['enabled'] ? 'true' : 'false' }}</td><td class="px-3 py-3"><x-status-badge :status="$gate['enabled'] ? 'passed' : 'pending'" /></td><td class="px-3 py-3 text-slate-600">{{ $gate['purpose'] }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="mt-2 text-xs text-slate-500">After changing a gate, run <code>php artisan config:clear</code>. Return secret/database/file gates to <code>false</code> when the phase finishes.</p>
        </section>

        <section class="border-b border-slate-200 py-5">
            <div class="mb-4">
                <h2 class="font-semibold">Takeover workflow</h2>
                <p class="mt-1 text-sm text-slate-600">Browser actions are limited to safe read-only operations. Sensitive and long-running phases remain explicit terminal tasks.</p>
            </div>
            <ol class="grid gap-px border border-slate-200 bg-slate-200 md:grid-cols-2 xl:grid-cols-4">
                <li class="bg-white p-4"><p class="text-xs font-semibold uppercase text-slate-500">1 · Inventory</p><h3 class="mt-1 font-semibold">Discover safely</h3><p class="mt-1 text-sm text-slate-600">Run the fixed SSH allowlist and review every warning.</p></li>
                <li class="bg-white p-4"><p class="text-xs font-semibold uppercase text-slate-500">2 · Critical recovery</p><h3 class="mt-1 font-semibold">Preserve essentials</h3><p class="mt-1 text-sm text-slate-600">Environment files, fresh databases, code, scripts and Git bundles.</p></li>
                <li class="bg-white p-4"><p class="text-xs font-semibold uppercase text-slate-500">3 · Persistent data</p><h3 class="mt-1 font-semibold">Copy and verify files</h3><p class="mt-1 text-sm text-slate-600">Resumable storage copy, final incremental pass and comparison.</p></li>
                <li class="bg-white p-4"><p class="text-xs font-semibold uppercase text-slate-500">4 · Ownership</p><h3 class="mt-1 font-semibold">Document and transfer</h3><p class="mt-1 text-sm text-slate-600">Root config, Forge evidence, new repositories and controlled cutover.</p></li>
            </ol>
        </section>

        <section id="inventory" class="grid scroll-mt-4 gap-px border-x border-b border-slate-200 bg-slate-200 md:grid-cols-2">
            <div class="bg-white p-4">
                <div class="flex items-center justify-between gap-3"><h2 class="font-semibold">Read-only inventory</h2><x-status-badge :status="$inventoryReadiness->ready() ? 'passed' : 'warning'" /></div>
                <p class="mt-2 text-sm text-slate-600">This phase does not export secrets, dump databases or copy files.</p>
                @if ($inventoryReadiness->issues)
                    <ul class="mt-3 list-disc space-y-1 pl-5 text-sm text-slate-600">@foreach ($inventoryReadiness->issues as $issue)<li>{{ $issue }}</li>@endforeach</ul>
                @endif
                <form method="POST" action="{{ route('takeover.inventory.store') }}" class="mt-4">@csrf<button @disabled(! $inventoryReadiness->ready()) class="px-4 py-2 text-sm font-semibold text-white {{ $inventoryReadiness->ready() ? 'bg-slate-900 hover:bg-slate-700' : 'cursor-not-allowed bg-slate-400' }}">Run read-only inventory</button></form>
            </div>
            <div class="bg-white p-4">
                <div class="flex items-center justify-between gap-3"><h2 class="font-semibold">Backup destination</h2><x-status-badge :status="$backupReadiness->ready() ? 'passed' : 'warning'" /></div>
                @if ($backupReadiness->issues)
                    <ul class="mt-3 list-disc space-y-1 pl-5 text-sm text-slate-600">@foreach ($backupReadiness->issues as $issue)<li>{{ $issue }}</li>@endforeach</ul>
                @else
                    <p class="mt-2 text-sm text-slate-600">The configured destination exists and is writable. Enable only the gate required for the next terminal phase.</p>
                @endif
                <a href="{{ route('takeover.how-to') }}#root-export" class="mt-4 inline-block text-sm font-semibold text-blue-700 hover:text-blue-900">Root export and sudo instructions →</a>
            </div>
        </section>

        @if ($selectedRun)
            <section class="border-b border-slate-200 py-5" @if ($selectedRun->status->isActive()) data-run-progress data-status-url="{{ route('takeover.inventory.status', $selectedRun) }}" @endif>
                <div class="flex flex-wrap items-center gap-3"><h2 class="font-semibold">Inventory #{{ $selectedRun->id }}</h2><x-status-badge :status="$selectedRun->status" /><span class="text-sm text-slate-500">{{ $selectedRun->started_at?->format('Y-m-d H:i:s') ?? 'Not started' }}</span></div>
                @if ($selectedRun->status->isActive())
                    <div class="mt-4 max-w-2xl"><div class="mb-1 flex justify-between text-xs text-slate-600"><span data-progress-count>{{ $selectedRun->completed_steps }} of {{ $selectedRun->total_steps ?: 'pending' }} checks</span><span data-progress-percent>{{ $selectedRun->progress }}%</span></div><div class="h-2 overflow-hidden bg-slate-200" role="progressbar" aria-valuenow="{{ $selectedRun->progress }}" aria-valuemin="0" aria-valuemax="100"><div data-progress-bar class="h-full bg-blue-600" style="width: {{ $selectedRun->progress }}%"></div></div></div>
                @endif
                @if ($selectedRun->summary)
                    <div class="mt-4 flex flex-wrap gap-5 text-sm"><span><strong>{{ $selectedRun->summary['application_count'] ?? 0 }}</strong> applications</span><span class="text-emerald-700"><strong>{{ $selectedRun->summary['passed'] ?? 0 }}</strong> passed</span><span class="text-amber-700"><strong>{{ $selectedRun->summary['warnings'] ?? 0 }}</strong> warnings</span><span class="text-red-700"><strong>{{ $selectedRun->summary['failed'] ?? 0 }}</strong> failed</span><span><strong>{{ $selectedRun->summary['repository_count'] ?? 0 }}</strong> repositories identified</span></div>
                @endif
            </section>

            <section class="py-5">
                <div class="overflow-x-auto border border-slate-200 bg-white"><table class="min-w-full divide-y divide-slate-200 text-sm"><thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr><th class="px-3 py-2.5">Scope</th><th class="px-3 py-2.5">Application</th><th class="px-3 py-2.5">Inventory item</th><th class="px-3 py-2.5">Status</th><th class="px-3 py-2.5">Result</th></tr></thead><tbody class="divide-y divide-slate-100">@foreach ($items as $item)<tr class="align-top"><td class="px-3 py-3">{{ ucfirst($item->scope->value) }}</td><td class="px-3 py-3">{{ $item->application_name ?? 'Server' }}</td><td class="px-3 py-3 font-mono text-xs">{{ $item->key->value }}</td><td class="px-3 py-3"><x-status-badge :status="$item->status" /></td><td class="min-w-80 px-3 py-3"><details><summary class="cursor-pointer font-medium text-slate-700">View sanitized output</summary>@if ($item->data)<pre class="mt-3 max-h-64 overflow-auto bg-slate-950 p-3 text-xs text-slate-100">{{ json_encode($item->data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>@endif @if ($item->stdout)<pre class="mt-3 max-h-64 overflow-auto bg-slate-950 p-3 text-xs text-slate-100">{{ $item->stdout }}</pre>@endif @if ($item->stderr)<pre class="mt-3 max-h-64 overflow-auto bg-slate-950 p-3 text-xs text-red-100">{{ $item->stderr }}</pre>@endif</details></td></tr>@endforeach</tbody></table></div>
            </section>
        @else
            <section class="py-16 text-center"><h2 class="font-semibold">No takeover inventory yet</h2><p class="mt-1 text-sm text-slate-500">Enable the workflow explicitly, then run the fixed read-only inventory.</p></section>
        @endif
    </main>
@endsection
