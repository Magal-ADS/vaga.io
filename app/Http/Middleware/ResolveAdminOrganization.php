<?php

namespace App\Http\Middleware;

use App\Models\Organization;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveAdminOrganization
{
    public function handle(Request $request, Closure $next): Response
    {
        $context = app(TenantContext::class);
        $context->clear();

        $organizationId = $request->session()->get('admin_organization_id');
        $organization = $organizationId
            ? Organization::query()->whereKey($organizationId)->where('active', true)->first()
            : null;

        if ($organization) {
            $context->set($organization);
        } else {
            $request->session()->forget('admin_organization_id');
        }

        return $next($request);
    }
}
