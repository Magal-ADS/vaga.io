@extends('layouts.app')

@section('title')Acompanhar inscrição — {{ $event->title }}@endsection

@section('content')
    @include('partials.public-header', ['active' => 'events'])
    <main class="main container tracking-page">
        <a href="{{ $eventUrl }}" class="back-link">← Voltar ao evento</a>
        <div class="section-heading"><div><span class="eyebrow">{{ $event->title }}</span><h1>Acompanhar inscrição</h1><p class="muted">Informe o código recebido ao se inscrever e o telefone do participante ou de um dos responsáveis.</p></div></div>

        <form method="post" action="{{ $lookupUrl }}" class="panel tracking-form" x-data="trackingLookup()">
            @csrf
            @if ($lookupError)<div class="registration-alert" role="alert">{{ $lookupError }}</div>@endif
            @if ($errors->any())<div class="registration-alert" role="alert">Confira o código e o telefone informados.</div>@endif
            <div class="form-grid two">
                <div class="field"><label for="code">Código de acompanhamento</label><input class="input tracking-code-input" id="code" name="code" value="{{ old('code', $code) }}" maxlength="16" required autocomplete="off" autocapitalize="characters" placeholder="Ex.: ABCD2345">@error('code')<p class="form-error">{{ $message }}</p>@enderror</div>
                <div class="field"><label for="tracking-phone">Telefone do participante ou responsável com DDD</label><input class="input" id="tracking-phone" name="phone" type="tel" inputmode="tel" required autocomplete="tel" placeholder="(16) 99999-9999" x-on:input="formatPhone($event.target)" x-on:change="formatPhone($event.target)">@error('phone')<p class="form-error">{{ $message }}</p>@enderror</div>
            </div>
            <div class="tracking-form-actions"><button class="btn btn-primary" type="submit">Consultar situação</button><a class="btn btn-outline" href="{{ $recoveryUrl }}">Perdi meu código de acompanhamento</a></div>
        </form>

        @if ($registration)
            @php $registrationPayment = $registration->payments->firstWhere('type', 'registration'); @endphp
            <section class="panel tracking-result" aria-labelledby="tracking-result-heading">
                <span class="eyebrow">Resultado da consulta</span>
                <h2 id="tracking-result-heading">Inscrição de {{ \Illuminate\Support\Str::before($registration->full_name, ' ') }}</h2>
                <p class="muted">Código {{ $registration->tracking_code }} · {{ $event->title }}</p>
                <x-seat-notice :registration-status="$registration->status" :payment-status="$registrationPayment?->status" />
                <div class="tracking-status-grid">
                    <div><span>Situação da inscrição</span><strong class="badge {{ match ($registration->status->value) {'confirmed' => 'badge-paid', 'canceled' => 'badge-canceled', default => 'badge-pending'} }}">{{ match ($registration->status->value) {'confirmed' => 'Confirmada', 'canceled' => 'Cancelada', default => 'Pendente'} }}</strong></div>
                    @if ($registrationPayment)<div><span>Pagamento da inscrição</span><x-payment-badge :status="$registrationPayment->status" /></div>@endif
                </div>
                @if ($registrationPayment)
                    <p><strong>Valor:</strong> R$ {{ number_format((float) $registrationPayment->amount, 2, ',', '.') }}@if ($registrationPayment->status === \App\Enums\PaymentStatus::Paid && $registrationPayment->paid_at) · Pago em {{ $registrationPayment->paid_at->format('d/m/Y') }} via {{ $registrationPayment->method?->label() }}@endif</p>
                @endif
                @if ($registration->status !== \App\Enums\RegistrationStatus::Canceled)
                @foreach ($registration->shirtOrders as $order)
                    @php $shirtPayment = $order->payments->firstWhere('type', 'shirt'); @endphp
                    <div class="tracking-shirt"><strong>Camiseta {{ $order->size?->label }} · {{ $order->quantity }} unidade(s)</strong><span>R$ {{ number_format((float) $order->total_amount, 2, ',', '.') }} · @if ($shirtPayment)<x-payment-badge :status="$shirtPayment->status" />@else<x-payment-badge :status="$order->payment_status" />@endif</span></div>
                @endforeach
                @endif
                @if ($registrationPayment?->status === \App\Enums\PaymentStatus::Unpaid && $registration->status !== \App\Enums\RegistrationStatus::Canceled)<p class="tracking-note">Consulte a organização para saber como pagar ou confirmar o pagamento.</p>@endif
                @if ($registration->status === \App\Enums\RegistrationStatus::Canceled)
                    <p class="muted small">Esta inscrição não dá acesso ao grupo do evento.</p>
                @elseif ($whatsappUrl)
                    <a class="btn btn-outline" href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer">Entrar no grupo do WhatsApp ↗</a>
                @else
                    <p class="muted small">O convite do grupo do WhatsApp ainda não foi cadastrado pela organização.</p>
                @endif
            </section>
        @endif
    </main>
    @include('partials.public-footer')
@endsection
