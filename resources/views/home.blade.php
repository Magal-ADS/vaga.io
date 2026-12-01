@extends('layouts.app')

@section('content')
    <div x-data="eventCatalog()">
        @include('partials.public-header', ['active' => 'events'])

        <main class="main container">
            <section class="hero">
                <div>
                    <span class="eyebrow">Caminhos para compartilhar</span>
                    <h1>Viva momentos que ficam no coração.</h1>
                    <p>Escolha seu próximo encontro e venha viver esta experiência com a nossa comunidade.</p>
                    <a href="#events-section" class="btn btn-primary">Explorar eventos →</a>
                </div>
                <div class="hero-art" aria-hidden="true">
                    <svg viewBox="0 0 200 200" fill="none"><circle cx="100" cy="100" r="75" fill="#f3e6d6"/><path d="M27 142c23-30 48-37 73-11 25-26 50-19 73 11" fill="#2e7bb6"/><path d="M54 154c17-31 35-42 46-42s29 11 46 42" fill="#fff8e9"/><path d="M94 50h12v59H94z" fill="#f0a328"/><path d="M76 66h48v10H76z" fill="#f0a328"/><circle cx="151" cy="59" r="13" fill="#f0a328"/></svg>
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
                            $eventParams = $organizationSlug ? ['organizationSlug' => $organizationSlug, 'slug' => $event->slug] : ['slug' => $event->slug];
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
                                @if ($event->banner_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($event->banner_path))
                                    <img class="card-cover-image" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($event->banner_path) }}" alt="">
                                @elseif ($event->usesRetreat2027ConceptArt())
                                    <span class="card-cover-concept" aria-hidden="true"><strong>RETIRO DE CARNAVAL</strong><span>05–09 FEV · 2027</span></span>
                                @else
                                    <span class="cover-icon" aria-hidden="true">{{ $icon }}</span>
                                @endif
                            </div>
                            <div class="card-body">
                                <h3>{{ $event->title }}</h3>
                                <div class="meta"><span>📅 {{ $event->starts_on->format('d/m/Y') }}</span><span>📍 {{ $event->location }}</span></div>
                                <p>{{ \Illuminate\Support\Str::limit($event->description, 125) }}</p>
                                <div class="card-bottom">
                                    <span class="price">R$ {{ number_format((float) $event->registration_price, 2, ',', '.') }}</span><span class="small muted"> / pessoa</span>
                                    <div class="progress-head"><span>{{ $event->starts_on->format('d/m') }} a {{ $event->ends_on->format('d/m/Y') }}</span><span>Idade mínima: {{ $event->minimum_age }} anos</span></div>
                                    <div class="card-actions">
                                        <a class="btn btn-outline btn-sm" href="{{ route($organizationSlug ? 'organizations.events.show' : 'events.show', $eventParams) }}">Ver detalhes</a>
                                        @if ($event->registrations_open)
                                            <a class="btn btn-sm" href="{{ route($organizationSlug ? 'organizations.events.registration' : 'events.registration', $eventParams) }}">Inscrever-se</a>
                                        @else
                                            <span class="btn btn-sm event-disabled">Inscrições encerradas</span>
                                        @endif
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

        @include('partials.public-footer')
    </div>
@endsection
