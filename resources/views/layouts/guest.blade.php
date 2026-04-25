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
    <body class="min-h-screen bg-slate-950 font-sans text-slate-100 antialiased">
        <div class="hero min-h-screen bg-[radial-gradient(circle_at_top,_rgba(56,189,248,0.18),_transparent_35%),linear-gradient(135deg,_#020617,_#111827_55%,_#1e293b)] px-4 py-10">
            <div class="hero-content w-full max-w-6xl flex-col gap-8 lg:flex-row lg:items-stretch">
                <div class="w-full max-w-xl rounded-3xl border border-white/10 bg-white/5 p-8 shadow-2xl shadow-cyan-950/30 backdrop-blur">
                    <p class="text-sm font-semibold uppercase tracking-[0.35em] text-cyan-300">Admin Panel</p>
                    <h1 class="mt-4 text-4xl font-semibold text-white">Fondasi operasional internal Sentosaku.</h1>
                    <p class="mt-4 text-base leading-7 text-slate-300">
                        Login admin memakai session Laravel Breeze, role dan permission Spatie, serta status akun yang divalidasi di backend.
                    </p>
                    <div class="mt-8 grid gap-4 sm:grid-cols-2">
                        <div class="rounded-2xl border border-white/10 bg-slate-900/60 p-4">
                            <div class="text-sm font-medium text-cyan-300">Security baseline</div>
                            <p class="mt-2 text-sm text-slate-300">Rate limit login, validasi status akun, dan audit auth event dasar.</p>
                        </div>
                        <div class="rounded-2xl border border-white/10 bg-slate-900/60 p-4">
                            <div class="text-sm font-medium text-cyan-300">Admin shell</div>
                            <p class="mt-2 text-sm text-slate-300">Blade + Tailwind + DaisyUI sebagai basis modul admin berikutnya.</p>
                        </div>
                    </div>
                </div>

                <div class="w-full max-w-md">
                    <div class="rounded-3xl border border-white/10 bg-base-100 p-6 shadow-2xl text-base-content">
                        {{ $slot }}
                    </div>
                </div>
            </div>
        </div>
    </body>
</html>
