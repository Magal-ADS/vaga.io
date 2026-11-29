@extends('layouts.app')

@section('content')
    <div x-data="eventCatalog()" x-on:keydown.escape.window="close()">
        <header class="site-header">
            <div class="container header-inner">
                <a href="{{ route('home') }}" class="brand" aria-label="Página inicial de {{ config('app.name') }}">
                    <span class="brand-mark" aria-hidden="true">✦</span>
                    <span><span class="brand-name">{{ config('app.name') }}</span><span class="brand-sub">Eventos &amp; excursões</span></span>
                </a>
                <div class="header-actions">
                    <nav class="nav-links" aria-label="Navegação principal">
                        <a href="#events-section" class="nav-btn active">Eventos</a>
                    </nav>
                    <a href="{{ route('login') }}" class="btn btn-outline btn-sm">Entrar</a>
                </div>
            </div>
        </header>

        <main class="main container">
            <section class="hero">
                <div>
                    <span class="eyebrow">Caminhos para compartilhar</span>
                    <h1>Viva momentos que ficam no coração.</h1>
                    <p>Escolha seu próximo encontro e venha viver esta experiência com a nossa comunidade.</p>
                    <a href="#events-section" class="btn btn-primary">Explorar eventos →</a>
                </div>
                <div class="hero-art" aria-hidden="true">
                    <svg viewBox="0 0 200 200" fill="none"><circle cx="100" cy="100" r="75" fill="#f2e5cb"/><path d="M27 142c23-30 48-37 73-11 25-26 50-19 73 11" fill="#8eaeb1"/><path d="M54 154c17-31 35-42 46-42s29 11 46 42" fill="#fff8e9"/><path d="M94 50h12v59H94z" fill="#c39051"/><path d="M76 66h48v10H76z" fill="#c39051"/><circle cx="151" cy="59" r="13" fill="#f1c47f"/></svg>
                </div>
            </section>

            <section id="events-section">
                <div class="section-heading">
                    <div><span class="eyebrow">Próximas experiências</span><h2>Eventos disponíveis</h2></div>
                    <p class="muted small">Encontre o encontro ideal para você</p>
                </div>
                <div class="filters">
                    <div class="field">
                        <label for="event-search">Buscar por nome</label>
                        <input class="input" id="event-search" type="search" placeholder="Ex.: retiro" x-model="search">
                    </div>
                    <div class="field">
                        <label for="event-category">Categoria</label>
                        <select class="select" id="event-category" x-model="category">
                            <option value="">Todas as categorias</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category }}">{{ $category }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="event-grid">
                    @forelse ($events as $event)
                        @php
                            [$cover, $icon] = match ($event->category) {
                                'Retiro' => ['retiro', '🕊️'],
                                'Peregrinação' => ['peregrinacao', '⛪'],
                                'Passeio' => ['passeio', '🌿'],
                                default => ['encontro', '🤝'],
                            };
                        @endphp
                        <article class="event-card" data-title="{{ $event->title }}" data-category="{{ $event->category }}" x-show="matches($el.dataset.title, $el.dataset.category)">
                            <div class="card-cover cover-{{ $cover }}">
                                <span class="cover-tag">{{ $event->category ?? 'Evento' }}</span>
                                <span class="cover-icon" aria-hidden="true">{{ $icon }}</span>
                            </div>
                            <div class="card-body">
                                <h3>{{ $event->title }}</h3>
                                <div class="meta"><span>📅 {{ $event->starts_on->format('d/m/Y') }}</span><span>📍 {{ $event->location }}</span></div>
                                <p>{{ \Illuminate\Support\Str::limit($event->description, 125) }}</p>
                                <div class="card-bottom">
                                    <span class="price">R$ {{ number_format((float) $event->registration_price, 2, ',', '.') }}</span><span class="small muted"> / pessoa</span>
                                    <div class="progress-head"><span>{{ $event->starts_on->format('d/m') }} a {{ $event->ends_on->format('d/m/Y') }}</span><span>Idade mínima: {{ $event->minimum_age }} anos</span></div>
                                    <div class="card-actions">
                                        <button class="btn btn-outline btn-sm" type="button" x-on:click="open({{ $event->id }})">Ver detalhes</button>
                                        <button class="btn btn-sm" type="button" disabled title="Inscrições online ainda indisponíveis">Quero me inscrever</button>
                                    </div>
                                </div>
                            </div>
                        </article>
                    @empty
                        <div class="empty-state"><div class="empty-icon" aria-hidden="true">🌿</div><h3>Nenhum evento disponível</h3><p>Volte em breve para conhecer os próximos encontros.</p></div>
                    @endforelse
                    @if ($events->isNotEmpty())
                        <div class="empty-state" x-show="matchingCount === 0" x-cloak><div class="empty-icon" aria-hidden="true">🔎</div><h3>Nenhum evento encontrado</h3><p>Tente outro nome ou escolha uma categoria diferente.</p></div>
                    @endif
                </div>
            </section>
        </main>

        <footer class="footer"><div class="container">{{ config('app.name') }} · Encontros que aproximam, jornadas que inspiram.</div></footer>

        @foreach ($events as $event)
            <div class="modal-layer" x-show="openEvent === {{ $event->id }}" x-cloak x-on:click.self="close()">
                <section class="modal" role="dialog" aria-modal="true" aria-labelledby="event-title-{{ $event->id }}">
                    <button class="modal-close" type="button" x-on:click="close()" aria-label="Fechar">×</button>
                    <h2 id="event-title-{{ $event->id }}">{{ $event->title }}</h2>
                    <div class="detail-grid">
                        <div>
                            <p>{{ $event->description }}</p>
                            @if ($event->schedule)
                                <div class="info-block"><h4>Programação</h4>
                                    <p>@foreach ($event->schedule as $item){{ \Illuminate\Support\Carbon::parse($item['day'])->format('d/m') }} às {{ $item['time'] }} — {{ $item['activity'] }}@if (! $loop->last)<br>@endif @endforeach</p>
                                </div>
                            @endif
                            <div class="info-block"><h4>Formas de pagamento</h4><p>{{ implode(', ', array_map('strtoupper', $event->payment_methods ?? [])) }}</p></div>
                        </div>
                        <aside>
                            <p><strong>Data</strong><br>{{ $event->starts_on->format('d/m/Y') }} a {{ $event->ends_on->format('d/m/Y') }}</p>
                            <p><strong>Local</strong><br>{{ $event->location }}</p>
                            <p><strong>Valor</strong><br>R$ {{ number_format((float) $event->registration_price, 2, ',', '.') }} por pessoa</p>
                            @if ($event->shirt_enabled)
                                <p><strong>Camiseta opcional</strong><br>R$ {{ number_format((float) $event->shirt_price, 2, ',', '.') }}</p>
                            @endif
                            <p><strong>Idade mínima</strong><br>{{ $event->minimum_age }} anos</p>
                        </aside>
                    </div>
                </section>
            </div>
        @endforeach
    </div>
@endsection
