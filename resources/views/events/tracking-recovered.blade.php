@extends('layouts.app')

@section('title')Novo código — {{ $event->title }}@endsection

@section('content')
    @include('partials.public-header', ['active' => 'events'])
    <main class="main container tracking-page">
        <div class="panel tracking-result">
            <span class="eyebrow">{{ $event->title }}</span>
            <h1>Novo código gerado</h1>
            <p>Guarde o código abaixo. O anterior não funciona mais. Para consultar a inscrição, use este código e o telefone do participante ou de um dos responsáveis.</p>
            <div class="tracking-code" x-data="copyTrackingCode()"><span>Código de acompanhamento</span><div class="tracking-code-row"><strong x-ref="code">{{ $code }}</strong><button class="btn btn-outline btn-sm" type="button" x-on:click="copy()">Copiar código</button></div><span class="tracking-copy-status" role="status" x-show="copied" style="display:none">Código copiado!</span><span class="tracking-copy-error" role="alert" x-show="copyError" style="display:none">Selecione o código acima para copiar manualmente.</span></div>
            <a class="btn btn-primary" href="{{ $trackingUrl }}">Acompanhar inscrição →</a>
        </div>
    </main>
    @include('partials.public-footer')
@endsection
