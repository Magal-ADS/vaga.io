<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Exemption;
use App\Models\Registration;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ExemptionController extends Controller
{
    public function __invoke(): View
    {
        Gate::authorize('viewAny', Registration::class);

        return view('admin.exemptions.index', [
            'exemptions' => Exemption::query()
                ->whereHas('registration', fn ($query) => $query->active())
                ->with(['registration.event', 'authorizedBy'])
                ->latest('authorized_at')
                ->paginate(25),
        ]);
    }
}
