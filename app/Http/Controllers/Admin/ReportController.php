<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Exports\ReportExport;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Registration;
use App\Models\ShirtOrder;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    private const TYPES = [
        'registrations_all' => 'Todas as inscrições',
        'registrations_paid' => 'Inscrições pagas',
        'registrations_unpaid' => 'Inscrições não pagas',
        'shirts_all' => 'Todas as camisetas',
        'shirts_paid' => 'Camisetas pagas',
        'shirts_unpaid' => 'Camisetas não pagas',
        'medications' => 'Inscritos que usam medicamento',
    ];

    public function index(): View
    {
        Gate::authorize('viewAny', Registration::class);
        Gate::authorize('viewAny', ShirtOrder::class);

        return view('admin.reports.index', [
            'events' => Event::query()->orderBy('starts_on')->get(),
            'types' => self::TYPES,
        ]);
    }

    public function tutorial(): BinaryFileResponse
    {
        Gate::authorize('viewAny', Registration::class);

        return response()->file(base_path('tutoriais/relatorios/menu-relatorios.mp4'), [
            'Content-Type' => 'video/mp4',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function download(Request $request): Response|BinaryFileResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(self::TYPES))],
            'event' => ['nullable', 'integer'],
            'order' => ['required', Rule::in(['alphabetical', 'registration'])],
            'format' => ['required', Rule::in(['xlsx', 'pdf'])],
        ]);

        $type = $data['type'];
        Gate::authorize('viewAny', Str::startsWith($type, 'shirts_') ? ShirtOrder::class : Registration::class);

        $event = isset($data['event']) ? Event::query()->findOrFail($data['event']) : null;
        [$headings, $rows] = Str::startsWith($type, 'shirts_')
            ? $this->shirts($type, $event, $data['order'])
            : $this->registrations($type, $event, $data['order']);

        $filename = $type.'-'.now()->format('Y-m-d-His').'.'.$data['format'];
        $headers = ['Cache-Control' => 'private, no-store, max-age=0', 'Pragma' => 'no-cache'];

        if ($data['format'] === 'xlsx') {
            return Excel::download(new ReportExport($headings, $rows), $filename, headers: $headers);
        }

        return Pdf::loadView('admin.reports.pdf', [
            'title' => self::TYPES[$type],
            'event' => $event?->title ?? 'Todos os eventos',
            'order' => $data['order'] === 'alphabetical' ? 'Alfabética' : 'Ordem de inscrição',
            'headings' => $headings,
            'rows' => $rows,
        ])->setPaper('a4', 'landscape')->download($filename)->withHeaders($headers);
    }

    private function registrations(string $type, ?Event $event, string $order): array
    {
        $records = Registration::query()
            ->active()
            ->with(['event', 'payments' => fn ($query) => $query->where('type', 'registration')->latest()])
            ->when($event, fn ($query) => $query->where('event_id', $event->id))
            ->get();

        if ($type === 'medications') {
            $records = $records->filter(fn (Registration $record) => $record->uses_continuous_medication === '1');
            $records = $this->sort($records, $order);

            return [
                ['Data da inscrição', 'Participante', 'Evento', 'Medicamento'],
                $records->map(fn (Registration $record) => [
                    $record->created_at->format('d/m/Y H:i'),
                    $record->full_name,
                    $record->event->title,
                    $record->continuous_medication_details ?? '',
                ])->values(),
            ];
        }

        $records = $records->filter(function (Registration $record) use ($type): bool {
            $status = $record->payments->first()?->status ?? PaymentStatus::Unpaid;

            return match ($type) {
                'registrations_paid' => $status === PaymentStatus::Paid,
                'registrations_unpaid' => $status === PaymentStatus::Unpaid,
                default => true,
            };
        });
        $records = $this->sort($records, $order);

        return [
            ['Data da inscrição', 'Participante', 'Evento', 'Código', 'Telefone', 'Pagamento'],
            $records->map(fn (Registration $record) => [
                $record->created_at->format('d/m/Y H:i'),
                $record->full_name,
                $record->event->title,
                $record->tracking_code,
                $record->phone ?? '',
                $this->paymentLabel($record->payments->first()?->status ?? PaymentStatus::Unpaid),
            ])->values(),
        ];
    }

    private function shirts(string $type, ?Event $event, string $order): array
    {
        $records = ShirtOrder::query()
            ->active()
            ->with(['event', 'size'])
            ->when($event, fn ($query) => $query->where('event_id', $event->id))
            ->when($type === 'shirts_paid', fn ($query) => $query->where('payment_status', PaymentStatus::Paid->value))
            ->when($type === 'shirts_unpaid', fn ($query) => $query->where('payment_status', PaymentStatus::Unpaid->value))
            ->get();
        $records = $this->sort($records, $order);

        return [
            ['Data do pedido', 'Nome', 'Evento', 'Origem', 'Modelo', 'Tamanho', 'Quantidade', 'Pagamento'],
            $records->map(fn (ShirtOrder $record) => [
                $record->created_at->format('d/m/Y H:i'),
                $record->name,
                $record->event->title,
                $record->registration_id ? 'Com inscrição' : 'Somente camiseta',
                $record->model->label(),
                $record->size?->label ?? 'Indisponível',
                $record->quantity,
                $this->paymentLabel($record->payment_status),
            ])->values(),
        ];
    }

    private function sort(Collection $records, string $order): Collection
    {
        return $records->sort(function ($left, $right) use ($order): int {
            if ($order === 'alphabetical') {
                $comparison = strcmp(
                    Str::lower(Str::ascii($left instanceof ShirtOrder ? $left->name : $left->full_name)),
                    Str::lower(Str::ascii($right instanceof ShirtOrder ? $right->name : $right->full_name)),
                );
                if ($comparison !== 0) {
                    return $comparison;
                }
            }

            return $left->created_at <=> $right->created_at ?: $left->id <=> $right->id;
        })->values();
    }

    private function paymentLabel(PaymentStatus $status): string
    {
        return match ($status) {
            PaymentStatus::Paid => 'Pago',
            PaymentStatus::Unpaid => 'Não pago',
            PaymentStatus::Exempt => 'Isento',
        };
    }
}
