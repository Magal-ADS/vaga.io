@extends('layouts.app')

@section('title'){{ $event->title }} — {{ config('app.name') }}@endsection

@section('content')
    @include('admin.partials.header', ['active' => 'events'])
    <main class="main container">
        <a href="{{ route('admin.events.index') }}" class="back-link">← Todos os eventos</a>
        <div class="section-heading">
            <div><span class="eyebrow">Detalhes do evento</span><h2>{{ $event->title }} @if ($event->is_demo)<span class="soon">Demonstração</span>@endif</h2><p class="muted">{{ $event->location }}</p></div>
            <a href="{{ route('admin.registrations.index', ['event' => $event->id]) }}" class="btn">Ver inscrições ({{ $event->registrations_count }}) →</a>
        </div>
        <div class="panel detail-grid">
            <div>
                <p>{{ $event->description }}</p>
                @if ($event->schedule)
                    <div class="info-block"><h4>Programação</h4>
                        <p>@foreach ($event->schedule as $item){{ \Carbon\Carbon::parse($item['day'])->format('d/m') }} às {{ $item['time'] }} — {{ $item['activity'] }}@if (! $loop->last)<br>@endif @endforeach</p>
                    </div>
                @endif
            </div>
            <aside>
                <p><strong>Data</strong><br>{{ $event->starts_on->format('d/m/Y') }} a {{ $event->ends_on->format('d/m/Y') }}</p>
                <p><strong>Inscrição</strong><br>R$ {{ number_format((float) $event->registration_price, 2, ',', '.') }}</p>
                <p><strong>Idade mínima</strong><br>{{ $event->minimum_age }} anos</p>
                @if ($event->shirt_enabled)<p><strong>Camiseta</strong><br>R$ {{ number_format((float) $event->shirt_price, 2, ',', '.') }}</p>@endif
            </aside>
        </div>
    </main>
@endsection
