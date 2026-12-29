<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationPhotoType;
use App\Enums\RegistrationStatus;
use App\Http\Requests\StorePublicRegistrationRequest;
use App\Models\AgeExceptionCode;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\Registration;
use App\Models\ShirtSize;
use App\Support\AgeException;
use App\Support\DuplicateRegistration;
use App\Support\PublicEventFinder;
use App\Support\TrackingCode;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class PublicRegistrationController extends Controller
{
    public function create(string $slug): View
    {
        return $this->form($slug);
    }

    public function createForOrganization(string $organizationSlug, string $slug): View
    {
        return $this->form($slug, $organizationSlug);
    }

    public function store(StorePublicRegistrationRequest $request, string $slug): RedirectResponse
    {
        return $this->save($request, $slug);
    }

    public function storeForOrganization(StorePublicRegistrationRequest $request, string $organizationSlug, string $slug): RedirectResponse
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

        return view('events.registration', [
            'event' => $event,
            'sizes' => ShirtSize::query()->orderBy('sort_order')->get(),
            'shirtImageUrl' => $this->publicImageUrl($event->shirt_image_path),
            'shirtSizeChartUrl' => $this->publicImageUrl($event->shirt_size_chart_path),
            'shirtSizeChartAdultUrl' => $this->publicImageUrl($event->shirt_size_chart_adult_path),
            'shirtSizeChartBabyLookUrl' => $this->publicImageUrl($event->shirt_size_chart_baby_look_path),
            'homeUrl' => $this->homeUrl($organizationSlug),
            'eventUrl' => $this->eventUrl($slug, $organizationSlug),
            'storeUrl' => route($organizationSlug ? 'organizations.events.registration.store' : 'events.registration.store', $this->params($slug, $organizationSlug)),
            'shirtOrderUrl' => route($organizationSlug ? 'organizations.events.shirts.create' : 'events.shirts.create', $this->params($slug, $organizationSlug)),
            'recoveryUrl' => route($organizationSlug ? 'organizations.events.tracking.recovery' : 'events.tracking.recovery', $this->params($slug, $organizationSlug)),
        ]);
    }

    private function save(StorePublicRegistrationRequest $request, string $slug, ?string $organizationSlug = null): RedirectResponse
    {
        $event = $request->eventForRegistration();
        $data = $request->validated();
        $directory = 'registrations/'.Str::uuid();
        $code = TrackingCode::generate();

        try {
            DB::transaction(function () use ($request, $event, $data, $directory, $code): void {
                Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();
                $birthDate = Carbon::createFromFormat('!d/m/Y', $data['birth_date'])->toDateString();
                if (app(DuplicateRegistration::class)->exists($event, $data, $birthDate)) {
                    throw ValidationException::withMessages([
                        'duplicate_registration' => 'Já existe uma inscrição com esses dados neste evento. Recupere o código para acompanhar a inscrição.',
                    ]);
                }
                $age = (int) floor(Carbon::parse($birthDate)->diffInYears($event->starts_on));
                $ageException = null;
                if ($age < $event->minimum_age) {
                    $ageException = app(AgeException::class)->findValid($event, (string) ($data['age_exception_code'] ?? ''), $age);
                    if (! $ageException) {
                        throw ValidationException::withMessages([
                            'age_exception_code' => 'O código venceu ou já foi usado. Peça outro à organização e tente novamente.',
                        ]);
                    }
                }
                $registration = $event->registrations()->create([
                    'tracking_code' => $code,
                    'full_name' => $data['full_name'],
                    'birth_date' => $birthDate,
                    'phone' => $data['phone'] ?? null,
                    'address' => $data['address'],
                    'guardian_one_name' => $data['guardian_one_name'],
                    'guardian_one_phone' => $data['guardian_one_phone'],
                    'guardian_two_name' => $data['guardian_two_name'],
                    'guardian_two_phone' => $data['guardian_two_phone'],
                    'allergy' => $data['allergy'] ?? null,
                    'dietary_restriction' => $data['dietary_restriction'] ?? null,
                    'uses_continuous_medication' => $data['uses_continuous_medication'],
                    'continuous_medication_details' => $data['continuous_medication_details'] ?? null,
                    'sport' => $data['sport'] ?? null,
                    'likes_dancing' => $data['likes_dancing'],
                    'likes_games' => $data['likes_games'],
                    'instrument' => $data['instrument'] ?? null,
                    'sings' => $data['sings'],
                    'dances' => $data['dances'],
                    'talent' => $data['talent'] ?? null,
                    'previous_retreat' => $data['previous_retreat'],
                    'previous_retreat_name' => $data['previous_retreat_name'] ?? null,
                    'ministry' => $data['ministry'] ?? null,
                    'authorizes_image' => $data['authorizes_image'],
                    'guardians_consent' => $request->boolean('guardians_consent'),
                    'guardians_accepted_at' => $request->boolean('guardians_consent') ? now() : null,
                    'guardians_acceptance_ip' => $request->boolean('guardians_consent') ? $request->ip() : null,
                    'privacy_accepted_at' => now(),
                    'privacy_acceptance_ip' => $request->ip(),
                    'joined_group' => false,
                    'status' => RegistrationStatus::Pending,
                    'is_demo' => false,
                ]);

                foreach (['photo_current' => RegistrationPhotoType::Current, 'photo_childhood' => RegistrationPhotoType::Childhood, 'photo_family' => RegistrationPhotoType::Family] as $field => $type) {
                    if (! in_array($field, $event->requiredPhotoFields(), true)) {
                        continue;
                    }
                    $path = $request->file($field)->store($directory, 'local');
                    if ($path === false) {
                        throw new \RuntimeException('Não foi possível salvar as fotos.');
                    }
                    $registration->photos()->create(['type' => $type, 'path' => $path, 'disk' => 'local']);
                }

                $registration->payments()->create([
                    'type' => 'registration',
                    'amount' => $event->registration_price,
                    'status' => PaymentStatus::Unpaid,
                ]);

                if ($request->boolean('shirt_requested')) {
                    $size = ShirtSize::query()->findOrFail($data['shirt_size_id']);
                    $quantity = (int) $data['shirt_quantity'];
                    $order = $registration->shirtOrders()->create([
                        'event_id' => $event->id,
                        'shirt_size_id' => $size->id,
                        'name' => $registration->full_name,
                        'phone' => $registration->phone ?: $registration->guardian_one_phone,
                        'model' => $data['shirt_model'],
                        'quantity' => $quantity,
                        'total_amount' => number_format((float) $event->shirt_price * $quantity, 2, '.', ''),
                        'payment_status' => PaymentStatus::Unpaid,
                    ]);
                    $order->payments()->create([
                        'type' => 'shirt',
                        'amount' => $order->total_amount,
                        'status' => PaymentStatus::Unpaid,
                    ]);
                }
                if ($ageException) {
                    $ageException->update(['used_at' => now(), 'registration_id' => $registration->id]);
                    AuditLog::query()->create([
                        'auditable_type' => AgeExceptionCode::class,
                        'auditable_id' => $ageException->id,
                        'action' => 'age_exception.used',
                        'after_values' => ['registration_id' => $registration->id, 'used_at' => $ageException->used_at->toIso8601String()],
                        'ip_address' => $request->ip(),
                    ]);
                }
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->deleteDirectory($directory);
            if ($exception instanceof ValidationException && (isset($exception->errors()['duplicate_registration']) || isset($exception->errors()['age_exception_code']))) {
                return redirect()->route($organizationSlug ? 'organizations.events.registration' : 'events.registration', $this->params($slug, $organizationSlug))
                    ->withErrors($exception->errors())
                    ->withInput($request->except(['photo_current', 'photo_childhood', 'photo_family']));
            }
            throw $exception;
        }

        return redirect()->route(
            $organizationSlug ? 'organizations.events.registration.confirmation' : 'events.registration.confirmation',
            [...$this->params($slug, $organizationSlug), 'code' => $code],
        );
    }

    private function confirmationPage(string $slug, string $code, ?string $organizationSlug = null): View
    {
        $event = app(PublicEventFinder::class)->find($slug, $organizationSlug);
        $registration = Registration::query()->with(['shirtOrders', 'payments'])->where('event_id', $event->id)->where('tracking_code', $code)->firstOrFail();

        return view('events.registration-confirmation', [
            'event' => $event,
            'code' => $code,
            'shirtAmount' => $registration->shirtOrders->sum('total_amount'),
            'registrationPayment' => $registration->payments->firstWhere('type', 'registration'),
            'registrationStatus' => $registration->status,
            'registrationAmount' => $registration->payments->firstWhere('type', 'registration')?->amount ?? $event->registration_price,
            'paymentMethods' => collect($event->payment_methods ?? [])
                ->map(fn (string $method): string => PaymentMethod::tryFrom($method)?->label() ?? $method),
            'homeUrl' => $this->homeUrl($organizationSlug),
            'eventUrl' => $this->eventUrl($slug, $organizationSlug),
            'trackingUrl' => route($organizationSlug ? 'organizations.events.tracking' : 'events.tracking', [...$this->params($slug, $organizationSlug), 'code' => $code]),
        ]);
    }

    private function params(string $slug, ?string $organizationSlug): array
    {
        return $organizationSlug ? compact('organizationSlug', 'slug') : compact('slug');
    }

    private function homeUrl(?string $organizationSlug): string
    {
        return $organizationSlug ? route('organizations.home', $organizationSlug) : route('home');
    }

    private function eventUrl(string $slug, ?string $organizationSlug): string
    {
        return route($organizationSlug ? 'organizations.events.show' : 'events.show', $this->params($slug, $organizationSlug));
    }

    private function publicImageUrl(?string $path): ?string
    {
        return $path && Storage::disk('public')->exists($path)
            ? Storage::disk('public')->url($path)
            : null;
    }
}
