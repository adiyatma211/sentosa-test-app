<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-medium uppercase tracking-[0.25em] text-primary">Foundation Wave</p>
                <h2 class="text-2xl font-semibold text-slate-900">Admin Dashboard</h2>
            </div>
            <div class="badge badge-outline badge-primary">Phase 0 placeholder</div>
        </div>
    </x-slot>

    <div class="grid gap-6 xl:grid-cols-[2fr_1fr]">
        <section class="grid gap-6 md:grid-cols-2">
            <div class="card border border-base-300 bg-base-100 shadow-sm">
                <div class="card-body">
                    <p class="text-sm uppercase tracking-[0.25em] text-slate-400">Access</p>
                    <h3 class="card-title">Session auth is active</h3>
                    <p class="text-sm text-slate-500">Area admin memakai auth web, validasi status akun, dan role admin berbasis Spatie.</p>
                </div>
            </div>

            <div class="card border border-base-300 bg-base-100 shadow-sm">
                <div class="card-body">
                    <p class="text-sm uppercase tracking-[0.25em] text-slate-400">Authorization</p>
                    <h3 class="card-title">Permission registry is seeded</h3>
                    <p class="text-sm text-slate-500">Role minimum `superadmin` dan `admin_operasional` sudah disiapkan untuk modul berikutnya.</p>
                </div>
            </div>

            <div class="card border border-base-300 bg-base-100 shadow-sm md:col-span-2">
                <div class="card-body">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h3 class="card-title">Roadmap modul berikutnya</h3>
                            <p class="text-sm text-slate-500">Shell ini sengaja minimal tetapi siap dipakai untuk users, commerce, question bank, tests, reports, dan audit.</p>
                        </div>
                        <a href="{{ route('profile.edit') }}" class="btn btn-outline btn-sm">Open profile</a>
                    </div>

                    <div class="mt-2 overflow-x-auto">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Module</th>
                                    <th>Status</th>
                                    <th>Notes</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>Users</td>
                                    <td><span class="badge badge-success badge-sm">Wave 1 ready</span></td>
                                    <td>List, detail, status update, audit, dan guardrail dasar sudah tersedia.</td>
                                </tr>
                                <tr>
                                    <td>Commerce</td>
                                    <td><span class="badge badge-warning badge-sm">Next wave</span></td>
                                    <td>Permission key untuk token packages dan payments sudah tersedia.</td>
                                </tr>
                                <tr>
                                    <td>Audit</td>
                                    <td><span class="badge badge-success badge-sm">Ready base</span></td>
                                    <td>Audit auth dan access-denied dasar sudah bisa ditulis.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>

        <aside class="space-y-6">
            <div class="card border border-base-300 bg-base-100 shadow-sm">
                <div class="card-body">
                    <h3 class="card-title">Current actor</h3>
                    <div class="space-y-2 text-sm">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-slate-500">Name</span>
                            <span class="font-medium">{{ auth()->user()->name }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-slate-500">Status</span>
                            <span class="badge badge-success badge-sm">{{ auth()->user()->status }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-slate-500">Roles</span>
                            <span class="text-right font-medium">{{ auth()->user()->getRoleNames()->join(', ') ?: '-' }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="alert border border-info/20 bg-info/10 text-sm text-info-content shadow-sm">
                <span>Gunakan `php artisan db:seed` dengan env `ADMIN_INITIAL_*` untuk provisioning superadmin di non-local environment.</span>
            </div>
        </aside>
    </div>
</x-app-layout>
