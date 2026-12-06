@extends('layouts.app')

@section('body')
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3 sm:px-6 lg:px-8">
            <div><p class="font-semibold tracking-tight">Server Site Checker</p><p class="text-xs text-slate-500">Read-only operational checks</p></div>
            <nav class="flex items-center gap-4 text-sm font-medium"><a href="{{ route('dashboard') }}" class="text-slate-600 hover:text-slate-950">Overview</a><a href="{{ route('snapshots.index') }}" class="text-slate-600 hover:text-slate-950">Snapshots</a><a href="{{ route('comparisons.index') }}" class="text-slate-950">Compare</a><a href="{{ route('takeover.index') }}" class="text-slate-600 hover:text-slate-950">Takeover</a></nav>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        <div class="border-b border-slate-200 pb-5"><p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Analysis</p><h1 class="mt-1 text-2xl font-semibold tracking-tight">Compare snapshots</h1><p class="mt-1 text-sm text-slate-600">Review material changes between a baseline and a later run without external AI services.</p></div>

        <form method="GET" class="grid gap-3 border-b border-slate-200 py-5 sm:grid-cols-[1fr_1fr_auto]">
            <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">Before
                <select name="before" required class="mt-1 block w-full border border-slate-300 bg-white px-3 py-2 text-sm font-normal normal-case tracking-normal">
                    <option value="">Choose snapshot</option>
                    @foreach ($runs as $run)<option value="{{ $run->id }}" @selected($before?->id === $run->id)>#{{ $run->id }} · {{ $run->type->label() }} · {{ $run->completed_at?->format('Y-m-d H:i') }}</option>@endforeach
                </select>
            </label>
            <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">After
                <select name="after" required class="mt-1 block w-full border border-slate-300 bg-white px-3 py-2 text-sm font-normal normal-case tracking-normal">
                    <option value="">Choose snapshot</option>
                    @foreach ($runs as $run)<option value="{{ $run->id }}" @selected($after?->id === $run->id)>#{{ $run->id }} · {{ $run->type->label() }} · {{ $run->completed_at?->format('Y-m-d H:i') }}</option>@endforeach
                </select>
            </label>
            <div class="flex items-end"><button class="bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">Compare</button></div>
        </form>

        @if ($comparison)
            <section class="grid gap-px border-x border-b border-slate-200 bg-slate-200 sm:grid-cols-3">
                <div class="bg-white p-4"><p class="text-xs font-semibold uppercase text-slate-500">PHP runtime</p><p class="mt-1 font-mono text-sm">{{ $comparison->phpVersion['before'] ?? 'Unknown' }} → {{ $comparison->phpVersion['after'] ?? 'Unknown' }}</p></div>
                <div class="bg-white p-4"><p class="text-xs font-semibold uppercase text-slate-500">Extensions</p><p class="mt-1 text-sm"><span class="text-emerald-700">+{{ count($comparison->extensions['added']) }}</span> <span class="ml-2 text-red-700">−{{ count($comparison->extensions['removed']) }}</span></p></div>
                <div class="bg-white p-4"><p class="text-xs font-semibold uppercase text-slate-500">Material changes</p><p class="mt-1 text-sm font-semibold">{{ $comparison->changeCount() }}</p></div>
            </section>

            <section class="py-6">
                <h2 class="font-semibold">Change inventory</h2>
                <div class="mt-3 overflow-x-auto border border-slate-200 bg-white">
                    <table class="min-w-full divide-y divide-slate-200 text-sm"><thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr><th class="px-3 py-2.5">Category</th><th class="px-3 py-2.5">Application / item</th><th class="px-3 py-2.5">Before</th><th class="px-3 py-2.5">After</th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($comparison->extensions['added'] as $extension)<tr><td class="px-3 py-3">Extension added</td><td class="px-3 py-3 font-mono text-xs">{{ $extension }}</td><td class="px-3 py-3">Absent</td><td class="px-3 py-3 text-emerald-700">Present</td></tr>@endforeach
                            @foreach ($comparison->extensions['removed'] as $extension)<tr><td class="px-3 py-3">Extension removed</td><td class="px-3 py-3 font-mono text-xs">{{ $extension }}</td><td class="px-3 py-3">Present</td><td class="px-3 py-3 text-red-700">Absent</td></tr>@endforeach
                            @foreach ($comparison->passToFail as $change)<tr><td class="px-3 py-3">Pass to fail</td><td class="px-3 py-3">{{ $change['application'] }}<br><span class="font-mono text-xs text-slate-500">{{ $change['check'] }}</span></td><td class="px-3 py-3"><x-status-badge :status="$change['before']" /></td><td class="px-3 py-3"><x-status-badge :status="$change['after']" /></td></tr>@endforeach
                            @foreach ($comparison->composerChanges as $change)<tr><td class="px-3 py-3">Composer</td><td class="px-3 py-3">{{ $change['application'] }}</td><td class="px-3 py-3"><x-status-badge :status="$change['before']" /></td><td class="px-3 py-3"><x-status-badge :status="$change['after']" /></td></tr>@endforeach
                            @foreach ($comparison->httpStatusChanges as $change)<tr><td class="px-3 py-3">HTTP status</td><td class="px-3 py-3">{{ $change['application'] }}</td><td class="px-3 py-3">{{ $change['before'] ?? 'No response' }}</td><td class="px-3 py-3">{{ $change['after'] ?? 'No response' }}</td></tr>@endforeach
                            @foreach ($comparison->responseRegressions as $change)<tr><td class="px-3 py-3">Response regression</td><td class="px-3 py-3">{{ $change['application'] }}</td><td class="px-3 py-3">{{ $change['before_ms'] }} ms</td><td class="px-3 py-3 text-amber-800">{{ $change['after_ms'] }} ms (+{{ $change['increase_percent'] }}%)</td></tr>@endforeach
                            @foreach ($comparison->missingQueueWorkers as $change)<tr><td class="px-3 py-3">Missing queue worker</td><td class="max-w-xl break-all px-3 py-3 font-mono text-xs">{{ $change['command'] }}</td><td class="px-3 py-3">Present</td><td class="px-3 py-3 text-red-700">Missing</td></tr>@endforeach
                            @foreach ($comparison->newPendingMigrations as $change)<tr><td class="px-3 py-3">Pending migrations</td><td class="px-3 py-3">{{ $change['application'] }}</td><td class="px-3 py-3">None</td><td class="px-3 py-3 text-amber-800">Pending</td></tr>@endforeach
                            @if ($comparison->changeCount() === 0)<tr><td colspan="4" class="px-4 py-10 text-center text-slate-500">No material changes detected.</td></tr>@endif
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="grid gap-4 border-t border-slate-200 py-6 lg:grid-cols-2">
                <details class="border border-slate-200 bg-white p-4"><summary class="cursor-pointer font-semibold">Plain-text summary</summary><pre class="mt-4 overflow-auto whitespace-pre-wrap bg-slate-950 p-4 text-xs text-slate-100">{{ $comparison->plainText }}</pre></details>
                <details class="border border-slate-200 bg-white p-4"><summary class="cursor-pointer font-semibold">Markdown summary</summary><pre class="mt-4 overflow-auto whitespace-pre-wrap bg-slate-950 p-4 text-xs text-slate-100">{{ $comparison->markdown }}</pre></details>
            </section>
        @elseif ($runs->count() < 2)
            <section class="py-16 text-center"><h2 class="font-semibold">Two completed snapshots are required</h2><p class="mt-1 text-sm text-slate-500">Create a baseline and a post-update snapshot before comparing them.</p></section>
        @else
            <section class="py-16 text-center"><h2 class="font-semibold">Choose two different snapshots</h2><p class="mt-1 text-sm text-slate-500">Select the earlier run on the left and the later run on the right.</p></section>
        @endif
    </main>
@endsection
