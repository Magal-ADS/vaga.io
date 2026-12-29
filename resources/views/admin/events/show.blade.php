@extends('layouts.app')

@section('title'){{ $event->title }} — {{ config('app.name') }}@endsection

@section('content')
    @include('admin.partials.header', ['active' => 'events'])
    <main class="main container">
        <a href="{{ route('admin.events.index') }}" class="back-link">← Todos os eventos</a>
        <div class="section-heading">
            <div><span class="eyebrow">Detalhes do evento</span><h2>{{ $event->title }} @if ($event->is_demo)<span class="soon">Demonstração</span>@endif</h2><p class="muted">{{ $event->location }}</p></div>
            <div class="event-heading-actions"><a href="{{ route('admin.events.edit', $event) }}" class="btn btn-outline">Editar evento</a><a href="{{ route('admin.events.age-exceptions.index', $event) }}" class="btn btn-outline">Liberar idade</a><a href="{{ route('admin.registrations.index', ['event' => $event->id]) }}" class="btn">Ver inscrições ({{ $event->registrations_count }}) →</a></div>
        </div>
        @if (session('success'))<div class="admin-success" role="status">{{ session('success') }}</div>@endif
        @error('event')<div class="registration-alert" role="alert">{{ $message }}</div>@enderror
        @if ($event->shirt_enabled && $shirtSizeCount === 0)<div class="registration-alert" role="alert">A camiseta está ativada, mas ainda não há tamanhos cadastrados. A opção “Sim” só aparece na inscrição depois que você <a href="{{ route('admin.shirt-sizes.index') }}">cadastrar os tamanhos disponíveis</a>.</div>@endif
        <div class="panel detail-grid">
            <div>
                <p><span class="badge {{ $event->status === \App\Enums\EventStatus::Published ? 'badge-paid' : 'badge-pending' }}">{{ $event->status === \App\Enums\EventStatus::Published ? 'Publicado' : 'Rascunho' }}</span> · {{ $event->registrations_open ? 'Inscrições abertas' : 'Inscrições fechadas' }}</p>
                @if ($bannerUrl)<img class="event-admin-banner" src="{{ $bannerUrl }}" alt="Arte de {{ $event->title }}">@elseif ($event->usesRetreat2027ConceptArt())<p class="field-hint">A página pública mostra uma arte conceito adaptada do cartaz. Envie a arte oficial em “Editar evento” quando estiver pronta.</p>@endif
                <p class="event-description">{{ $event->description }}</p>
                @if ($event->schedule_overview)<div class="info-block"><h4>Programação geral</h4><p>{{ $event->schedule_overview }}</p></div>@endif
                @if ($event->schedule)
                    <div class="info-block"><h4>Programação</h4>
                        <p>@foreach ($event->schedule as $item){{ \Carbon\Carbon::parse($item['day'])->format('d/m') }} às {{ $item['time'] }} — {{ $item['activity'] }}@if (! $loop->last)<br>@endif @endforeach</p>
                    </div>
                @endif
                @if ($event->paymentWindows->isNotEmpty())
                    <div class="info-block"><h4>Prazos de pagamento</h4><p>@foreach ($event->paymentWindows->sortBy('starts_on') as $window){{ $window->label }}: {{ $window->starts_on->format('d/m/Y') }} a {{ $window->ends_on->format('d/m/Y') }}{{ $window->confirmed ? '' : ' (data a confirmar)' }}@if (! $loop->last)<br>@endif @endforeach</p></div>
                @endif
            </div>
            <aside>
                <p><strong>Data</strong><br>{{ $event->starts_on->format('d/m/Y') }} a {{ $event->ends_on->format('d/m/Y') }}</p>
                <p><strong>Inscrição</strong><br>R$ {{ number_format((float) $event->registration_price, 2, ',', '.') }}</p>
                <p><strong>Idade mínima</strong><br>{{ $event->minimum_age }} anos</p>
                @php $photoLabels = ['photo_current' => 'atual', 'photo_childhood' => 'de criança', 'photo_family' => 'com a família']; @endphp
                <p><strong>Fotos solicitadas</strong><br>{{ implode(', ', array_intersect_key($photoLabels, array_flip($event->requiredPhotoFields()))) ?: 'Nenhuma' }}</p>
                @if ($event->shirt_enabled)<p><strong>Camiseta</strong><br>R$ {{ number_format((float) $event->shirt_price, 2, ',', '.') }}</p>@endif
                @if ($shirtImageUrl)<p><strong>Imagem da camiseta</strong><br><a href="{{ $shirtImageUrl }}" target="_blank" rel="noopener">Visualizar imagem ↗</a></p>@endif
                @foreach (['Infantil' => $shirtSizeChartUrl, 'Adulto' => $shirtSizeChartAdultUrl, 'Baby look' => $shirtSizeChartBabyLookUrl] as $chartLabel => $chartUrl)
                    @if ($chartUrl)<p><strong>Tabela de medidas {{ strtolower($chartLabel) }}</strong><br><a href="{{ $chartUrl }}" target="_blank" rel="noopener">Visualizar tabela ↗</a></p>@endif
                @endforeach
                @if ($event->status === \App\Enums\EventStatus::Published)<p><a href="{{ route('organizations.events.show', ['organizationSlug' => $event->organization->slug, 'slug' => $event->slug]) }}" target="_blank" rel="noopener">Ver página pública ↗</a></p>@endif
            </aside>
        </div>
        @if ($event->registrations_count === 0 && ! $event->shirtOrders()->exists() && ! $event->sponsors()->exists())
            <form class="event-delete-form" method="post" action="{{ route('admin.events.destroy', $event) }}" onsubmit="return confirm('Excluir este evento? Esta ação não pode ser desfeita pelo painel.')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm" type="submit">Excluir evento</button></form>
        @endif
    </main>
@endsection
