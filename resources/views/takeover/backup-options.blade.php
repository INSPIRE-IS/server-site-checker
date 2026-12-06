@extends('layouts.app')

@section('body')
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-[90rem] items-center justify-between px-4 py-3 sm:px-6 lg:px-8">
            <div><p class="font-semibold tracking-tight">Server Site Checker</p><p class="text-xs text-slate-500">Backup cost planning</p></div>
            <nav class="flex items-center gap-4 text-sm font-medium"><a href="{{ route('dashboard') }}" class="text-slate-600 hover:text-slate-950">Overview</a><a href="{{ route('snapshots.index') }}" class="text-slate-600 hover:text-slate-950">Snapshots</a><a href="{{ route('takeover.index') }}" class="text-slate-600 hover:text-slate-950">Takeover</a><a href="{{ route('takeover.how-to') }}" class="text-slate-600 hover:text-slate-950">How to</a><a href="{{ route('takeover.backup-options') }}" class="text-slate-950">Backup costs</a></nav>
        </div>
    </header>

    <main class="mx-auto max-w-[90rem] px-4 py-6 sm:px-6 lg:px-8">
        <div class="flex flex-col justify-between gap-4 border-b border-slate-200 pb-5 lg:flex-row lg:items-end">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Planning comparison</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight">Backup options and monthly cost</h1>
                <p class="mt-2 max-w-3xl text-sm text-slate-600">The live recovery set is about {{ $assumptions['current_data_gb'] }}GB. Estimates use {{ $assumptions['planning_data_gb'] }}GB for immediate headroom and compare moderate retention at 250GB with longer-term growth at 1TB.</p>
            </div>
            <p class="text-xs text-slate-500">Prices reviewed {{ $reviewed_at }} · USD conversion assumption: R{{ number_format($assumptions['usd_to_zar'], 2) }}/USD</p>
        </div>

        <section class="grid gap-px border-x border-b border-slate-200 bg-slate-200 lg:grid-cols-3">
            <div class="bg-white p-4 lg:col-span-2">
                <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Recommended starting point</p>
                <h2 class="mt-1 font-semibold">External drive + Backblaze B2</h2>
                <p class="mt-2 text-sm text-slate-600">Keep the existing external drive for fast, readable restores and add a private, versioned B2 bucket as the off-site copy. At 100GB the storage estimate is roughly R{{ number_format(collect($options)->firstWhere('id', 'backblaze-b2')['estimates'][100]['zar'], 0) }}/month before tax and exchange-rate/card fees.</p>
            </div>
            <div class="bg-white p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">3-2-1 result</p>
                <p class="mt-2 text-sm text-slate-700"><strong>3 copies:</strong> live server, external drive, object storage.<br><strong>2 media:</strong> VPS disks and independent backup storage.<br><strong>1 off-site:</strong> cloud bucket.</p>
            </div>
        </section>

        <section class="py-5">
            <div class="mb-3 flex flex-wrap items-end justify-between gap-2"><div><h2 class="font-semibold">Cost comparison</h2><p class="mt-1 text-sm text-slate-600">Storage-only estimates. Provider tax, currency conversion, requests, retrieval, early deletion and unusual egress may be additional.</p></div><span class="text-xs text-slate-500">Open each provider's official page before purchasing.</span></div>
            <div class="overflow-x-auto border border-slate-200 bg-white">
                <table class="min-w-[90rem] divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr><th class="px-3 py-3">Option</th><th class="px-3 py-3">Published model</th>@foreach ($assumptions['scenarios_gb'] as $gigabytes)<th class="px-3 py-3">{{ $gigabytes === 1000 ? '1TB' : $gigabytes.'GB' }}</th>@endforeach<th class="px-3 py-3">Pros</th><th class="px-3 py-3">Cons</th><th class="px-3 py-3">Best fit</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($options as $option)
                            <tr class="align-top">
                                <td class="w-48 px-3 py-4"><div class="flex items-center gap-2"><strong>{{ $option['name'] }}</strong>@if ($option['recommended'])<span class="bg-emerald-100 px-1.5 py-0.5 text-[0.65rem] font-semibold uppercase text-emerald-800">Recommended</span>@endif</div><p class="mt-1 text-xs text-slate-500">{{ $option['category'] }}</p>@if ($option['url'])<a class="mt-2 inline-block font-semibold text-blue-700 hover:text-blue-900" href="{{ $option['url'] }}" target="_blank" rel="noopener noreferrer">Official pricing ↗</a>@else<p class="mt-2 text-xs text-slate-500">Already owned</p>@endif</td>
                                <td class="w-64 px-3 py-4 text-xs text-slate-600">{{ $option['price_label'] }}</td>
                                @foreach ($assumptions['scenarios_gb'] as $gigabytes)
                                    <td class="whitespace-nowrap px-3 py-4"><strong>≈ R{{ number_format($option['estimates'][$gigabytes]['zar'], 2) }}</strong><br><span class="text-xs text-slate-500">{{ $option['estimates'][$gigabytes]['native'] }}/mo</span></td>
                                @endforeach
                                <td class="w-72 px-3 py-4"><ul class="list-disc space-y-1 pl-4 text-xs text-slate-700">@foreach ($option['pros'] as $pro)<li>{{ $pro }}</li>@endforeach</ul></td>
                                <td class="w-72 px-3 py-4"><ul class="list-disc space-y-1 pl-4 text-xs text-slate-700">@foreach ($option['cons'] as $con)<li>{{ $con }}</li>@endforeach</ul></td>
                                <td class="w-64 px-3 py-4 text-xs text-slate-700">{{ $option['fit'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="grid gap-px border border-slate-200 bg-slate-200 md:grid-cols-3">
            <div class="bg-white p-4"><h2 class="font-semibold">Lowest practical hot backup</h2><p class="mt-2 text-sm text-slate-600">Backblaze B2 is the lowest estimated always-accessible object store in this comparison and supports S3/rclone workflows.</p></div>
            <div class="bg-white p-4"><h2 class="font-semibold">Simplest existing option</h2><p class="mt-2 text-sm text-slate-600">Google Drive is reasonable if the R200 plan will remain active anyway. Its incremental cost may effectively be zero, but it is not backup-first storage.</p></div>
            <div class="bg-white p-4"><h2 class="font-semibold">Cheapest frozen archive</h2><p class="mt-2 text-sm text-slate-600">Glacier Deep Archive is exceptionally cheap, but slow restores and retrieval complexity mean it should be an optional third copy.</p></div>
        </section>

        <section class="py-6 text-sm text-slate-600">
            <h2 class="font-semibold text-slate-900">Before choosing</h2>
            <ul class="mt-2 list-disc space-y-1 pl-5"><li>Confirm billing currency, VAT and card conversion costs for a South African account.</li><li>Choose a private bucket, enable MFA, use restricted application keys and enable versioning/Object Lock where supported.</li><li>Test one upload, one incremental run and one restore before relying on the provider.</li><li>Budget above the current 74GB because retention and changed documents consume additional capacity.</li><li>Do not cancel the existing Google copy until the replacement has passed a restore test.</li></ul>
        </section>
    </main>
@endsection
