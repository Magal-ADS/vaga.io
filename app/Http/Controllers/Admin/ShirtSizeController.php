<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ShirtSize;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ShirtSizeController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', ShirtSize::class);

        return view('admin.shirts.sizes', [
            'sizes' => ShirtSize::query()->withTrashed()->withCount('shirtOrders')->orderBy('sort_order')->orderBy('label')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', ShirtSize::class);
        $data = $this->validateSize($request);
        $existing = ShirtSize::query()->withTrashed()->where('label', $data['label'])->first();

        if ($existing && ! $existing->trashed()) {
            throw ValidationException::withMessages(['label' => 'Este tamanho já está cadastrado.']);
        }

        if ($existing) {
            $existing->restore();
            $existing->update(['sort_order' => $data['sort_order']]);
            $size = $existing;
            $action = 'shirt_size.restored';
        } else {
            $size = ShirtSize::query()->create($data);
            $action = 'shirt_size.created';
        }

        $this->audit($request, $size, $action, null, $this->values($size));

        return back()->with('success', 'Tamanho salvo.');
    }

    public function update(Request $request, int $size): RedirectResponse
    {
        $record = ShirtSize::query()->findOrFail($size);
        Gate::authorize('update', $record);
        $data = $this->validateSize($request, $record);
        $before = $this->values($record);
        $record->update($data);
        $this->audit($request, $record, 'shirt_size.updated', $before, $this->values($record));

        return back()->with('success', 'Tamanho atualizado.');
    }

    public function destroy(Request $request, int $size): RedirectResponse
    {
        $record = ShirtSize::query()->findOrFail($size);
        Gate::authorize('delete', $record);
        $before = $this->values($record);
        $record->delete();
        $this->audit($request, $record, 'shirt_size.archived', $before, $this->values($record));

        return back()->with('success', 'Tamanho arquivado. Pedidos antigos continuam visíveis.');
    }

    public function restore(Request $request, int $size): RedirectResponse
    {
        $record = ShirtSize::query()->onlyTrashed()->findOrFail($size);
        Gate::authorize('update', $record);
        $before = $this->values($record);
        $record->restore();
        $this->audit($request, $record, 'shirt_size.restored', $before, $this->values($record));

        return back()->with('success', 'Tamanho reativado.');
    }

    private function validateSize(Request $request, ?ShirtSize $size = null): array
    {
        $request->merge(['label' => mb_strtoupper(trim((string) $request->input('label')))]);
        if (! $request->has('category')) {
            $request->merge(['category' => $size?->category ?? 'adulto']);
        }
        $unique = Rule::unique('shirt_sizes', 'label')->where('organization_id', app(TenantContext::class)->id());
        $unique = $size ? $unique->ignore($size->id) : $unique->whereNull('deleted_at');

        return $request->validate([
            'label' => ['required', 'string', 'max:20', $unique],
            'category' => ['required', Rule::in(['infantil', 'adulto'])],
            'sort_order' => ['required', 'integer', 'between:0,9999'],
        ], [
            'label.required' => 'Informe o tamanho.',
            'label.unique' => 'Este tamanho já está cadastrado ou arquivado.',
            'category.in' => 'Escolha infantil ou adulto para o tamanho.',
            'sort_order.required' => 'Informe a ordem de exibição.',
        ]);
    }

    private function values(ShirtSize $size): array
    {
        return ['label' => $size->label, 'category' => $size->category, 'sort_order' => $size->sort_order, 'archived' => $size->trashed()];
    }

    private function audit(Request $request, ShirtSize $size, string $action, ?array $before, array $after): void
    {
        AuditLog::query()->create([
            'user_id' => $request->user()->id,
            'auditable_type' => ShirtSize::class,
            'auditable_id' => $size->id,
            'action' => $action,
            'before_values' => $before,
            'after_values' => $after,
            'ip_address' => $request->ip(),
        ]);
    }
}
