<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="corporate">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>403 Forbidden</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-base-200">
        <div class="hero min-h-screen px-4">
            <div class="hero-content text-center">
                <div class="max-w-md rounded-3xl border border-base-300 bg-base-100 p-10 shadow-xl">
                    <div class="badge badge-error badge-outline">403 Forbidden</div>
                    <h1 class="mt-4 text-3xl font-semibold">Akses tidak diizinkan</h1>
                    <p class="mt-3 text-sm leading-6 text-slate-500">Route admin ini memerlukan role atau permission yang belum dimiliki akun aktif saat ini.</p>
                    <div class="mt-6">
                        <a href="{{ auth()->check() ? route('admin.dashboard') : route('login') }}" class="btn btn-primary">Kembali</a>
                    </div>
                </div>
            </div>
        </div>
    </body>
</html>
