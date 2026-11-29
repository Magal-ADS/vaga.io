<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\AdminLoginRequest;
use App\Models\Organization;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AdminSessionController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('admin.dashboard');
        }

        $organizations = Organization::query()
            ->where('active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        return view('admin.login', compact('organizations'));
    }

    public function store(AdminLoginRequest $request): RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('admin.dashboard');
        }

        $organization = Organization::query()
            ->where('slug', $request->validated('organization_slug'))
            ->where('active', true)
            ->first();

        if (! $organization) {
            return $this->invalidCredentials($request);
        }

        $context = app(TenantContext::class);
        $context->set($organization);

        if (! Auth::attempt($request->only('email', 'password'))) {
            $context->clear();

            return $this->invalidCredentials($request);
        }

        if (! in_array(Auth::user()->getRawOriginal('role'), [UserRole::Owner->value, UserRole::Admin->value], true)) {
            Auth::logout();
            $context->clear();

            return $this->invalidCredentials($request);
        }

        $request->session()->regenerate();
        $request->session()->put('admin_organization_id', $organization->id);

        return redirect()->intended(route('admin.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        app(TenantContext::class)->clear();

        return redirect()->route('login');
    }

    private function invalidCredentials(Request $request): RedirectResponse
    {
        return back()
            ->withErrors(['email' => 'Organização, e-mail ou senha inválidos.'])
            ->onlyInput('organization_slug', 'email');
    }
}
