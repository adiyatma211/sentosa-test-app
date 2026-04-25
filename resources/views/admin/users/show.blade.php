<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-medium uppercase tracking-[0.25em] text-primary">User Detail</p>
                <h2 class="text-2xl font-semibold text-slate-900">{{ $user->name }}</h2>
                <p class="text-sm text-slate-500">{{ $user->email }}</p>
            </div>
            <a href="{{ route('admin.users.index') }}" class="btn btn-outline btn-sm">Back to users</a>
        </div>
    </x-slot>

    <div class="space-y-6">
        @if (session('success'))
            <div class="alert alert-success shadow-sm">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-error shadow-sm">
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <div class="grid gap-6 xl:grid-cols-[1.3fr_0.9fr]">
            <section class="space-y-6">
                <div class="card border border-base-300 bg-base-100 shadow-sm">
                    <div class="card-body">
                        <h3 class="card-title">Profil</h3>
                        <div class="grid gap-4 md:grid-cols-2 text-sm">
                            <div>
                                <p class="text-xs uppercase tracking-[0.2em] text-slate-400">User ID</p>
                                <p class="mt-1 font-medium">#{{ $user->id }}</p>
                            </div>
                            <div>
                                <p class="text-xs uppercase tracking-[0.2em] text-slate-400">Status</p>
                                <p class="mt-1"><span class="badge badge-outline">{{ $user->status }}</span></p>
                            </div>
                            <div>
                                <p class="text-xs uppercase tracking-[0.2em] text-slate-400">Account type</p>
                                <p class="mt-1 font-medium">{{ $user->isAdmin() ? 'Admin internal' : 'User' }}</p>
                            </div>
                            <div>
                                <p class="text-xs uppercase tracking-[0.2em] text-slate-400">Joined</p>
                                <p class="mt-1 font-medium">{{ $user->created_at?->format('d M Y H:i') ?? '-' }}</p>
                            </div>
                            <div class="md:col-span-2">
                                <p class="text-xs uppercase tracking-[0.2em] text-slate-400">Roles</p>
                                <div class="mt-2 flex flex-wrap gap-2">
                                    @forelse($user->getRoleNames() as $role)
                                        <span class="badge badge-primary badge-outline">{{ $role }}</span>
                                    @empty
                                        <span class="text-slate-500">Tidak ada role admin.</span>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    @foreach($moduleSummaries as $label => $summary)
                        <div class="card border border-base-300 bg-base-100 shadow-sm">
                            <div class="card-body">
                                <h3 class="card-title text-base">{{ $label }}</h3>
                                <p class="text-sm text-slate-500">{{ $summary }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="card border border-base-300 bg-base-100 shadow-sm">
                    <div class="card-body">
                        <div class="flex items-center justify-between gap-3">
                            <h3 class="card-title">Status history</h3>
                            <span class="badge badge-ghost badge-sm">{{ $statusHistories->count() }} latest</span>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Changed at</th>
                                        <th>Before</th>
                                        <th>After</th>
                                        <th>Reason</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($statusHistories as $history)
                                        <tr>
                                            <td>{{ $history->created_at?->format('d M Y H:i') ?? '-' }}</td>
                                            <td>{{ $history->before_status ?? '-' }}</td>
                                            <td>{{ $history->after_status }}</td>
                                            <td class="max-w-xl whitespace-normal text-slate-500">{{ $history->reason ?: '-' }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-slate-500">Belum ada histori perubahan status.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                @can('users.audit_read')
                    <div class="card border border-base-300 bg-base-100 shadow-sm">
                        <div class="card-body">
                            <h3 class="card-title">Recent audit</h3>
                            <div class="overflow-x-auto">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>When</th>
                                            <th>Action</th>
                                            <th>Result</th>
                                            <th>Reason</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($auditLogs as $auditLog)
                                            <tr>
                                                <td>{{ $auditLog->created_at?->format('d M Y H:i') ?? '-' }}</td>
                                                <td>{{ $auditLog->action }}</td>
                                                <td>{{ $auditLog->result }}</td>
                                                <td class="max-w-xl whitespace-normal text-slate-500">{{ $auditLog->reason ?: '-' }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="text-slate-500">Belum ada audit log user pada wave ini.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                @endcan
            </section>

            <aside class="space-y-6">
                <div class="card border border-base-300 bg-base-100 shadow-sm">
                    <div class="card-body">
                        <h3 class="card-title">Status action</h3>
                        @if($canUpdateStatus)
                            <div
                                x-data="{
                                    status: @js(old('status', $user->status)),
                                    reason: @js(old('reason', '')),
                                    currentStatus: @js($user->status),
                                }"
                                class="space-y-4"
                            >
                                <form method="POST" action="{{ route('admin.users.status-update', $user) }}" class="space-y-4" x-ref="statusForm">
                                    @csrf
                                    @method('PATCH')

                                    <label class="form-control">
                                        <span class="label-text text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">New status</span>
                                        <select name="status" class="select select-bordered w-full" x-model="status">
                                            @foreach($statuses as $status)
                                                <option value="{{ $status }}">{{ $status }}</option>
                                            @endforeach
                                        </select>
                                    </label>

                                    <label class="form-control">
                                        <span class="label-text text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Reason</span>
                                        <textarea name="reason" rows="5" class="textarea textarea-bordered w-full" placeholder="Tuliskan alasan perubahan status secara singkat dan jelas." required x-model="reason">{{ old('reason') }}</textarea>
                                    </label>

                                    <div class="rounded-2xl border border-warning/30 bg-warning/10 px-4 py-3 text-sm text-slate-600">
                                        Perubahan status akan menulis histori status dan audit before/after setelah langkah konfirmasi eksplisit.
                                    </div>

                                    <button
                                        type="button"
                                        class="btn btn-primary w-full"
                                        :disabled="status === currentStatus || reason.trim().length < 10"
                                        @click="$refs.statusConfirm.showModal()"
                                    >
                                        Review status update
                                    </button>
                                </form>

                                <dialog class="modal" x-ref="statusConfirm">
                                    <div class="modal-box max-w-lg space-y-4">
                                        <h4 class="text-lg font-semibold text-slate-900">Konfirmasi perubahan status</h4>
                                        <div class="rounded-2xl border border-base-300 bg-base-200/60 p-4 text-sm">
                                            <div class="flex items-center justify-between gap-4">
                                                <span class="text-slate-500">Status saat ini</span>
                                                <span class="badge badge-outline" x-text="currentStatus"></span>
                                            </div>
                                            <div class="mt-3 flex items-center justify-between gap-4">
                                                <span class="text-slate-500">Status baru</span>
                                                <span class="badge badge-primary badge-outline" x-text="status"></span>
                                            </div>
                                        </div>
                                        <div>
                                            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Reason</p>
                                            <p class="mt-2 rounded-2xl border border-base-300 bg-base-200/60 px-4 py-3 text-sm text-slate-600" x-text="reason.trim() || '-' "></p>
                                        </div>
                                        <div class="modal-action">
                                            <form method="dialog">
                                                <button class="btn btn-ghost">Cancel</button>
                                            </form>
                                            <button type="button" class="btn btn-primary" @click="$refs.statusForm.submit()">Confirm update</button>
                                        </div>
                                    </div>
                                    <form method="dialog" class="modal-backdrop">
                                        <button>close</button>
                                    </form>
                                </dialog>
                            </div>
                        @else
                            <div class="rounded-2xl border border-base-300 bg-base-200 px-4 py-4 text-sm text-slate-500">
                                Status user ini tidak dapat diubah oleh actor saat ini. Guardrail backend tetap aktif walau tombol tidak tampil.
                            </div>
                        @endif
                    </div>
                </div>

                <div class="card border border-base-300 bg-base-100 shadow-sm">
                    <div class="card-body">
                        <h3 class="card-title">Primary admin role</h3>
                        @if($canUpdateRole)
                            <form method="POST" action="{{ route('admin.users.role-update', $user) }}" class="space-y-4">
                                @csrf
                                @method('PATCH')

                                <label class="form-control">
                                    <span class="label-text text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Primary role</span>
                                    <select name="role" class="select select-bordered w-full">
                                        @foreach($adminRoles as $role)
                                            <option value="{{ $role }}" @selected(old('role', $user->getRoleNames()->first()) === $role)>{{ $role }}</option>
                                        @endforeach
                                    </select>
                                </label>

                                <label class="form-control">
                                    <span class="label-text text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Reason</span>
                                    <textarea name="reason" rows="4" class="textarea textarea-bordered w-full" placeholder="Tuliskan alasan perubahan role admin." required>{{ old('reason') }}</textarea>
                                </label>

                                <div class="rounded-2xl border border-warning/30 bg-warning/10 px-4 py-3 text-sm text-slate-600">
                                    Flow wave 2 memakai satu primary admin role agar perubahan tetap sederhana, diaudit, dan tidak membuka multi-role management yang belum diperlukan.
                                </div>

                                <button type="submit" class="btn btn-secondary w-full">Update primary role</button>
                            </form>
                        @else
                            <div class="rounded-2xl border border-base-300 bg-base-200 px-4 py-4 text-sm text-slate-500">
                                Perubahan role admin internal hanya tersedia untuk superadmin pada akun admin internal lain yang memenuhi guardrail backend.
                            </div>
                        @endif
                    </div>
                </div>

                <div class="card border border-base-300 bg-base-100 shadow-sm">
                    <div class="card-body">
                        <h3 class="card-title">Password reset</h3>
                        @if($canTriggerPasswordReset)
                            <form method="POST" action="{{ route('admin.users.password-reset', $user) }}" class="space-y-4">
                                @csrf

                                <label class="form-control">
                                    <span class="label-text text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Reason</span>
                                    <textarea name="reason" rows="4" class="textarea textarea-bordered w-full" placeholder="Tuliskan alasan recovery akses admin internal." required>{{ old('reason') }}</textarea>
                                </label>

                                <label class="form-control">
                                    <span class="label-text text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Ticket / reference</span>
                                    <input type="text" name="reference_id" value="{{ old('reference_id') }}" class="input input-bordered w-full" placeholder="Mis. INC-2048 / SOP-RESET-01" required>
                                </label>

                                <div class="rounded-2xl border border-error/20 bg-error/5 px-4 py-3 text-sm text-slate-600">
                                    Sistem akan mengirim link reset sekali pakai ke email terdaftar. Password lama tidak pernah ditampilkan di admin panel.
                                </div>

                                <button type="submit" class="btn btn-error w-full">Trigger secure reset link</button>
                            </form>
                        @else
                            <div class="rounded-2xl border border-base-300 bg-base-200 px-4 py-4 text-sm text-slate-500">
                                Reset password via admin hanya tersedia untuk superadmin pada akun admin internal aktif lain dan tetap memakai token reset Laravel yang aman.
                            </div>
                        @endif
                    </div>
                </div>

                <div class="card border border-base-300 bg-base-100 shadow-sm">
                    <div class="card-body text-sm text-slate-500">
                        <h3 class="card-title">Wave notes</h3>
                        <p>Wave 2 menambahkan role update admin internal, trigger secure password reset, dan konfirmasi eksplisit untuk status update.</p>
                        <p>Histori payment, token, attempt, dan report masih ditampilkan sebagai summary read-only foundation.</p>
                    </div>
                </div>
            </aside>
        </div>
    </div>
</x-app-layout>
