<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Registration;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EmergencyContactsController extends Controller
{
    public function __invoke(): View
    {
        Gate::authorize('viewAny', Registration::class);

        return view('admin.registrations.emergency-contacts', [
            'registrations' => Registration::query()
                ->active()
                ->with('event')
                ->whereNotNull('guardian_one_phone')
                ->orderBy('full_name')
                ->paginate(30),
        ]);
    }
}
