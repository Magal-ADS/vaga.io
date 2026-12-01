<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Requests\StorePublicShirtOrderRequest;
use App\Models\ShirtOrder;
use App\Models\ShirtSize;
use App\Support\PublicEventFinder;
use App\Support\ShirtOrderCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PublicShirtOrderController extends Controller
{
    public function create(string $slug): View
    {
        return $this->form($slug);
    }

    public function createForOrganization(string $organizationSlug, string $slug): View
    {
        return $this->form($slug, $organizationSlug);
    }

    public function store(StorePublicShirtOrderRequest $request, string $slug): RedirectResponse
    {
        return $this->save($request, $slug);
    }

    public function storeForOrganization(StorePublicShirtOrderRequest $request, string $organizationSlug, string $slug): RedirectResponse
    {
        return $this->save($request, $slug, $organizationSlug);
    }

    public function confirmation(string $slug, string $code): View
    {
        return $this->confirmationPage($slug, $code);
    }

    public function confirmationForOrganization(string $organizationSlug, string $slug, string $code): View
    {
        return $this->confirmationPage($slug, $code, $organizationSlug);
    }

    private function form(string $slug, ?string $organizationSlug = null): View
    {
        $event = app(PublicEventFinder::class)->find($slug, $organizationSlug);

        return view('events.shirt-order', [
            'event' => $event,
            'sizes' => ShirtSize::query()->orderBy('sort_order')->get(),
            'eventUrl' => $this->eventUrl($slug, $organizationSlug),
            'storeUrl' => route($organizationSlug ? 'organizations.events.shirts.store' : 'events.shirts.store', $this->params($slug, $organizationSlug)),
            'shirtImageUrl' => $this->imageUrl($event->shirt_image_path),
            'shirtSizeChartUrl' => $this->imageUrl($event->shirt_size_chart_path),
            'shirtSizeChartAdultUrl' => $this->imageUrl($event->shirt_size_chart_adult_path),
            'shirtSizeChartBabyLookUrl' => $this->imageUrl($event->shirt_size_chart_baby_look_path),
        ]);
    }

    private function save(StorePublicShirtOrderRequest $request, string $slug, ?string $organizationSlug = null): RedirectResponse
    {
        $event = $request->eventForOrder();
        $data = $request->validated();
        $code = ShirtOrderCode::generate();

        DB::transaction(function () use ($request, $event, $data, $code): void {
            $order = ShirtOrder::query()->create([
                'event_id' => $event->id,
                'registration_id' => null,
                'shirt_size_id' => $data['shirt_size_id'],
                'name' => $data['name'],
                'phone' => $data['phone'],
                'model' => $data['model'],
                'quantity' => $data['quantity'],
                'total_amount' => number_format((float) $event->shirt_price * (int) $data['quantity'], 2, '.', ''),
                'payment_status' => PaymentStatus::Unpaid,
                'tracking_code' => $code,
                'privacy_accepted_at' => now(),
                'privacy_acceptance_ip' => $request->ip(),
            ]);
            $order->payments()->create([
                'type' => 'shirt',
                'amount' => $order->total_amount,
                'status' => PaymentStatus::Unpaid,
            ]);
        });

        return redirect()->route(
            $organizationSlug ? 'organizations.events.shirts.confirmation' : 'events.shirts.confirmation',
            [...$this->params($slug, $organizationSlug), 'code' => $code],
        );
    }

    private function confirmationPage(string $slug, string $code, ?string $organizationSlug = null): View
    {
        $event = app(PublicEventFinder::class)->find($slug, $organizationSlug);
        $order = ShirtOrder::query()->with('size')->where('event_id', $event->id)->where('tracking_code', $code)->firstOrFail();

        return view('events.shirt-order-confirmation', [
            'event' => $event,
            'order' => $order,
            'eventUrl' => $this->eventUrl($slug, $organizationSlug),
            'paymentMethods' => collect($event->payment_methods ?? [])
                ->map(fn (string $method): string => PaymentMethod::tryFrom($method)?->label() ?? $method),
        ]);
    }

    private function params(string $slug, ?string $organizationSlug): array
    {
        return $organizationSlug ? compact('organizationSlug', 'slug') : compact('slug');
    }

    private function eventUrl(string $slug, ?string $organizationSlug): string
    {
        return route($organizationSlug ? 'organizations.events.show' : 'events.show', $this->params($slug, $organizationSlug));
    }

    private function imageUrl(?string $path): ?string
    {
        return $path && Storage::disk('public')->exists($path) ? Storage::disk('public')->url($path) : null;
    }
}
