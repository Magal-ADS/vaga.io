@extends('layouts.app')

@section('title')Situação da inscrição — {{ $event->title }}@endsection

@section('content')
    @include('partials.public-header', ['active' => 'events'])
    <main class="main container registration-confirmation">
        <div class="panel">
            @php
                $seatGuaranteed = $registrationStatus === \App\Enums\RegistrationStatus::Confirmed
                    && in_array($registrationPayment?->status, [\App\Enums\PaymentStatus::Paid, \App\Enums\PaymentStatus::Exempt], true);
            @endphp
            <span class="eyebrow">{{ $event->title }}</span>
            <h1>@if ($registrationStatus === \App\Enums\RegistrationStatus::Canceled) Inscrição cancelada @elseif ($seatGuaranteed) Inscrição confirmada! @else Pré-inscrição recebida! @endif</h1>
            <p>Seus dados foram recebidos. Guarde este código e o telefone do participante ou de um dos responsáveis informado na inscrição.</p>
            <x-seat-notice :registration-status="$registrationStatus" :payment-status="$registrationPayment?->status" />
            <div class="tracking-code" x-data="copyTrackingCode()"><span>Código de acompanhamento</span><div class="tracking-code-row"><strong x-ref="code">{{ $code }}</strong><button class="btn btn-outline btn-sm" type="button" x-on:click="copy()">Copiar código</button></div><span class="tracking-copy-status" role="status" x-show="copied" style="display:none">Código copiado!</span><span class="tracking-copy-error" role="alert" x-show="copyError" style="display:none">Não foi possível copiar. Selecione o código acima para copiar manualmente.</span></div>
            <div class="registration-next-info"><strong>Como acompanhar agora?</strong><p>Use o código acima e o telefone do participante ou de um responsável para consultar sua situação.</p><a class="btn btn-primary" href="{{ $trackingUrl }}">Acompanhar minha inscrição →</a></div>
            @if ($registrationStatus !== \App\Enums\RegistrationStatus::Canceled)
            <h2>Pagamento</h2>
            <p>O valor da inscrição é <strong>R$ {{ number_format((float) $registrationAmount, 2, ',', '.') }}</strong>. Situação atual: @if ($registrationPayment)<x-payment-badge :status="$registrationPayment->status" />@else<span class="badge badge-canceled">Não pago</span>@endif. Esta página não recebe pagamentos.</p>
            @if ($shirtAmount > 0)<p>Camiseta solicitada: <strong>R$ {{ number_format((float) $shirtAmount, 2, ',', '.') }}</strong>. Total dos itens: <strong>R$ {{ number_format((float) $registrationAmount + (float) $shirtAmount, 2, ',', '.') }}</strong>.</p>@endif
            @if ($paymentMethods->isNotEmpty())<p>Formas aceitas: {{ $paymentMethods->join(', ', ' e ') }}. Peça à organização os dados ou instruções para pagar.</p>@endif
            @if ($event->paymentWindows->isNotEmpty())
                <ul class="event-windows">@foreach ($event->paymentWindows as $window)<li><strong>{{ $window->label }}</strong><span>{{ $window->starts_on->format('d/m/Y') }}@if ($window->ends_on->ne($window->starts_on)) a {{ $window->ends_on->format('d/m/Y') }}@endif</span>@unless ($window->confirmed)<span>Data a confirmar</span>@endunless</li>@endforeach</ul>
            @endif
            @endif
            <a class="btn btn-outline" href="{{ $eventUrl }}">Voltar ao evento</a>
        </div>
    </main>
    @include('partials.public-footer')
@endsection
