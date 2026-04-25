<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-medium uppercase tracking-[0.25em] text-primary">Commerce</p>
                <h2 class="text-2xl font-semibold text-slate-900">Create Token Package</h2>
            </div>
            <a href="{{ route('admin.token-packages.index') }}" class="btn btn-outline btn-sm">Back to packages</a>
        </div>
    </x-slot>

    <div class="grid gap-6 xl:grid-cols-[1.2fr_0.8fr]">
        <section class="card border border-base-300 bg-base-100 shadow-sm">
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-error shadow-sm">
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.token-packages.store') }}" class="grid gap-4 md:grid-cols-2">
                    @csrf

                    <label class="form-control">
                        <span class="label-text text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Code</span>
                        <input type="text" name="code" value="{{ old('code') }}" class="input input-bordered w-full" placeholder="BASIC-100" required />
                    </label>

                    <label class="form-control">
                        <span class="label-text text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Initial status</span>
                        <select name="status" class="select select-bordered w-full" required>
                            @foreach($initialStatuses as $status)
                                <option value="{{ $status }}" @selected(old('status', $initialStatuses[0]) === $status)>{{ $status }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="form-control md:col-span-2">
                        <span class="label-text text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Name</span>
                        <input type="text" name="name" value="{{ old('name') }}" class="input input-bordered w-full" placeholder="Paket Tryout Dasar" required />
                    </label>

                    <label class="form-control md:col-span-2">
                        <span class="label-text text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Description</span>
                        <textarea name="description" rows="4" class="textarea textarea-bordered w-full" placeholder="Deskripsi singkat package untuk kebutuhan admin internal.">{{ old('description') }}</textarea>
                    </label>

                    <label class="form-control">
                        <span class="label-text text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Token amount</span>
                        <input type="number" name="token_amount" value="{{ old('token_amount') }}" min="1" class="input input-bordered w-full" required />
                    </label>

                    <label class="form-control">
                        <span class="label-text text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Price amount</span>
                        <input type="number" name="price_amount" value="{{ old('price_amount') }}" min="1" class="input input-bordered w-full" required />
                    </label>

                    <label class="form-control">
                        <span class="label-text text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Price currency</span>
                        <input type="text" name="price_currency" value="{{ old('price_currency', 'IDR') }}" maxlength="3" class="input input-bordered w-full" required />
                    </label>

                    <label class="form-control">
                        <span class="label-text text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Display order</span>
                        <input type="number" name="display_order" value="{{ old('display_order') }}" min="0" class="input input-bordered w-full" />
                    </label>

                    <div class="md:col-span-2 flex items-center gap-3 pt-2">
                        <button type="submit" class="btn btn-primary">Create package</button>
                        <a href="{{ route('admin.token-packages.index') }}" class="btn btn-ghost">Cancel</a>
                    </div>
                </form>
            </div>
        </section>

        <aside class="space-y-6">
            <div class="card border border-base-300 bg-base-100 shadow-sm">
                <div class="card-body text-sm text-slate-600">
                    <h3 class="card-title">Wave 1 guardrails</h3>
                    <p>Package baru hanya boleh dibuat sebagai <code>DRAFT</code> atau <code>INACTIVE</code>. Aktivasi penjualan memakai flow status update terpisah agar transisi tetap eksplisit dan teraudit.</p>
                    <p>Harga dan jumlah token disimpan pada master package untuk kompatibilitas wave payment berikutnya tanpa membuat snapshot palsu pada tahap ini.</p>
                </div>
            </div>
        </aside>
    </div>
</x-app-layout>
