<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Payment;
use App\Models\Registration;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        Gate::authorize('viewAny', Event::class);

        return view('admin.dashboard', [
            'organization' => auth()->user()->organization,
            'events' => Event::query()->withCount('registrations')->orderBy('starts_on')->get(),
            'registrationCount' => Registration::query()->count(),
            'paidCount' => Payment::query()->where('type', 'registration')->where('status', PaymentStatus::Paid->value)->count(),
            'pendingCount' => Payment::query()->where('type', 'registration')->where('status', PaymentStatus::Unpaid->value)->count(),
            'exemptCount' => Payment::query()->where('type', 'registration')->where('status', PaymentStatus::Exempt->value)->count(),
            'collectedAmount' => Payment::query()->where('status', PaymentStatus::Paid->value)->sum('amount'),
            'receivableAmount' => Payment::query()->where('status', PaymentStatus::Unpaid->value)->sum('amount'),
            'missingGroupCount' => Registration::query()->where('joined_group', false)->count(),
            'demoEventCount' => Event::query()->where('is_demo', true)->count(),
            'demoRegistrationCount' => Registration::query()->where('is_demo', true)->count(),
        ]);
    }
}
