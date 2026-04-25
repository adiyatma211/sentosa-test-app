<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminTokenPackageIndexRequest;
use App\Http\Requests\AdminTokenPackageStoreRequest;
use App\Http\Requests\AdminTokenPackageUpdateRequest;
use App\Models\AuditLog;
use App\Models\TokenPackage;
use App\Support\AdminAudit;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class TokenPackageController extends Controller
{
    public function index(AdminTokenPackageIndexRequest $request): View
    {
        $filters = $request->validated();
        $sort = $filters['sort'] ?? 'updated_at';
        $direction = $filters['direction'] ?? 'desc';

        $tokenPackages = TokenPackage::query()
            ->when($filters['q'] ?? null, function (Builder $query, string $search): void {
                $normalizedSearch = strtoupper($search);

                $query->where(function (Builder $nestedQuery) use ($normalizedSearch, $search): void {
                    if (is_numeric($search)) {
                        $nestedQuery->orWhereKey((int) $search);
                    }

                    $nestedQuery
                        ->orWhere('code', $normalizedSearch)
                        ->orWhere('name', 'like', "%{$search}%");
                });
            })
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->orderBy($sort, $direction)
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.token-packages.index', [
            'filters' => [
                'direction' => $direction,
                'q' => $filters['q'] ?? null,
                'sort' => $sort,
                'status' => $filters['status'] ?? null,
            ],
            'statuses' => TokenPackage::availableStatuses(),
            'tokenPackages' => $tokenPackages,
        ]);
    }

    public function create(): View
    {
        return view('admin.token-packages.create', [
            'initialStatuses' => TokenPackage::creatableStatuses(),
        ]);
    }

    public function store(AdminTokenPackageStoreRequest $request): RedirectResponse
    {
        $actor = $request->user();

        $tokenPackage = TokenPackage::query()->create([
            ...$request->validated(),
            'created_by' => $actor?->id,
            'updated_by' => $actor?->id,
        ]);

        AdminAudit::log('admin.token_packages.create', [
            'actor_id' => $actor?->id,
            'target_type' => TokenPackage::class,
            'target_id' => (string) $tokenPackage->getKey(),
            'after' => $this->auditPayload($tokenPackage),
        ], $request);

        return redirect()
            ->route('admin.token-packages.show', $tokenPackage)
            ->with('success', 'Token package berhasil dibuat.');
    }

    public function show(TokenPackage $tokenPackage): View
    {
        $actor = request()->user();

        $auditLogs = collect();

        if ($actor?->can('audit_logs.read')) {
            $auditLogs = AuditLog::query()
                ->where('target_type', TokenPackage::class)
                ->where('target_id', (string) $tokenPackage->getKey())
                ->latest('created_at')
                ->limit(10)
                ->get();
        }

        return view('admin.token-packages.show', [
            'allowedStatusTransitions' => $tokenPackage->allowedNextStatuses(),
            'auditLogs' => $auditLogs,
            'tokenPackage' => $tokenPackage,
        ]);
    }

    public function update(AdminTokenPackageUpdateRequest $request, TokenPackage $tokenPackage): RedirectResponse
    {
        if ($tokenPackage->isArchived()) {
            throw ValidationException::withMessages([
                'name' => 'Token package berstatus ARCHIVED tidak dapat diperbarui.',
            ]);
        }

        $actor = $request->user();
        $validated = $request->validated();
        $before = $this->auditPayload($tokenPackage);

        $tokenPackage->fill($validated);

        if (! $tokenPackage->isDirty(array_keys($validated))) {
            return redirect()
                ->route('admin.token-packages.show', $tokenPackage)
                ->with('success', 'Tidak ada perubahan metadata package.');
        }

        $tokenPackage->updated_by = $actor?->id;
        $tokenPackage->save();

        AdminAudit::log('admin.token_packages.update', [
            'actor_id' => $actor?->id,
            'target_type' => TokenPackage::class,
            'target_id' => (string) $tokenPackage->getKey(),
            'before' => $before,
            'after' => $this->auditPayload($tokenPackage),
        ], $request);

        return redirect()
            ->route('admin.token-packages.show', $tokenPackage)
            ->with('success', 'Token package berhasil diperbarui.');
    }

    protected function auditPayload(TokenPackage $tokenPackage): array
    {
        return [
            'code' => $tokenPackage->code,
            'description' => $tokenPackage->description,
            'display_order' => $tokenPackage->display_order,
            'name' => $tokenPackage->name,
            'price_amount' => $tokenPackage->price_amount,
            'price_currency' => $tokenPackage->price_currency,
            'status' => $tokenPackage->status,
            'token_amount' => $tokenPackage->token_amount,
        ];
    }
}
