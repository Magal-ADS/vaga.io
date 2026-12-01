@extends('layouts.app')

@section('title'){{ $event->title }} — {{ config('app.name') }}@endsection

@section('content')
    @include('partials.public-header', ['active' => 'events'])
    <main class="main container event-landing">
        <a href="{{ $homeUrl }}#events-section" class="back-link">← Todos os eventos</a>

        <section class="event-hero" aria-labelledby="event-heading">
            <div class="event-hero-copy">
                <span class="eyebrow">{{ $event->category ?? 'Evento' }} · {{ $event->organization->name }}</span>
                <h1 id="event-heading">{{ $event->title }}</h1>
                <p>{{ \Illuminate\Support\Str::before($event->description, "\n") }}</p>
                <div class="event-hero-actions">
                    @if ($event->registrations_open && $event->ends_on->gte(today()))
                        <a class="btn btn-primary" href="{{ $registrationUrl }}">Inscrever-se</a>
                    @else
                        <span class="btn btn-outline event-disabled">Inscrições encerradas</span>
                    @endif
                    @if ($whatsappUrl)
                        <a class="btn btn-hero-outline" href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer">Entrar no grupo do WhatsApp ↗</a>
                    @else
                        <span class="btn btn-hero-outline event-disabled" title="Link do grupo ainda não configurado">Grupo do WhatsApp <span class="soon">Em breve</span></span>
                    @endif
                    <a class="btn btn-hero-outline" href="{{ $trackingUrl }}">Acompanhar inscrição</a>
                </div>
            </div>
            <div class="event-hero-art">
                @if ($bannerUrl)
                    <img src="{{ $bannerUrl }}" alt="Arte de {{ $event->title }}">
                @elseif ($event->usesRetreat2027ConceptArt())
                    <div class="retreat-concept-art" aria-label="Arte conceito do Retiro de Carnaval 2027, com os dados corretos do evento">
                        <span class="retreat-concept-kicker">{{ $event->organization->name }}</span>
                        <strong>Retiro<br>de Carnaval <span>2027</span></strong>
                        <span class="retreat-concept-date">05 a 09 de fevereiro</span>
                        <span class="retreat-concept-place">Escola Norival Mendes<br>Monte Alto · SP</span>
                        <span class="retreat-concept-note">Arte conceito adaptada</span>
                    </div>
                @else
                    <div class="event-symbol" aria-hidden="true">✦</div>
                    <span class="event-art-note">Arte oficial ainda não cadastrada</span>
                @endif
            </div>
        </section>

        <div class="event-facts" aria-label="Informações principais">
            <div><span>Data</span><strong>{{ $event->starts_on->format('d/m/Y') }} a {{ $event->ends_on->format('d/m/Y') }}</strong></div>
            <div><span>Local</span><strong>{{ $event->location }}</strong></div>
            <div><span>Idade mínima</span><strong>{{ $event->minimum_age }} anos</strong></div>
        </div>

        <div class="event-layout">
            <div class="event-content">
                <section class="panel" aria-labelledby="about-heading">
                    <span class="eyebrow">Sobre o encontro</span>
                    <h2 id="about-heading">Uma experiência para compartilhar</h2>
                    <p class="event-description">{{ $event->description }}</p>
                    <div class="event-organizer">
                        @if ($logoUrl)<img src="{{ $logoUrl }}" alt="Logo de {{ $event->organization->name }}">@else<span class="brand-mark" aria-hidden="true">✦</span>@endif
                        <div><span class="small muted">Organização</span><strong>{{ $event->organization->name }}</strong></div>
                    </div>
                </section>

                <section class="panel" aria-labelledby="schedule-heading">
                    <span class="eyebrow">Planeje sua participação</span>
                    <h2 id="schedule-heading">Programação</h2>
                    @if ($event->schedule_overview)<p>{{ $event->schedule_overview }}</p>@endif
                    @if ($event->schedule)
                        <ol class="event-schedule">
                            @foreach ($event->schedule as $item)
                                <li><span class="schedule-date">{{ \Carbon\Carbon::parse($item['day'])->format('d/m') }}</span><div><strong>{{ $item['activity'] }}</strong><span>{{ $item['time'] }}</span></div></li>
                            @endforeach
                        </ol>
                    @elseif (! $event->schedule_overview)
                        <p class="muted">A programação ainda não foi publicada pela organização.</p>
                    @endif
                </section>
            </div>

            <aside class="event-sidebar">
                <section class="panel" aria-labelledby="price-heading">
                    <span class="eyebrow">Valores</span>
                    <h2 id="price-heading">Participe do evento</h2>
                    <div class="event-price"><strong>R$ {{ number_format((float) $event->registration_price, 2, ',', '.') }}</strong><span>por inscrição</span></div>
                    @if ($event->shirt_enabled)
                        <div class="event-price-line"><span>Camiseta opcional</span><strong>R$ {{ number_format((float) $event->shirt_price, 2, ',', '.') }}</strong></div>
                        @if ($shirtImageUrl || $shirtSizeChartUrl)
                            <div class="shirt-art-grid">
                                @if ($shirtImageUrl)<figure class="shirt-art-card"><img src="{{ $shirtImageUrl }}" alt="Imagem da camiseta" loading="lazy"><figcaption>Imagem da camiseta</figcaption></figure>@endif
                                @if ($shirtSizeChartUrl)<figure class="shirt-art-card"><a href="{{ $shirtSizeChartUrl }}" target="_blank" rel="noopener"><img src="{{ $shirtSizeChartUrl }}" alt="Tabela de medidas da camiseta; toque para ampliar" loading="lazy"></a><figcaption><a href="{{ $shirtSizeChartUrl }}" target="_blank" rel="noopener">Ver medidas ↗</a></figcaption></figure>@endif
                            </div>
                        @endif
                    @endif
                    @if ($shirtOrdersAvailable)<a class="btn btn-outline event-full-button" href="{{ $shirtOrderUrl }}">Pedir apenas a camiseta</a>@endif
                    <div class="event-payment-methods"><h3>Formas de pagamento</h3>
                        @forelse ($paymentMethods as $method)<span class="badge badge-pending">{{ $method }}</span>@empty<p class="muted small">A organização informará as formas de pagamento.</p>@endforelse
                    </div>
                    @if ($event->registrations_open && $event->ends_on->gte(today()))
                        <a class="btn event-full-button" href="{{ $registrationUrl }}">Inscrever-se</a>
                    @else
                        <p class="muted small">As inscrições deste evento estão encerradas.</p>
                    @endif
                </section>
                @if ($event->paymentWindows->isNotEmpty())
                    <section class="panel" aria-labelledby="windows-heading">
                        <h3 id="windows-heading">Prazos de pagamento</h3>
                        <ul class="event-windows">
                            @foreach ($event->paymentWindows as $window)
                                <li><strong>{{ $window->label }}</strong><span>{{ $window->starts_on->format('d/m/Y') }}@if ($window->ends_on->ne($window->starts_on)) a {{ $window->ends_on->format('d/m/Y') }}@endif</span>@unless ($window->confirmed)<span class="soon">Data a confirmar</span>@endunless</li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            </aside>
        </div>

        <section id="inscricao" class="event-next-step">
            <div><span class="eyebrow">Próximo passo</span><h2>Venha viver este encontro</h2><p>Preencha sua inscrição para participar.</p></div>
            @if ($event->registrations_open && $event->ends_on->gte(today()))<a class="btn btn-primary" href="{{ $registrationUrl }}">Fazer inscrição</a>@endif
            <a class="btn btn-outline" href="{{ $trackingUrl }}">Já se inscreveu? Acompanhe</a>
        </section>
    </main>
    @include('partials.public-footer')
@endsection
