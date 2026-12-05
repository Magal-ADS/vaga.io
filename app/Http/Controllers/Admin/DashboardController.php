<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\ShirtOrder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        Gate::authorize('viewAny', Event::class);

        return view('admin.dashboard', [
            'organization' => auth()->user()->organization,
            'events' => Event::query()->withCount(['registrations' => fn ($query) => $query->active()])->orderBy('starts_on')->get(),
            'registrationCount' => Registration::query()->active()->count(),
            'paidCount' => $this->registrationPayments(PaymentStatus::Paid)->count(),
            'pendingCount' => $this->registrationPayments(PaymentStatus::Unpaid)->count(),
            'exemptCount' => $this->registrationPayments(PaymentStatus::Exempt)->count(),
            'collectedAmount' => Payment::query()->where('status', PaymentStatus::Paid->value)->sum('amount'),
            'receivableAmount' => Payment::query()->where('status', PaymentStatus::Unpaid->value)
                ->where(fn ($query) => $query->whereHasMorph('payable', [Registration::class], fn ($registrations) => $registrations->active())
                    ->orWhereHasMorph('payable', [ShirtOrder::class], fn ($orders) => $orders->active()))->sum('amount'),
            'missingGroupCount' => Registration::query()->active()->where('joined_group', false)->count(),
            'demoEventCount' => Event::query()->where('is_demo', true)->count(),
            'demoRegistrationCount' => Registration::query()->active()->where('is_demo', true)->count(),
        ]);
    }

    private function registrationPayments(PaymentStatus $status): Builder
    {
        return Payment::query()->where('type', 'registration')->where('status', $status->value)
            ->whereHasMorph('payable', [Registration::class], fn ($registrations) => $registrations->active());
    }
}
