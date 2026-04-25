<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-medium uppercase tracking-[0.25em] text-primary">Package Detail</p>
                <h2 class="text-2xl font-semibold text-slate-900">{{ $tokenPackage->name }}</h2>
                <p class="text-sm text-slate-500">{{ $tokenPackage->code }}</p>
            </div>
            <a href="{{ route('admin.token-packages.index') }}" class="btn btn-outline btn-sm">Back to packages</a>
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

        <div class="grid gap-6 xl:grid-cols-[1.2fr_0.8fr]">
            <section class="space-y-6">
                <div class="card border border-base-300 bg-base-100 shadow-sm">
                    <div class="card-body">
                        <div class="grid gap-4 text-sm md:grid-cols-2">
                            <div>
                                <p class="text-xs uppercase tracking-[0.2em] text-slate-400">Package ID</p>
                                <p class="mt-1 font-medium">#{{ $tokenPackage->id }}</p>
                            </div>
                            <div>
                                <p class="text-xs uppercase tracking-[0.2em] text-slate-400">Status</p>
                                <p class="mt-1">
                                    <span class="badge {{ $tokenPackage->statusBadgeClass() }}">{{ $tokenPackage->status }}</span>
                                </p>
                            </div>
                            <div>
                                <p class="text-xs uppercase tracking-[0.2em] text-slate-400">Token amount</p>
                                <p class="mt-1 font-medium">{{ number_format($tokenPackage->token_amount, 0, ',', '.') }}</p>
                            </div>
                            <div>
                                <p class="text-xs uppercase tracking-[0.2em] text-slate-400">Price</p>
                                <p class="mt-1 font-medium">{{ $tokenPackage->formattedPrice() }}</p>
                            </div>
                            <div>
                                <p class="text-xs uppercase tracking-[0.2em] text-slate-400">Display order</p>
                                <p class="mt-1 font-medium">{{ $tokenPackage->display_order ?? '-' }}</p>
                            </div>
                            <div>
                                <p class="text-xs uppercase tracking-[0.2em] text-slate-400">Available for purchase</p>
                                <p class="mt-1 font-medium">{{ $tokenPackage->isPurchasable() ? 'Yes' : 'No' }}</p>
                            </div>
                            <div class="md:col-span-2">
                                <p class="text-xs uppercase tracking-[0.2em] text-slate-400">Description</p>
                                <p class="mt-1 whitespace-pre-line text-slate-600">{{ $tokenPackage->description ?: '-' }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                @can('token_packages.update')
                    <div class="card border border-base-300 bg-base-100 shadow-sm">
                        <div class="card-body">
                            <div class="flex items-center justify-between gap-3">
                                <h3 class="card-title">Edit metadata</h3>
                                @if($tokenPackage->isArchived())
                                    <span class="badge badge-neutral">Read only</span>
                                @endif
                            </div>

                            @if($tokenPackage->isArchived())
                                <div class="rounded-2xl border border-base-300 bg-base-200 px-4 py-4 text-sm text-slate-500">
                                    Package yang sudah <code>ARCHIVED</code> diperlakukan sebagai final state operasional dan tidak dapat diedit lagi pada wave ini.
                                </div>
                            @else
                                <form method="POST" action="{{ route('admin.token-packages.update', $tokenPackage) }}" class="grid gap-4 md:grid-cols-2">
                                    @csrf
                                    @method('PATCH')

                                    <label class="form-control md:col-span-2">
                                        <span class="label-text text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Code</span>
                                        <input type="text" value="{{ $tokenPackage->code }}" class="input input-bordered w-full" disabled />
                                    </label>

                                    <label class="form-control md:col-span-2">
                                        <span class="label-text text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Name</span>
                                        <input type="text" name="name" value="{{ old('name', $tokenPackage->name) }}" class="input input-bordered w-full" required />
                                    </label>

                                    <label class="form-control md:col-span-2">
                                        <span class="label-text text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Description</span>
                                        <textarea name="description" rows="4" class="textarea textarea-bordered w-full" placeholder="Deskripsi singkat package untuk kebutuhan admin internal.">{{ old('description', $tokenPackage->description) }}</textarea>
                                    </label>

                                    <label class="form-control">
                                        <span class="label-text text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Token amount</span>
                                        <input type="number" name="token_amount" value="{{ old('token_amount', $tokenPackage->token_amount) }}" min="1" class="input input-bordered w-full" required />
                                    </label>

                                    <label class="form-control">
                                        <span class="label-text text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Price amount</span>
                                        <input type="number" name="price_amount" value="{{ old('price_amount', $tokenPackage->price_amount) }}" min="1" class="input input-bordered w-full" required />
                                    </label>

                                    <label class="form-control">
                                        <span class="label-text text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Price currency</span>
                                        <input type="text" name="price_currency" value="{{ old('price_currency', $tokenPackage->price_currency) }}" maxlength="3" class="input input-bordered w-full" required />
                                    </label>

                                    <label class="form-control">
                                        <span class="label-text text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Display order</span>
                                        <input type="number" name="display_order" value="{{ old('display_order', $tokenPackage->display_order) }}" min="0" class="input input-bordered w-full" />
                                    </label>

                                    <div class="md:col-span-2">
                                        <button type="submit" class="btn btn-primary">Save metadata</button>
                                    </div>
                                </form>
                            @endif
                        </div>
                    </div>
                @endcan

                @can('audit_logs.read')
                    <div class="card border border-base-300 bg-base-100 shadow-sm">
                        <div class="card-body">
                            <div class="flex items-center justify-between gap-3">
                                <h3 class="card-title">Recent audit</h3>
                                <span class="badge badge-ghost badge-sm">{{ $auditLogs->count() }} latest</span>
                            </div>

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
                                                <td colspan="4" class="text-slate-500">Belum ada audit log token package pada wave ini.</td>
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
                @can('token_packages.status_update')
                    <div class="card border border-base-300 bg-base-100 shadow-sm">
                        <div class="card-body">
                            <h3 class="card-title">Status action</h3>

                            <div class="rounded-2xl border border-base-300 bg-base-200/60 p-4 text-sm text-slate-600">
                                <p class="font-semibold text-slate-800">Allowed transitions from {{ $tokenPackage->status }}</p>
                                <div class="mt-3 flex flex-wrap gap-2">
                                    @forelse($allowedStatusTransitions as $status)
                                        <span class="badge badge-outline">{{ $status }}</span>
                                    @empty
                                        <span class="text-slate-500">Tidak ada transisi lanjutan. Final state.</span>
                                    @endforelse
                                </div>
                            </div>

                            <form method="POST" action="{{ route('admin.token-packages.status-update', $tokenPackage) }}" class="space-y-4">
                                @csrf
                                @method('PATCH')

                                <label class="form-control">
                                    <span class="label-text text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">New status</span>
                                    <select name="status" class="select select-bordered w-full" required>
                                        <option value="">Select next status</option>
                                        @foreach($allowedStatusTransitions as $status)
                                            <option value="{{ $status }}" @selected(old('status') === $status)>{{ $status }}</option>
                                        @endforeach
                                    </select>
                                </label>

                                <label class="form-control">
                                    <span class="label-text text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Reason</span>
                                    <textarea name="reason" rows="4" class="textarea textarea-bordered w-full" placeholder="Tuliskan alasan perubahan status package." required>{{ old('reason') }}</textarea>
                                </label>

                                <div class="rounded-2xl border border-warning/30 bg-warning/10 px-4 py-3 text-sm text-slate-600">
                                    Perubahan status memakai whitelist transisi backend: <code>DRAFT</code> hanya dapat menjadi <code>ACTIVE</code>, <code>INACTIVE</code>, atau <code>ARCHIVED</code>; <code>ACTIVE</code> hanya dapat menjadi <code>INACTIVE</code>; <code>INACTIVE</code> dapat kembali <code>ACTIVE</code> atau menjadi <code>ARCHIVED</code>; <code>ARCHIVED</code> adalah final state.
                                </div>

                                <button type="submit" class="btn btn-secondary w-full" @disabled(empty($allowedStatusTransitions))>Update status</button>
                            </form>
                        </div>
                    </div>
                @endcan

                <div class="card border border-base-300 bg-base-100 shadow-sm">
                    <div class="card-body text-sm text-slate-500">
                        <h3 class="card-title">Wave notes</h3>
                        <p>Wave 1 hanya mengelola master token package dan lifecycle admin internal. Integrasi payment, checkout, dan package snapshot transaksi belum diaktifkan.</p>
                        <p>Kode package dibuat stabil pada create flow dan sengaja tidak diedit lagi agar kompatibilitas integrasi berikutnya tetap sederhana.</p>
                    </div>
                </div>
            </aside>
        </div>
    </div>
</x-app-layout>
