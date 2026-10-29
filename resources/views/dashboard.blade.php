@extends('layouts.app')

@section('body')
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3 sm:px-6 lg:px-8">
            <div>
                <p class="font-semibold">Server Site Checker</p>
                <p class="text-xs text-slate-500">Read-only operational checks</p>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="text-sm font-medium text-slate-600 hover:text-slate-900">Sign out</button>
            </form>
        </div>
    </header>
    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <h1 class="text-xl font-semibold">Dashboard</h1>
        <p class="mt-2 text-sm text-slate-600">Checker configuration and snapshot results will appear here.</p>
    </main>
@endsection
