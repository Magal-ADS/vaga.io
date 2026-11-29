@extends('layouts.app')

@section('title')Inscrição — {{ $event->title }} — {{ config('app.name') }}@endsection

@section('content')
    @include('partials.public-header', ['active' => 'events'])
    <main class="main container event-coming-soon">
        <div class="empty-state">
            <span class="eyebrow">{{ $event->title }}</span>
            @if (! $event->registrations_open || $event->ends_on->lt(today()))
                <h1>Inscrições encerradas</h1>
                <p>Este evento não está recebendo novas inscrições.</p>
            @else
                <span class="soon">Em breve</span>
                <h1>Inscrição online em preparação</h1>
                <p>O formulário de inscrição estará disponível em uma próxima atualização. Nenhuma vaga foi reservada nesta etapa.</p>
            @endif
            <a href="{{ $eventUrl }}" class="btn btn-outline">← Voltar ao evento</a>
        </div>
    </main>
    @include('partials.public-footer')
@endsection
