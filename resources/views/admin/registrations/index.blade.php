@extends('layouts.app')

@section('title', 'Inscrições — ' . config('app.name'))

@section('content')
    @include('admin.partials.header', ['active' => 'registrations'])
    <main class="main container">
        <div class="section-heading"><div><span class="eyebrow">Participantes</span><h2>Inscrições</h2><p class="muted">Encontre participantes, consulte inscrições e pagamentos.</p></div></div>
        <form method="get" action="{{ route('admin.registrations.index') }}" class="registration-search panel" role="search">
            <div class="field"><label for="q">Busca rápida: nome ou código da inscrição</label><input class="input" id="q" name="q" type="search" maxlength="100" value="{{ $search }}" placeholder="Digite parte do nome ou o código"></div>
            <button type="submit" class="btn">Buscar em todas</button>
            <p class="small muted">A busca inclui todas as páginas, inscrições ativas e canceladas, mesmo que algum filtro esteja selecionado.</p>
        </form>
        @if ($search === '')
        <form method="get" action="{{ route('admin.registrations.index') }}" class="filters admin-filters">
            <div class="field"><label for="event">Evento</label><select class="select" id="event" name="event"><option value="">Todos os eventos</option>@foreach ($events as $event)<option value="{{ $event->id }}" @selected($eventId === $event->id)>{{ $event->title }}</option>@endforeach</select></div>
            <div class="field"><label for="payment_status">Pagamento</label><select class="select" id="payment_status" name="payment_status"><option value="">Todos</option><option value="paid" @selected($paymentStatus === 'paid')>Pago</option><option value="unpaid" @selected($paymentStatus === 'unpaid')>Pendente</option><option value="exempt" @selected($paymentStatus === 'exempt')>Isento</option></select></div>
            <div class="field"><label for="group_status">Grupo de WhatsApp</label><select class="select" id="group_status" name="group_status"><option value="">Todos</option><option value="joined" @selected($groupStatus === 'joined')>Já entrou</option><option value="missing" @selected($groupStatus === 'missing')>Ainda não entrou</option></select></div>
            <div class="field"><label for="registration_status">Situação da inscrição</label><select class="select" id="registration_status" name="registration_status"><option value="active" @selected($registrationStatus === 'active')>Ativas</option><option value="canceled" @selected($registrationStatus === 'canceled')>Canceladas</option><option value="all" @selected($registrationStatus === 'all')>Todas</option></select></div>
            <button type="submit" class="btn">Filtrar</button>
        </form>
        @endif
        <section class="registration-list-summary" aria-label="Resumo da lista">
            @if ($search !== '')
                <strong>{{ $registrations->total() }} {{ $registrations->total() === 1 ? 'resultado' : 'resultados' }} para “{{ $search }}” em todas as inscrições.</strong>
                <p>A busca reúne todas as páginas e ignora os filtros da listagem.</p>
                <a class="btn btn-outline btn-sm" href="{{ route('admin.registrations.index') }}">Voltar para todas as ativas</a>
            @elseif ($hasFilters)
                <strong>
                    @if ($registrationStatus === 'canceled')
                        Filtros ativos: {{ $registrations->total() }} inscrições canceladas nesta seleção.
                    @elseif ($registrationStatus === 'all')
                        Filtros ativos: {{ $registrations->total() }} inscrições nesta seleção, incluindo canceladas.
                    @else
                        Filtros ativos: {{ $registrations->total() }} de {{ $activeCount }} inscrições ativas aparecem nesta seleção.
                    @endif
                </strong>
                <p>
                    @if ($eventId)Evento: {{ $events->firstWhere('id', $eventId)?->title }}. @endif
                    @if ($paymentStatus)Pagamento: {{ match ($paymentStatus) {'paid' => 'Pago', 'unpaid' => 'Pendente', default => 'Isento'} }}. @endif
                    @if ($groupStatus)Grupo: {{ $groupStatus === 'joined' ? 'Já entrou' : 'Ainda não entrou' }}. @endif
                    Situação: {{ match ($registrationStatus) {'all' => 'Todas, inclusive canceladas', 'canceled' => 'Canceladas', default => 'Ativas'} }}.
                </p>
                <a class="btn btn-outline btn-sm" href="{{ route('admin.registrations.index') }}">Mostrar todas as ativas</a>
            @else
                <strong>{{ $activeCount }} inscrições ativas no total.</strong>
                <p>Exibindo {{ $registrations->firstItem() ?? 0 }}–{{ $registrations->lastItem() ?? 0 }} nesta página, em ordem de inscrição (mais recentes primeiro). Use a busca para encontrar qualquer nome sem percorrer as páginas.</p>
            @endif
        </section>
        <details class="panel report-tutorial registration-tutorial">
            <summary>Como encontrar uma inscrição — vídeo rápido</summary>
            <p class="muted small">Entenda por que uma inscrição pode sair da lista filtrada e como encontrá-la. Vídeo com legendas, sem áudio.</p>
            <video controls preload="none" playsinline aria-label="Tutorial para encontrar inscrições">
                <source src="{{ route('admin.registrations.tutorial') }}" type="video/mp4">
                Seu navegador não reproduz este vídeo. <a href="{{ route('admin.registrations.tutorial') }}">Abrir tutorial</a>.
            </video>
        </details>
        <div class="registration-list">
            @forelse ($registrations as $registration)
                @php $payment = $registration->payments->first(); @endphp
                <article class="registration-card">
                    <div>
                        <h3>{{ $registration->full_name }} @if ($registration->is_demo)<span class="soon">Demonstração</span>@endif</h3>
                        <p class="muted small">{{ $registration->event->title }} · Código {{ $registration->tracking_code }}</p>
                        @if ($registration->status === \App\Enums\RegistrationStatus::Canceled)<span class="soon">Cancelada</span>@endif
                        @if ($payment)<x-payment-badge :status="$payment->status" />@endif
                        <span class="small muted">· {{ $registration->joined_group ? 'Já entrou no grupo' : 'Fora do grupo' }}</span>
                    </div>
                    <a href="{{ route('admin.registrations.show', $registration) }}" class="btn btn-outline btn-sm">Ver inscrição →</a>
                </article>
            @empty
                <div class="empty-state"><div class="empty-icon" aria-hidden="true">🔎</div><h3>Nenhuma inscrição encontrada</h3><p>{{ $search !== '' ? 'Confira a grafia ou tente apenas parte do nome.' : 'Os filtros selecionados podem ocultar inscrições. Use “Mostrar todas as ativas” ou a busca rápida.' }}</p></div>
            @endforelse
        </div>
        <div class="pagination-links">{{ $registrations->links() }}</div>
    </main>
@endsection
