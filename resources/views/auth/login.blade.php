@extends('layouts.app')

@section('body')
    <main class="flex min-h-screen items-center justify-center px-4 py-12">
        <section class="w-full max-w-sm">
            <div class="mb-6">
                <p class="text-sm font-medium text-slate-500">Server Site Checker</p>
                <h1 class="mt-1 text-2xl font-semibold">Sign in</h1>
            </div>

            <form method="POST" action="{{ route('login') }}" class="space-y-4 border border-slate-200 bg-white p-6 shadow-sm">
                @csrf
                <div>
                    <label for="email" class="block text-sm font-medium">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email" class="mt-1 block w-full border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none">
                    @error('email')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password" class="block text-sm font-medium">Password</label>
                    <input id="password" name="password" type="password" required autocomplete="current-password" class="mt-1 block w-full border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none">
                    @error('password')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-700">
                    <input name="remember" type="checkbox" value="1" class="border-slate-300"> Remember me
                </label>
                <button type="submit" class="w-full bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Sign in</button>
            </form>
        </section>
    </main>
@endsection
