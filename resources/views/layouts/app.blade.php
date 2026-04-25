<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="corporate">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600;700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-base-200 font-sans antialiased text-base-content">
        <div class="drawer lg:drawer-open">
            <input id="admin-sidebar" type="checkbox" class="drawer-toggle" />

            <div class="drawer-content min-h-screen">
                @include('layouts.navigation')

                @isset($header)
                    <header class="border-b border-base-300 bg-base-100/80 px-4 py-4 backdrop-blur sm:px-6 lg:px-8">
                        {{ $header }}
                    </header>
                @endisset

                <main class="px-4 py-6 sm:px-6 lg:px-8">
                    {{ $slot }}
                </main>
            </div>

            <div class="drawer-side z-40">
                <label for="admin-sidebar" class="drawer-overlay"></label>
                <aside class="min-h-full w-80 border-r border-base-300 bg-base-100">
                    <div class="flex items-center gap-3 border-b border-base-300 px-6 py-5">
                        <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-primary text-primary-content shadow-lg">SA</div>
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.3em] text-primary">Sentosaku</p>
                            <h1 class="text-lg font-semibold">Admin Panel</h1>
                        </div>
                    </div>

                    <div class="px-4 py-5">
                        <ul class="menu gap-2 rounded-box bg-base-100 p-0 text-sm">
                            <li>
                                <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                                    Dashboard
                                </a>
                            </li>
                            @if(auth()->user()->can('users.read'))
                                <li>
                                    <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                                        Users
                                    </a>
                                </li>
                            @endif
                            @if(auth()->user()->can('token_packages.read'))
                                <li>
                                    <a href="{{ route('admin.token-packages.index') }}" class="{{ request()->routeIs('admin.token-packages.*') ? 'active' : '' }}">
                                        Token Packages
                                    </a>
                                </li>
                            @endif
                            @if(auth()->user()->can('payments.read'))
                                <li><span class="opacity-70">Payments <span class="badge badge-ghost badge-sm">Soon</span></span></li>
                            @endif
                            @if(auth()->user()->can('questions.read') || auth()->user()->can('tests.read'))
                                <li><span class="opacity-70">Question Bank & Tests <span class="badge badge-ghost badge-sm">Soon</span></span></li>
                            @endif
                            @if(auth()->user()->can('attempts.read') || auth()->user()->can('reports.read'))
                                <li><span class="opacity-70">Attempts & Reports <span class="badge badge-ghost badge-sm">Soon</span></span></li>
                            @endif
                            @if(auth()->user()->can('exports.read') || auth()->user()->can('audit_logs.read'))
                                <li><span class="opacity-70">Export & Audit <span class="badge badge-ghost badge-sm">Soon</span></span></li>
                            @endif
                        </ul>
                    </div>
                </aside>
            </div>
        </div>
    </body>
</html>
