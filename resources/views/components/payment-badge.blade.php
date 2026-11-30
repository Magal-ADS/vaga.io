@props(['status'])

@php
    $statusValue = $status instanceof \App\Enums\PaymentStatus ? $status->value : (string) $status;
    [$label, $class] = match ($statusValue) {
        'paid' => ['Pago', 'badge-paid'],
        'exempt' => ['Isento', 'badge-pending'],
        default => ['Não pago', 'badge-canceled'],
    };
@endphp

<span {{ $attributes->class(['badge', $class]) }}>{{ $label }}</span>
