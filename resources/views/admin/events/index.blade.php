@extends('layouts.app')

@section('title', 'Eventos — ' . config('app.name'))

@section('content')
    @include('admin.partials.header', ['active' => 'events'])
    <main class="main container">
        <div class="section-heading"><div><span class="eyebrow">Organização</span><h2>Eventos</h2><p class="muted">Crie, edite e publique os eventos da sua organização.</p></div><a class="btn" href="{{ route('admin.events.create') }}">Criar evento</a></div>
        @if (session('success'))<div class="admin-success" role="status">{{ session('success') }}</div>@endif
        <div class="admin-events">
            @forelse ($events as $event)
                <article class="admin-event">
                    <div>
                        <h3>{{ $event->title }} @if ($event->is_demo)<span class="soon">Demonstração</span>@endif</h3>
                        <div class="meta"><span>📅 {{ $event->starts_on->format('d/m/Y') }}</span><span>📍 {{ $event->location }}</span><span>{{ $event->registrations_count }} inscritos</span><span class="badge {{ $event->status === \App\Enums\EventStatus::Published ? 'badge-paid' : 'badge-pending' }}">{{ $event->status === \App\Enums\EventStatus::Published ? 'Publicado' : 'Rascunho' }}</span></div>
                    </div>
                    <a class="btn btn-outline btn-sm" href="{{ route('admin.events.show', $event) }}">Ver evento →</a>
                </article>
            @empty
                <div class="empty-state"><div class="empty-icon" aria-hidden="true">📅</div><h3>Nenhum evento cadastrado</h3><p>Crie o primeiro evento para começar a divulgar e receber inscrições.</p></div>
            @endforelse
        </div>
    </main>
@endsection
