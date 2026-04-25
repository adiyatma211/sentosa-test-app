<x-guest-layout>
    <div class="mb-6">
        <h2 class="text-2xl font-semibold text-slate-900">Admin Login</h2>
        <p class="mt-2 text-sm text-slate-500">Masuk ke area admin internal dengan akun yang aktif.</p>
    </div>

    <x-auth-session-status class="mb-4 alert alert-success text-sm" :status="session('status')" />

    <form method="POST" action="{{ $adminLoginRoute ?? route('login') }}" class="space-y-5">
        @csrf

        <div>
            <label for="email" class="label px-0 pb-1">
                <span class="label-text font-medium text-slate-700">Email</span>
            </label>
            <input id="email" class="input input-bordered w-full" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2 text-error" />
        </div>

        <div>
            <label for="password" class="label px-0 pb-1">
                <span class="label-text font-medium text-slate-700">Password</span>
            </label>
            <input id="password" class="input input-bordered w-full" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2 text-error" />
        </div>

        <div class="flex items-center justify-between gap-4">
            <label for="remember_me" class="label cursor-pointer justify-start gap-3 px-0">
                <input id="remember_me" type="checkbox" class="checkbox checkbox-primary checkbox-sm" name="remember">
                <span class="label-text text-slate-600">Remember me</span>
            </label>

            @if (Route::has('password.request'))
                <a class="link link-hover text-sm text-slate-500" href="{{ route('password.request') }}">
                    Forgot password?
                </a>
            @endif
        </div>

        <button type="submit" class="btn btn-primary w-full">Log in</button>
    </form>
</x-guest-layout>
