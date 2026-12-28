@props(['title' => null, 'narrow' => false, 'wide' => false, 'description' => null, 'canonical' => null, 'noindex' => false])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark">
    <meta name="theme-color" content="#111113">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    @if ($description)<meta name="description" content="{{ $description }}">
    <meta property="og:description" content="{{ $description }}">@endif
    <meta property="og:title" content="{{ $title ?? config('app.name') }}">
    @if ($canonical)<link rel="canonical" href="{{ $canonical }}">@endif
    @if ($noindex || request()->is('account*', 'admin*'))<meta name="robots" content="noindex">@endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-3 focus:top-3 focus:z-10 focus:bg-surface focus:p-3">Skip to content</a>
    <header class="border-b border-line bg-surface">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-x-6 px-4 py-2">
            <a href="{{ route('home') }}" class="font-display py-2 text-2xl no-underline">{{ config('app.name') }}</a>
            <nav aria-label="Main" class="flex flex-wrap items-center gap-x-2">
                <a class="nav-link" href="{{ route('browse') }}">Browse</a>
                <a class="nav-link" href="{{ route('safety') }}">Safety</a>
                @auth
                    <a class="nav-link" href="{{ route('account.listings.index') }}">My listings</a>
                    <a class="nav-link" href="{{ route('account.agency') }}">Agency</a>
                    <a class="nav-link" href="{{ route('account') }}">Account</a>
                    <a class="nav-link" href="{{ route('account.security') }}">Security</a>
                    @can('admin.access')
                        <a class="nav-link" href="{{ route('admin.dashboard') }}">Admin</a>
                    @endcan
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="nav-link cursor-pointer">Sign out</button>
                    </form>
                @else
                    <a class="nav-link" href="{{ route('login') }}">Sign in</a>
                    <a class="btn" href="{{ route('register') }}">Post a listing</a>
                @endauth
            </nav>
        </div>
    </header>

    <main id="main" class="mx-auto w-full flex-1 px-4 py-8 sm:py-12 {{ $narrow ? 'max-w-md' : ($wide ? 'max-w-7xl' : 'max-w-5xl') }}">
        @if (session('status'))
            @php($fortifyStatus = [
                'two-factor-authentication-enabled' => 'Scan the code below, then confirm it to finish.',
                'two-factor-authentication-confirmed' => 'Two-factor authentication is on.',
                'two-factor-authentication-disabled' => 'Two-factor authentication is off.',
                'recovery-codes-generated' => 'New recovery codes created.',
                'password-updated' => 'Password updated.',
                'verification-link-sent' => 'A new verification link has been sent.',
            ])
            <p role="status" class="mb-6 rounded-control border border-success bg-surface p-3 text-sm">{{ $fortifyStatus[session('status')] ?? session('status') }}</p>
        @endif
        @if ($errors->any())
            <div role="alert" class="mb-6 rounded-control border border-danger bg-surface p-3 text-sm text-danger">
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        {{ $slot }}
    </main>

    <footer class="border-t border-line px-4 py-6 text-center text-sm text-muted">
        <nav aria-label="Footer" class="flex flex-wrap justify-center gap-x-2">
            <a class="nav-link" href="{{ route('about') }}">About</a>
            <a class="nav-link" href="{{ route('faq') }}">Questions</a>
            <a class="nav-link" href="{{ route('safety') }}">Safety</a>
            <a class="nav-link" href="{{ route('cookies') }}">Cookies</a>
            @foreach ($footerPages as $page)<a class="nav-link" href="{{ route('page', $page->slug) }}">{{ $page->title }}</a>@endforeach
        </nav>
        <p class="mt-2">For adults aged 18 and over.</p>
    </footer>
</body>
</html>
