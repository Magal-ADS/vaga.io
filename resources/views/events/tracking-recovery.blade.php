@extends('layouts.app')

@section('title')Recuperar código — {{ $event->title }}@endsection

@section('content')
    @include('partials.public-header', ['active' => 'events'])
    <main class="main container tracking-page">
        <a href="{{ $trackingUrl }}" class="back-link">← Voltar ao acompanhamento</a>
        <div class="section-heading"><div><span class="eyebrow">{{ $event->title }}</span><h1>Perdi meu código</h1><p class="muted">Informe o telefone do participante ou de um dos responsáveis cadastrado na inscrição.</p></div></div>

        <form method="post" action="{{ $searchUrl }}" class="panel tracking-form" x-data="trackingLookup()">
            @csrf
            @if ($errors->any())<div class="registration-alert" role="alert">Confira o telefone informado e tente novamente.</div>@endif
            <div class="field"><label for="recovery-phone">Telefone com DDD</label><input class="input" id="recovery-phone" name="phone" type="tel" inputmode="tel" value="{{ old('phone', request('phone')) }}" required autocomplete="tel" placeholder="(16) 99999-9999" x-on:input="formatPhone($event.target)" x-on:change="formatPhone($event.target)">@error('phone')<p class="form-error">{{ $message }}</p>@enderror</div>
            <button class="btn btn-primary" type="submit">Buscar inscrição</button>
        </form>

        @if ($matches !== null)
            <section class="panel tracking-result">
                @if ($matches->isEmpty())
                    <h2>Nenhuma inscrição encontrada</h2><p>Confira o número com DDD. Se precisar, entre em contato com a organização do evento.</p>
                @else
                    <h2>{{ $matches->count() === 1 ? 'Inscrição encontrada' : 'Inscrições encontradas' }}</h2>
                    <p>Escolha a inscrição para gerar um novo código. O código anterior deixará de funcionar.</p>
                    @foreach ($matches as $registration)
                        <div class="recovery-match">
                            <strong>Inscrição de {{ \Illuminate\Support\Str::before($registration->full_name, ' ') }}</strong>
                            <form method="post" action="{{ route($renewRoute, [...$routeParams, 'registration' => $registration->id]) }}">@csrf<button class="btn btn-outline btn-sm" type="submit">Gerar novo código</button></form>
                        </div>
                    @endforeach
                @endif
            </section>
        @endif
    </main>
    @include('partials.public-footer')
@endsection
