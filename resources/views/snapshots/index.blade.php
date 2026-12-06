@extends('layouts.app')

@section('body')
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-[90rem] items-center justify-between px-4 py-3 sm:px-6 lg:px-8">
            <div><p class="font-semibold tracking-tight">Server Site Checker</p><p class="text-xs text-slate-500">Read-only operational checks</p></div>
            <div class="flex items-center gap-4">
                <nav class="flex items-center gap-4 text-sm font-medium"><a href="{{ route('dashboard') }}" class="text-slate-600 hover:text-slate-950">Overview</a><a href="{{ route('snapshots.index') }}" class="text-slate-950">Snapshots</a><a href="{{ route('comparisons.index') }}" class="text-slate-600 hover:text-slate-950">Compare</a><a href="{{ route('takeover.index') }}" class="text-slate-600 hover:text-slate-950">Takeover</a></nav>
                <span class="hidden text-sm text-slate-500 sm:inline">{{ auth()->user()->email }}</span>
                <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="text-sm font-medium text-slate-600 hover:text-slate-950">Sign out</button></form>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-[90rem] px-4 py-6 sm:px-6 lg:px-8">
        @if (session('status'))<div class="mb-5 border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-900" role="status">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="mb-5 border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900" role="alert">{{ $errors->first() }}</div>@endif

        <div class="flex flex-col justify-between gap-4 border-b border-slate-200 pb-5 sm:flex-row sm:items-end">
            <div><p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Operations</p><h1 class="mt-1 text-2xl font-semibold tracking-tight">Snapshots</h1><p class="mt-1 max-w-2xl text-sm text-slate-600">Record server and application health before and after a PHP patch update.</p></div>
            <button type="button" data-open-run-dialog @disabled(! $readiness->ready()) class="inline-flex items-center justify-center px-4 py-2 text-sm font-semibold text-white focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2 {{ $readiness->ready() ? 'bg-slate-900 hover:bg-slate-700' : 'cursor-not-allowed bg-slate-400' }}">Start snapshot</button>
        </div>

        @if (! $readiness->ready())
            <section class="border-b border-amber-200 bg-amber-50 px-4 py-4 text-sm text-amber-950">
                <h2 class="font-semibold">Configuration required before the first snapshot</h2>
                <ul class="mt-2 list-disc space-y-1 pl-5">@foreach ($readiness->issues as $issue)<li>{{ $issue }}</li>@endforeach</ul>
            </section>
        @endif

        <form method="GET" action="{{ route('snapshots.index') }}" class="grid gap-3 border-b border-slate-200 py-4 sm:grid-cols-4">
            <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">Snapshot
                <select name="snapshot" class="mt-1 block w-full border border-slate-300 bg-white px-3 py-2 text-sm font-normal normal-case tracking-normal">
                    <option value="">Latest snapshot</option>
                    @foreach ($runs as $run)<option value="{{ $run->id }}" @selected($selectedRun?->id === $run->id)>#{{ $run->id }} · {{ $run->type->label() }} · {{ $run->created_at->format('Y-m-d H:i') }}</option>@endforeach
                </select>
            </label>
            <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">Overall status
                <select name="status" class="mt-1 block w-full border border-slate-300 bg-white px-3 py-2 text-sm font-normal normal-case tracking-normal">
                    <option value="">All statuses</option>
                    @foreach (['passed' => 'Passed', 'warning' => 'Warning', 'failed' => 'Failed', 'running' => 'Running', 'pending' => 'Pending'] as $value => $label)<option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>@endforeach
                </select>
            </label>
            <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">Application
                <select name="application" class="mt-1 block w-full border border-slate-300 bg-white px-3 py-2 text-sm font-normal normal-case tracking-normal">
                    <option value="">All applications</option>
                    @foreach ($applicationOptions as $id => $name)<option value="{{ $id }}" @selected($filters['application'] === $id)>{{ $name }}</option>@endforeach
                </select>
            </label>
            <div class="flex items-end gap-2"><button class="bg-slate-800 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">Apply</button><a href="{{ route('snapshots.index', $selectedRun ? ['snapshot' => $selectedRun->id] : []) }}" class="px-3 py-2 text-sm font-medium text-slate-600 hover:text-slate-950">Reset</a></div>
        </form>

        @if ($selectedRun)
            <section class="border-b border-slate-200 py-5" @if ($selectedRun->status->isActive()) data-run-progress data-status-url="{{ route('runs.status', $selectedRun) }}" @endif>
                <div class="flex flex-wrap items-center gap-x-4 gap-y-2"><h2 class="font-semibold">Snapshot #{{ $selectedRun->id }}</h2><x-status-badge :status="$selectedRun->status" /><span class="text-sm text-slate-500">{{ $selectedRun->type->label() }}</span><span class="text-sm text-slate-500">Started {{ $selectedRun->started_at?->format('Y-m-d H:i:s') ?? 'not yet' }}</span></div>
                @if ($selectedRun->status->isActive())
                    <div class="mt-4 max-w-2xl"><div class="mb-1 flex justify-between text-xs text-slate-600"><span data-progress-count>{{ $selectedRun->completed_checks }} of {{ $selectedRun->total_checks ?: 'pending' }} checks</span><span data-progress-percent>{{ $selectedRun->progress }}%</span></div><div class="h-2 overflow-hidden bg-slate-200" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $selectedRun->progress }}"><div data-progress-bar class="h-full bg-blue-600 transition-[width]" style="width: {{ $selectedRun->progress }}%"></div></div></div>
                @endif
            </section>

            <section class="py-5">
                <div class="mb-3 flex items-baseline justify-between gap-4"><div><h2 class="font-semibold">Application results</h2><p class="text-sm text-slate-500">Queue status is matched against each configured or canonical Forge application path.</p></div><span class="text-xs text-slate-500">{{ $rows->count() }} sites</span></div>
                <div class="overflow-x-auto border border-slate-200 bg-white">
                    <table class="min-w-full divide-y divide-slate-200 text-sm"><thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr><th class="px-3 py-2.5">Site</th><th class="px-3 py-2.5">HTTP</th><th class="px-3 py-2.5">Laravel boot</th><th class="px-3 py-2.5">Composer</th><th class="px-3 py-2.5">Database</th><th class="px-3 py-2.5">Scheduler</th><th class="px-3 py-2.5">Queue</th><th class="px-3 py-2.5">Overall</th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($rows as $row)
                                <tr class="align-middle hover:bg-slate-50"><td class="whitespace-nowrap px-3 py-3 font-medium text-slate-950">{{ $row['name'] }}</td>@foreach (['http', 'laravel', 'composer', 'database', 'scheduler', 'queue', 'overall'] as $column)<td class="whitespace-nowrap px-3 py-3"><x-status-badge :status="$row[$column]" /></td>@endforeach</tr>
                            @empty
                                <tr><td colspan="8" class="px-4 py-10 text-center text-sm text-slate-500">No application results match the selected filters.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="border-t border-slate-200 py-5">
                <div class="mb-3"><h2 class="font-semibold">Check details</h2><p class="text-sm text-slate-500">Raw output is collapsed by default and may be truncated or redacted.</p></div>
                <div class="overflow-x-auto border border-slate-200 bg-white">
                    <table class="min-w-full divide-y divide-slate-200 text-sm"><thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr><th class="px-3 py-2.5">Scope</th><th class="px-3 py-2.5">Application</th><th class="px-3 py-2.5">Check</th><th class="px-3 py-2.5">Status</th><th class="px-3 py-2.5">Duration</th><th class="px-3 py-2.5">Output</th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($details as $result)
                                <tr class="align-top"><td class="whitespace-nowrap px-3 py-3 text-slate-600">{{ ucfirst($result->scope->value) }}</td><td class="whitespace-nowrap px-3 py-3">{{ $result->application_name ?? 'Server' }}</td><td class="whitespace-nowrap px-3 py-3 font-mono text-xs">{{ $result->check_key->value }}</td><td class="whitespace-nowrap px-3 py-3"><x-status-badge :status="$result->status" /></td><td class="whitespace-nowrap px-3 py-3 text-slate-600">{{ $result->duration_ms !== null ? $result->duration_ms.' ms' : '—' }}</td>
                                    <td class="min-w-72 px-3 py-3"><details><summary class="cursor-pointer text-sm font-medium text-slate-700 hover:text-slate-950">View details</summary><div class="mt-3 space-y-3">
                                        @if ($result->data)<pre class="max-h-64 overflow-auto bg-slate-950 p-3 text-xs text-slate-100">{{ json_encode($result->data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>@endif
                                        @if ($result->stdout)<div><p class="mb-1 text-xs font-semibold uppercase text-slate-500">stdout</p><pre class="max-h-64 overflow-auto bg-slate-950 p-3 text-xs text-slate-100">{{ $result->stdout }}</pre></div>@endif
                                        @if ($result->stderr)<div><p class="mb-1 text-xs font-semibold uppercase text-slate-500">stderr</p><pre class="max-h-64 overflow-auto bg-slate-950 p-3 text-xs text-slate-100">{{ $result->stderr }}</pre></div>@endif
                                        @if (! $result->data && ! $result->stdout && ! $result->stderr)<p class="text-xs text-slate-500">No output captured.</p>@endif
                                    </div></details></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-4 py-10 text-center text-slate-500">No check details are available yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @else
            <section class="py-16 text-center"><h2 class="font-semibold">No snapshots yet</h2><p class="mt-1 text-sm text-slate-500">Start a baseline when configuration is ready.</p></section>
        @endif
    </main>

    <dialog data-run-dialog class="m-auto w-[calc(100%-2rem)] max-w-lg border border-slate-300 bg-white p-0 shadow-xl backdrop:bg-slate-950/40">
        <form method="POST" action="{{ route('runs.store') }}" class="p-6">@csrf
            <div class="border-b border-slate-200 pb-4"><p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Read-only checks</p><h2 class="mt-1 text-xl font-semibold">Start a snapshot</h2><p class="mt-2 text-sm text-slate-600">This reads server, Laravel, Composer, scheduler, migration, queue and public HTTP state. It does not modify remote applications.</p></div>
            <fieldset class="space-y-2 py-5"><legend class="mb-2 text-sm font-semibold">Snapshot type</legend>
                @foreach (App\Enums\CheckerRunType::cases() as $type)
                    <label class="flex cursor-pointer items-start gap-3 border border-slate-200 px-3 py-3 hover:bg-slate-50"><input type="radio" name="type" value="{{ $type->value }}" class="mt-1" @checked($type === $defaultRunType)><span><span class="block text-sm font-medium">{{ $type->label() }}</span><span class="block text-xs text-slate-500">{{ match ($type) { App\Enums\CheckerRunType::Baseline => 'Record state before the PHP update.', App\Enums\CheckerRunType::PostUpdate => 'Record state after the PHP update.', App\Enums\CheckerRunType::Manual => 'Run an operational check at any time.' } }}</span></span></label>
                @endforeach
            </fieldset>
            <div class="flex justify-end gap-2 border-t border-slate-200 pt-4"><button type="button" data-close-run-dialog class="px-4 py-2 text-sm font-semibold text-slate-600 hover:text-slate-950">Cancel</button><button type="submit" class="bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">Queue snapshot</button></div>
        </form>
    </dialog>
@endsection
