@extends('layouts.app')

@section('title', 'Painel administrativo — ' . config('app.name'))

@section('content')
    @include('admin.partials.header', ['active' => 'dashboard'])
    <main class="main container">
        <div class="section-heading">
            <div><span class="eyebrow">Painel administrativo</span><h2>Olá, {{ Str::before(auth()->user()->name, ' ') }}!</h2><p class="muted">Acompanhe sua comunidade e organize os próximos encontros.</p></div>
        </div>
        @if ($demoEventCount || $demoRegistrationCount)
            <div class="demo-notice" role="note"><strong>Dados de demonstração nesta base</strong><p>Há {{ $demoEventCount }} evento(s) e {{ $demoRegistrationCount }} inscrição(ões) fictícios. Os totais abaixo incluem esses registros de teste.</p></div>
        @endif
        <div class="stat-grid">
            @foreach ([
                ['Total de eventos', $events->count(), route('admin.events.index')],
                ['Total de inscritos', $registrationCount, route('admin.registrations.index')],
                ['Pagamentos confirmados', $paidCount, route('admin.registrations.index', ['payment_status' => 'paid'])],
                ['Pagamentos pendentes', $pendingCount, route('admin.registrations.index', ['payment_status' => 'unpaid'])],
                ['Isentos', $exemptCount, route('admin.registrations.index', ['payment_status' => 'exempt'])],
                ['Valor arrecadado', 'R$ '.number_format((float) $collectedAmount, 2, ',', '.'), route('admin.registrations.index', ['payment_status' => 'paid'])],
                ['Valor a receber', 'R$ '.number_format((float) $receivableAmount, 2, ',', '.'), route('admin.registrations.index', ['payment_status' => 'unpaid'])],
                ['Fora do grupo', $missingGroupCount, route('admin.registrations.index', ['group_status' => 'missing'])],
            ] as [$label, $value, $url])
                <a class="stat-card stat-link" href="{{ $url }}"><span class="stat-label">{{ $label }}</span><strong>{{ $value }}</strong><span class="small">Ver detalhes →</span></a>
            @endforeach
        </div>
        <section id="admin-events">
            <div class="section-heading"><div><span class="eyebrow">Acompanhe de perto</span><h2>Próximos eventos</h2></div><a class="btn btn-outline btn-sm" href="{{ route('admin.events.index') }}">Ver todos</a></div>
            <div class="admin-events">
                @forelse ($events as $event)
                    <article class="admin-event">
                        <div><h3>{{ $event->title }} @if ($event->is_demo)<span class="soon">Demonstração</span>@endif</h3><div class="meta"><span>📅 {{ $event->starts_on->format('d/m/Y') }}</span><span>📍 {{ $event->location }}</span><span>{{ $event->registrations_count }} inscritos</span></div></div>
                        <a href="{{ route('admin.events.show', $event) }}" class="btn btn-outline btn-sm">Ver evento →</a>
                    </article>
                @empty
                    <div class="empty-state"><div class="empty-icon" aria-hidden="true">📅</div><h3>Nenhum evento cadastrado</h3><p>Os eventos da sua organização aparecerão aqui.</p></div>
                @endforelse
            </div>
        </section>
    </main>
    <footer class="footer"><div class="container">{{ config('app.name') }} · Encontros que aproximam, jornadas que inspiram.</div></footer>
@endsection
