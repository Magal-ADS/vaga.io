<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAdminUserRequest;
use App\Http\Requests\UpdateAdminUserRequest;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', User::class);

        return view('admin.users.index', [
            'users' => User::query()->withTrashed()->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('admin.users.form', ['user' => null]);
    }

    public function store(StoreAdminUserRequest $request): RedirectResponse
    {
        Gate::authorize('create', User::class);
        $data = $request->validated();

        DB::transaction(function () use ($request, $data): void {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => UserRole::Admin,
            ]);

            $this->audit($request, $user, 'admin.created', null, $this->auditValues($user));
        });

        return redirect()->route('admin.users.index')->with('success', 'Administrador criado. Ele já pode entrar com o e-mail e a senha cadastrados.');
    }

    public function edit(int $user): View
    {
        $record = User::query()->findOrFail($user);
        Gate::authorize('update', $record);

        return view('admin.users.form', ['user' => $record]);
    }

    public function update(UpdateAdminUserRequest $request, int $user): RedirectResponse
    {
        $record = User::query()->findOrFail($user);
        Gate::authorize('update', $record);
        $data = $request->validated();

        DB::transaction(function () use ($request, $record, $data): void {
            $before = $this->auditValues($record);
            $passwordChanged = filled($data['password'] ?? null);
            $record->update([
                'name' => $data['name'],
                'email' => $data['email'],
                ...($passwordChanged ? ['password' => $data['password']] : []),
            ]);

            $this->audit($request, $record, 'admin.updated', $before, $this->auditValues($record) + ['password_changed' => $passwordChanged]);
        });

        return redirect()->route('admin.users.index')->with('success', 'Dados do administrador atualizados.');
    }

    public function destroy(Request $request, int $user): RedirectResponse
    {
        $record = User::query()->findOrFail($user);
        Gate::authorize('delete', $record);

        DB::transaction(function () use ($request, $record): void {
            $before = $this->auditValues($record);
            $record->delete();
            $this->audit($request, $record, 'admin.deactivated', $before, $this->auditValues($record));
        });

        return redirect()->route('admin.users.index')->with('success', 'Acesso desativado.');
    }

    public function restore(Request $request, int $user): RedirectResponse
    {
        $record = User::query()->withTrashed()->findOrFail($user);
        abort_unless($record->trashed(), 404);
        Gate::authorize('restore', $record);

        DB::transaction(function () use ($request, $record): void {
            $before = $this->auditValues($record);
            $record->restore();
            $this->audit($request, $record, 'admin.reactivated', $before, $this->auditValues($record));
        });

        return redirect()->route('admin.users.index')->with('success', 'Acesso reativado.');
    }

    private function audit(Request $request, User $user, string $action, ?array $before, array $after): void
    {
        AuditLog::query()->create([
            'user_id' => $request->user()->id,
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
            'action' => $action,
            'before_values' => $before,
            'after_values' => $after,
            'ip_address' => $request->ip(),
        ]);
    }

    private function auditValues(User $user): array
    {
        return [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
            'active' => ! $user->trashed(),
        ];
    }
}
