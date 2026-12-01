@extends('layouts.app')

@section('title', 'Pedido de camiseta recebido — ' . $event->title)

@section('content')
    @include('partials.public-header', ['active' => 'events'])
    <main class="main container registration-confirmation">
        <div class="panel">
            <span class="eyebrow">{{ $event->title }}</span>
            <h1>Pedido de camiseta recebido!</h1>
            <p>Guarde o código abaixo. A organização usará o telefone informado para combinar o pagamento e a entrega. Este pedido não é uma inscrição no retiro.</p>
            <div class="tracking-code" x-data="copyTrackingCode()"><span>Código do pedido</span><div class="tracking-code-row"><strong x-ref="code">{{ $order->tracking_code }}</strong><button class="btn btn-outline btn-sm" type="button" x-on:click="copy()">Copiar código</button></div><span class="tracking-copy-status" x-show="copied" role="status">Código copiado!</span><span class="tracking-copy-error" x-show="copyError" role="alert">Selecione e copie o código manualmente.</span></div>
            <h2>Camiseta</h2>
            <p>{{ $order->quantity }} un. · {{ $order->size?->label }} · {{ $order->model->value === 'baby_look' ? 'Baby look' : 'Normal' }} · <strong>R$ {{ number_format((float) $order->total_amount, 2, ',', '.') }}</strong></p>
            <p>Pagamento pendente. Formas aceitas: {{ $paymentMethods->join(', ', ' e ') }}. A organização informará os dados e confirmará o recebimento.</p>
            <a class="btn btn-outline" href="{{ $eventUrl }}">Voltar ao evento</a>
        </div>
    </main>
    @include('partials.public-footer')
@endsection
