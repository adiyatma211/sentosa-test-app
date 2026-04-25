<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-medium uppercase tracking-[0.25em] text-primary">Wave 1</p>
                <h2 class="text-2xl font-semibold text-slate-900">Admin Users</h2>
            </div>
            <div class="badge badge-outline badge-primary">{{ $users->total() }} users</div>
        </div>
    </x-slot>

    <div class="space-y-6">
        <section class="card border border-base-300 bg-base-100 shadow-sm">
            <div class="card-body gap-4">
                <form method="GET" action="{{ route('admin.users.index') }}" class="grid gap-4 lg:grid-cols-5">
                    <label class="form-control lg:col-span-2">
                        <span class="label-text text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Search</span>
                        <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Name, email, or user ID" class="input input-bordered w-full" />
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
                        <span class="label-text text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Role</span>
                        <select name="role" class="select select-bordered w-full">
                            <option value="">All roles</option>
                            @foreach($availableRoles as $role)
                                <option value="{{ $role }}" @selected($filters['role'] === $role)>{{ $role }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="form-control">
                        <span class="label-text text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Account type</span>
                        <select name="account_type" class="select select-bordered w-full">
                            <option value="all" @selected($filters['account_type'] === 'all')>All</option>
                            <option value="admin" @selected($filters['account_type'] === 'admin')>Admin</option>
                            <option value="user" @selected($filters['account_type'] === 'user')>User</option>
                        </select>
                    </label>

                    <label class="form-control">
                        <span class="label-text text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Sort</span>
                        <select name="sort" class="select select-bordered w-full">
                            <option value="created_at" @selected($filters['sort'] === 'created_at')>Created at</option>
                            <option value="name" @selected($filters['sort'] === 'name')>Name</option>
                            <option value="email" @selected($filters['sort'] === 'email')>Email</option>
                            <option value="status" @selected($filters['sort'] === 'status')>Status</option>
                            <option value="last_login_at" @selected($filters['sort'] === 'last_login_at')>Last login</option>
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
                        <a href="{{ route('admin.users.index') }}" class="btn btn-ghost">Reset</a>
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
                                <th>User</th>
                                <th>Roles</th>
                                <th>Type</th>
                                <th>Status</th>
                                <th>Joined</th>
                                <th>Last login</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($users as $user)
                                <tr>
                                    <td class="font-mono text-xs text-slate-500">#{{ $user->id }}</td>
                                    <td>
                                        <div class="font-semibold text-slate-900">{{ $user->name }}</div>
                                        <div class="text-sm text-slate-500">{{ $user->email }}</div>
                                    </td>
                                    <td>
                                        <div class="flex flex-wrap gap-1">
                                            @forelse($user->getRoleNames() as $role)
                                                <span class="badge badge-ghost badge-sm">{{ $role }}</span>
                                            @empty
                                                <span class="text-sm text-slate-400">-</span>
                                            @endforelse
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge {{ $user->isAdmin() ? 'badge-primary badge-outline' : 'badge-ghost' }} badge-sm">
                                            {{ $user->isAdmin() ? 'Admin' : 'User' }}
                                        </span>
                                    </td>
                                    <td><span class="badge badge-outline badge-sm">{{ $user->status }}</span></td>
                                    <td class="text-sm text-slate-500">{{ $user->created_at?->format('d M Y H:i') ?? '-' }}</td>
                                    <td class="text-sm text-slate-500">{{ $user->last_login_at?->format('d M Y H:i') ?? '-' }}</td>
                                    <td>
                                        <a href="{{ route('admin.users.show', $user) }}" class="btn btn-ghost btn-sm">Detail</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8">
                                        <div class="rounded-2xl border border-dashed border-base-300 px-6 py-10 text-center text-sm text-slate-500">
                                            Tidak ada user yang cocok dengan filter saat ini.
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div>
                    {{ $users->links() }}
                </div>
            </div>
        </section>
    </div>
</x-app-layout>
