<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EventStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\SaveEventRequest;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\ShirtSize;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class EventController extends Controller
{
    private const IMAGE_FIELDS = [
        'banner' => 'banner_path',
        'shirt_image' => 'shirt_image_path',
        'shirt_size_chart' => 'shirt_size_chart_path',
        'shirt_size_chart_adult' => 'shirt_size_chart_adult_path',
        'shirt_size_chart_baby_look' => 'shirt_size_chart_baby_look_path',
    ];

    public function index(): View
    {
        Gate::authorize('viewAny', Event::class);

        return view('admin.events.index', [
            'events' => Event::query()->withCount(['registrations' => fn ($query) => $query->active()])->orderBy('starts_on')->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Event::class);

        return $this->form(null);
    }

    public function store(SaveEventRequest $request): RedirectResponse
    {
        Gate::authorize('create', Event::class);
        $data = $request->validated();
        $images = $this->storeImages($request);

        try {
            $event = DB::transaction(function () use ($request, $data, $images): Event {
                $event = Event::query()->create($this->eventAttributes($data) + [
                    'slug' => $this->availableSlug($data['title']),
                ] + $this->imageAttributes($data, null, $images));
                $this->replacePaymentWindows($event, $data['payment_windows'] ?? []);
                $this->audit($request, $event, 'event.created', null, $this->auditValues($event));

                return $event;
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete(array_values($images));
            throw $exception;
        }

        return redirect()->route('admin.events.show', $event)->with('success', 'Evento criado.');
    }

    public function show(int $event): View
    {
        $record = Event::query()->withCount(['registrations' => fn ($query) => $query->active()])->with('paymentWindows')->findOrFail($event);
        Gate::authorize('view', $record);

        return view('admin.events.show', [
            'event' => $record,
            'shirtSizeCount' => ShirtSize::query()->count(),
            'bannerUrl' => $this->imageUrl($record->banner_path),
            'shirtImageUrl' => $this->imageUrl($record->shirt_image_path),
            'shirtSizeChartUrl' => $this->imageUrl($record->shirt_size_chart_path),
            'shirtSizeChartAdultUrl' => $this->imageUrl($record->shirt_size_chart_adult_path),
            'shirtSizeChartBabyLookUrl' => $this->imageUrl($record->shirt_size_chart_baby_look_path),
        ]);
    }

    public function edit(int $event): View
    {
        $record = Event::query()->with('paymentWindows')->findOrFail($event);
        Gate::authorize('update', $record);

        return $this->form($record);
    }

    public function update(SaveEventRequest $request, int $event): RedirectResponse
    {
        $record = Event::query()->with('paymentWindows')->findOrFail($event);
        Gate::authorize('update', $record);
        $data = $request->validated();
        $images = $this->storeImages($request);
        $previousImages = array_filter($record->only(array_values(self::IMAGE_FIELDS)));

        try {
            DB::transaction(function () use ($request, $record, $data, $images): void {
                $before = $this->auditValues($record);
                $record->update($this->eventAttributes($data) + $this->imageAttributes($data, $record, $images));
                $this->replacePaymentWindows($record, $data['payment_windows'] ?? []);
                $record->load('paymentWindows');
                $this->audit($request, $record, 'event.updated', $before, $this->auditValues($record));
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete(array_values($images));
            throw $exception;
        }

        foreach ($previousImages as $column => $path) {
            if ($path !== $record->$column) {
                Storage::disk('public')->delete($path);
            }
        }

        return redirect()->route('admin.events.show', $record)->with('success', 'Evento atualizado.');
    }

    public function destroy(Request $request, int $event): RedirectResponse
    {
        $record = Event::query()->findOrFail($event);
        Gate::authorize('delete', $record);

        if ($record->registrations()->exists() || $record->shirtOrders()->exists() || $record->sponsors()->exists()) {
            throw ValidationException::withMessages(['event' => 'Este evento já tem registros vinculados. Despublique-o em vez de excluí-lo.']);
        }

        $imagePaths = array_filter($record->only(array_values(self::IMAGE_FIELDS)));
        DB::transaction(function () use ($request, $record): void {
            $before = $this->auditValues($record);
            $record->update(array_fill_keys(array_values(self::IMAGE_FIELDS), null));
            $record->delete();
            $this->audit($request, $record, 'event.deleted', $before, $this->auditValues($record));
        });

        Storage::disk('public')->delete(array_values($imagePaths));

        return redirect()->route('admin.events.index')->with('success', 'Evento excluído.');
    }

    private function form(?Event $event): View
    {
        $schedule = collect($event?->schedule ?? [])->map(fn (array $row): array => [
            'day' => Carbon::parse($row['day'])->format('d/m/Y'),
            'time' => $row['time'],
            'activity' => $row['activity'],
        ])->all();
        $windows = $event?->paymentWindows->map(fn ($window): array => [
            'label' => $window->label,
            'starts_on' => $window->starts_on->format('d/m/Y'),
            'ends_on' => $window->ends_on->format('d/m/Y'),
            'confirmed' => $window->confirmed ? '1' : '0',
        ])->all() ?? [];

        return view('admin.events.form', [
            'event' => $event,
            'scheduleRows' => old('schedule', $schedule),
            'windowRows' => old('payment_windows', $windows),
            'bannerUrl' => $this->imageUrl($event?->banner_path),
            'shirtImageUrl' => $this->imageUrl($event?->shirt_image_path),
            'shirtSizeChartUrl' => $this->imageUrl($event?->shirt_size_chart_path),
            'shirtSizeChartAdultUrl' => $this->imageUrl($event?->shirt_size_chart_adult_path),
            'shirtSizeChartBabyLookUrl' => $this->imageUrl($event?->shirt_size_chart_baby_look_path),
            'shirtSizeCount' => ShirtSize::query()->count(),
        ]);
    }

    private function eventAttributes(array $data): array
    {
        return [
            'title' => $data['title'],
            'category' => $data['category'],
            'description' => $data['description'],
            'schedule_overview' => $data['schedule_overview'] ?? null,
            'starts_on' => $this->toIsoDate($data['starts_on']),
            'ends_on' => $this->toIsoDate($data['ends_on']),
            'location' => $data['location'],
            'minimum_age' => $data['minimum_age'],
            'registration_price' => $data['registration_price'],
            'shirt_enabled' => $data['shirt_enabled'],
            'requires_photo_current' => $data['requires_photo_current'],
            'requires_photo_childhood' => $data['requires_photo_childhood'],
            'requires_photo_family' => $data['requires_photo_family'],
            'shirt_price' => $data['shirt_enabled'] ? $data['shirt_price'] : null,
            'payment_methods' => $data['payment_methods'],
            'whatsapp_group_url' => $data['whatsapp_group_url'] ?: null,
            'status' => EventStatus::from($data['status']),
            'registrations_open' => $data['registrations_open'],
            'schedule' => collect($data['schedule'] ?? [])->map(fn (array $row): array => [
                'day' => $this->toIsoDate($row['day']),
                'time' => $row['time'],
                'activity' => $row['activity'],
            ])->all(),
        ];
    }

    private function replacePaymentWindows(Event $event, array $rows): void
    {
        $event->paymentWindows()->delete();

        foreach ($rows as $row) {
            $event->paymentWindows()->create([
                'label' => $row['label'],
                'starts_on' => $this->toIsoDate($row['starts_on']),
                'ends_on' => $this->toIsoDate($row['ends_on']),
                'confirmed' => (bool) $row['confirmed'],
            ]);
        }
    }

    private function storeImages(SaveEventRequest $request): array
    {
        $images = [];
        try {
            foreach (self::IMAGE_FIELDS as $field => $column) {
                if (! $request->hasFile($field)) {
                    continue;
                }
                $path = $request->file($field)->storePublicly(
                    'event-images/'.app(TenantContext::class)->id().'/'.Str::uuid(),
                    'public',
                );
                if ($path === false) {
                    throw ValidationException::withMessages([$field => 'Não foi possível salvar a imagem. Tente novamente.']);
                }
                $images[$field] = $path;
            }
        } catch (Throwable $exception) {
            Storage::disk('public')->delete(array_values($images));
            throw $exception;
        }

        return $images;
    }

    private function imageAttributes(array $data, ?Event $event, array $images): array
    {
        $attributes = [];
        foreach (self::IMAGE_FIELDS as $field => $column) {
            $attributes[$column] = $images[$field] ?? ($data['remove_'.$field] ? null : $event?->$column);
        }

        return $attributes;
    }

    private function imageUrl(?string $path): ?string
    {
        return $path && Storage::disk('public')->exists($path)
            ? Storage::disk('public')->url($path)
            : null;
    }

    private function availableSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'evento';
        $candidate = $base;
        $suffix = 2;

        while (Event::query()->withTrashed()->where('slug', $candidate)->exists()) {
            $candidate = $base.'-'.$suffix++;
        }

        return $candidate;
    }

    private function toIsoDate(string $date): string
    {
        return Carbon::createFromFormat('!d/m/Y', $date)->toDateString();
    }

    private function audit(Request $request, Event $event, string $action, ?array $before, array $after): void
    {
        AuditLog::query()->create([
            'user_id' => $request->user()->id,
            'auditable_type' => Event::class,
            'auditable_id' => $event->id,
            'action' => $action,
            'before_values' => $before,
            'after_values' => $after,
            'ip_address' => $request->ip(),
        ]);
    }

    private function auditValues(Event $event): array
    {
        return [
            'title' => $event->title,
            'slug' => $event->slug,
            'description' => $event->description,
            'schedule_overview' => $event->schedule_overview,
            'starts_on' => $event->starts_on->toDateString(),
            'ends_on' => $event->ends_on->toDateString(),
            'location' => $event->location,
            'registration_price' => $event->registration_price,
            'shirt_price' => $event->shirt_price,
            'requires_photo_current' => $event->requires_photo_current,
            'requires_photo_childhood' => $event->requires_photo_childhood,
            'requires_photo_family' => $event->requires_photo_family,
            'banner_path' => $event->banner_path,
            'shirt_image_path' => $event->shirt_image_path,
            'shirt_size_chart_path' => $event->shirt_size_chart_path,
            'shirt_size_chart_adult_path' => $event->shirt_size_chart_adult_path,
            'shirt_size_chart_baby_look_path' => $event->shirt_size_chart_baby_look_path,
            'status' => $event->status->value,
            'registrations_open' => $event->registrations_open,
            'payment_methods' => $event->payment_methods,
            'schedule' => $event->schedule,
            'payment_windows' => $event->paymentWindows->map(fn ($window): array => [
                'label' => $window->label,
                'starts_on' => $window->starts_on->toDateString(),
                'ends_on' => $window->ends_on->toDateString(),
                'confirmed' => $window->confirmed,
            ])->all(),
            'deleted' => $event->trashed(),
        ];
    }
}
