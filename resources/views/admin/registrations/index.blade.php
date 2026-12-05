@extends('layouts.app')

@section('title', 'Inscrições — ' . config('app.name'))

@section('content')
    @include('admin.partials.header', ['active' => 'registrations'])
    <main class="main container">
        <div class="section-heading"><div><span class="eyebrow">Participantes</span><h2>Inscrições</h2><p class="muted">Consulte as inscrições e os pagamentos registrados.</p></div></div>
        <form method="get" action="{{ route('admin.registrations.index') }}" class="filters admin-filters">
            <div class="field"><label for="event">Evento</label><select class="select" id="event" name="event"><option value="">Todos os eventos</option>@foreach ($events as $event)<option value="{{ $event->id }}" @selected($eventId === $event->id)>{{ $event->title }}</option>@endforeach</select></div>
            <div class="field"><label for="payment_status">Pagamento</label><select class="select" id="payment_status" name="payment_status"><option value="">Todos</option><option value="paid" @selected($paymentStatus === 'paid')>Pago</option><option value="unpaid" @selected($paymentStatus === 'unpaid')>Pendente</option><option value="exempt" @selected($paymentStatus === 'exempt')>Isento</option></select></div>
            <div class="field"><label for="group_status">Grupo de WhatsApp</label><select class="select" id="group_status" name="group_status"><option value="">Todos</option><option value="joined" @selected($groupStatus === 'joined')>Já entrou</option><option value="missing" @selected($groupStatus === 'missing')>Ainda não entrou</option></select></div>
            <div class="field"><label for="registration_status">Situação da inscrição</label><select class="select" id="registration_status" name="registration_status"><option value="active" @selected($registrationStatus === 'active')>Ativas</option><option value="canceled" @selected($registrationStatus === 'canceled')>Canceladas</option><option value="all" @selected($registrationStatus === 'all')>Todas</option></select></div>
            <button type="submit" class="btn">Filtrar</button>
        </form>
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
                <div class="empty-state"><div class="empty-icon" aria-hidden="true">🔎</div><h3>Nenhuma inscrição encontrada</h3><p>Tente outro filtro ou escolha todos os eventos.</p></div>
            @endforelse
        </div>
        <div class="pagination-links">{{ $registrations->links() }}</div>
    </main>
@endsection
