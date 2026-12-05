<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\ShirtOrder;
use App\Models\ShirtSize;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ShirtOrderController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ShirtOrder::class);
        $eventId = $request->integer('event');
        $sizeId = $request->integer('size');
        $status = $request->query('status') ?: null;
        $source = $request->query('source') ?: null;

        if (($eventId && ! Event::query()->whereKey($eventId)->exists())
            || ($sizeId && ! ShirtSize::query()->withTrashed()->whereKey($sizeId)->exists())
            || ($status && ! in_array($status, ['paid', 'unpaid'], true))
            || ($source && ! in_array($source, ['registration', 'separate'], true))) {
            abort(404);
        }

        $orders = ShirtOrder::query()
            ->active()
            ->with(['event', 'size', 'registration', 'payments'])
            ->when($eventId, fn ($query) => $query->where('event_id', $eventId))
            ->when($sizeId, fn ($query) => $query->where('shirt_size_id', $sizeId))
            ->when($status, fn ($query) => $query->where('payment_status', $status))
            ->when($source === 'registration', fn ($query) => $query->whereNotNull('registration_id'))
            ->when($source === 'separate', fn ($query) => $query->whereNull('registration_id'))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $summary = ShirtOrder::query()
            ->active()
            ->selectRaw('shirt_size_id, SUM(quantity) as quantity')
            ->when($eventId, fn ($query) => $query->where('event_id', $eventId))
            ->groupBy('shirt_size_id')
            ->pluck('quantity', 'shirt_size_id');

        return view('admin.shirts.index', [
            'orders' => $orders,
            'sizes' => ShirtSize::query()->withTrashed()->orderBy('sort_order')->get(),
            'events' => Event::query()->orderBy('starts_on')->get(),
            'summary' => $summary,
            'totalOrders' => ShirtOrder::query()->active()->when($eventId, fn ($query) => $query->where('event_id', $eventId))->count(),
            'pendingOrders' => ShirtOrder::query()->active()->when($eventId, fn ($query) => $query->where('event_id', $eventId))->where('payment_status', PaymentStatus::Unpaid->value)->count(),
            'eventId' => $eventId,
            'sizeId' => $sizeId,
            'status' => $status,
            'source' => $source,
        ]);
    }
}
