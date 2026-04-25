<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-medium uppercase tracking-[0.25em] text-primary">Wave 1</p>
                <h2 class="text-2xl font-semibold text-slate-900">Admin Token Packages</h2>
            </div>
            <div class="flex items-center gap-3">
                <div class="badge badge-outline badge-primary">{{ $tokenPackages->total() }} packages</div>
                @can('token_packages.create')
                    <a href="{{ route('admin.token-packages.create') }}" class="btn btn-primary btn-sm">Create package</a>
                @endcan
            </div>
        </div>
    </x-slot>

    <div class="space-y-6">
        @if (session('success'))
            <div class="alert alert-success shadow-sm">{{ session('success') }}</div>
        @endif

        <section class="card border border-base-300 bg-base-100 shadow-sm">
            <div class="card-body gap-4">
                <form method="GET" action="{{ route('admin.token-packages.index') }}" class="grid gap-4 lg:grid-cols-5">
                    <label class="form-control lg:col-span-2">
                        <span class="label-text text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Search</span>
                        <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Package ID, code, or name" class="input input-bordered w-full" />
                    </label>

                    <label class="form-control">
                        <span class="label-text text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Status</span>
                        <select name="status" class="select select-bordered w-full">
                            <option value="">All status</option>
                            @foreach($statuses as $status)
                                <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ $status }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="form-control">
                        <span class="label-text text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Sort</span>
                        <select name="sort" class="select select-bordered w-full">
                            <option value="updated_at" @selected($filters['sort'] === 'updated_at')>Updated at</option>
                            <option value="created_at" @selected($filters['sort'] === 'created_at')>Created at</option>
                            <option value="display_order" @selected($filters['sort'] === 'display_order')>Display order</option>
                            <option value="name" @selected($filters['sort'] === 'name')>Name</option>
                            <option value="code" @selected($filters['sort'] === 'code')>Code</option>
                            <option value="token_amount" @selected($filters['sort'] === 'token_amount')>Token amount</option>
                            <option value="price_amount" @selected($filters['sort'] === 'price_amount')>Price</option>
                            <option value="status" @selected($filters['sort'] === 'status')>Status</option>
                        </select>
                    </label>

                    <label class="form-control">
                        <span class="label-text text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Direction</span>
                        <select name="direction" class="select select-bordered w-full">
                            <option value="desc" @selected($filters['direction'] === 'desc')>Descending</option>
                            <option value="asc" @selected($filters['direction'] === 'asc')>Ascending</option>
                        </select>
                    </label>

                    <div class="flex items-end gap-3 lg:col-span-2">
                        <button type="submit" class="btn btn-primary">Apply filters</button>
                        <a href="{{ route('admin.token-packages.index') }}" class="btn btn-ghost">Reset</a>
                    </div>
                </form>
            </div>
        </section>

        <section class="card border border-base-300 bg-base-100 shadow-sm">
            <div class="card-body gap-4">
                <div class="overflow-x-auto">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Package</th>
                                <th>Status</th>
                                <th>Token</th>
                                <th>Price</th>
                                <th>Display order</th>
                                <th>Updated</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($tokenPackages as $tokenPackage)
                                <tr>
                                    <td class="font-mono text-xs text-slate-500">#{{ $tokenPackage->id }}</td>
                                    <td>
                                        <div class="font-semibold text-slate-900">{{ $tokenPackage->name }}</div>
                                        <div class="text-sm text-slate-500">{{ $tokenPackage->code }}</div>
                                    </td>
                                    <td>
                                        <span class="badge badge-sm {{ $tokenPackage->statusBadgeClass() }}">
                                            {{ $tokenPackage->status }}
                                        </span>
                                    </td>
                                    <td>{{ number_format($tokenPackage->token_amount, 0, ',', '.') }}</td>
                                    <td>{{ $tokenPackage->formattedPrice() }}</td>
                                    <td>{{ $tokenPackage->display_order ?? '-' }}</td>
                                    <td class="text-sm text-slate-500">{{ $tokenPackage->updated_at?->format('d M Y H:i') ?? '-' }}</td>
                                    <td>
                                        <a href="{{ route('admin.token-packages.show', $tokenPackage) }}" class="btn btn-ghost btn-sm">Detail</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8">
                                        <div class="rounded-2xl border border-dashed border-base-300 px-6 py-10 text-center text-sm text-slate-500">
                                            Tidak ada token package yang cocok dengan filter saat ini.
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div>
                    {{ $tokenPackages->links() }}
                </div>
            </div>
        </section>
    </div>
</x-app-layout>
