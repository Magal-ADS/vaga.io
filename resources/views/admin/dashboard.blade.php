@extends('layouts.app')

@section('title', 'Painel administrativo — ' . config('app.name'))

@section('content')
    <header class="site-header">
        <div class="container header-inner">
            <a href="{{ route('admin.dashboard') }}" class="brand">
                <span class="brand-mark" aria-hidden="true">✦</span>
                <span><span class="brand-name">{{ config('app.name') }}</span><span class="brand-sub">Eventos &amp; excursões</span></span>
            </a>
            <div class="header-actions">
                <nav class="nav-links" aria-label="Navegação principal">
                    <a href="{{ route('admin.dashboard') }}" class="nav-btn active">Visão geral</a>
                    <a href="#admin-events" class="nav-btn">Eventos</a>
                </nav>
                <span class="user-chip">Olá, {{ Str::before(auth()->user()->name, ' ') }}</span>
                <form action="{{ route('admin.logout') }}" method="post">@csrf<button class="btn btn-outline btn-sm" type="submit">Sair</button></form>
            </div>
        </div>
    </header>
    <main class="main container">
        <div class="section-heading">
            <div><span class="eyebrow">Painel administrativo</span><h2>Olá, {{ Str::before(auth()->user()->name, ' ') }}!</h2><p class="muted">Acompanhe sua comunidade e organize os próximos encontros.</p></div>
        </div>
        <div class="stat-grid">
            @foreach ([
                ['Total de eventos', $events->count()],
                ['Total de inscritos', $registrationCount],
                ['Pagamentos confirmados', $paidCount],
                ['Pagamentos pendentes', $pendingCount],
                ['Isentos', $exemptCount],
            ] as [$label, $value])
                <div class="stat-card"><span class="stat-label">{{ $label }}</span><strong>{{ $value }}</strong></div>
            @endforeach
        </div>
        <section id="admin-events">
            <div class="section-heading"><div><span class="eyebrow">Acompanhe de perto</span><h2>Próximos eventos</h2></div></div>
            <div class="admin-events">
                @forelse ($events as $event)
                    <article class="admin-event">
                        <div><h3>{{ $event->title }}</h3><div class="meta"><span>📅 {{ $event->starts_on->format('d/m/Y') }}</span><span>📍 {{ $event->location }}</span><span>{{ $event->registrations_count }} inscritos</span></div></div>
                    </article>
                @empty
                    <div class="empty-state"><div class="empty-icon" aria-hidden="true">📅</div><h3>Nenhum evento cadastrado</h3><p>Os eventos da sua organização aparecerão aqui.</p></div>
                @endforelse
            </div>
        </section>
    </main>
    <footer class="footer"><div class="container">{{ config('app.name') }} · Encontros que aproximam, jornadas que inspiram.</div></footer>
@endsection
