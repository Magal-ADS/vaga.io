@extends('layouts.app')

@section('title')Inscrição de {{ $registration->full_name }} — {{ config('app.name') }}@endsection

@section('content')
    @include('admin.partials.header', ['active' => 'registrations'])
    <main class="main container">
        <a href="{{ route('admin.registrations.index', ['event' => $registration->event_id]) }}" class="back-link">← Inscrições do evento</a>
        <div class="section-heading"><div><span class="eyebrow">Inscrição {{ $registration->tracking_code }}</span><h2>{{ $registration->full_name }} @if ($registration->is_demo)<span class="soon">Demonstração</span>@endif</h2><p class="muted">{{ $registration->event->title }}</p></div></div>
        <div class="panel detail-grid">
            <div>
                <div class="info-block"><h4>Contato</h4><p>{{ $registration->phone }}</p></div>
                <div class="info-block"><h4>Data de nascimento</h4><p>{{ $registration->birth_date->format('d/m/Y') }} · {{ $registration->age }} anos</p></div>
                <div class="info-block"><h4>Endereço</h4><p>{{ $registration->address }}</p></div>
                @if ($registration->guardian_one_name)<div class="info-block"><h4>Responsável 1</h4><p>{{ $registration->guardian_one_name }} · {{ $registration->guardian_one_phone }}</p></div>@endif
                @if ($registration->guardian_two_name)<div class="info-block"><h4>Responsável 2</h4><p>{{ $registration->guardian_two_name }} · {{ $registration->guardian_two_phone }}</p></div>@endif
            </div>
            <aside>
                <p><strong>Situação da inscrição</strong><br>{{ match ($registration->status->value) {'confirmed' => 'Confirmada', 'canceled' => 'Cancelada', default => 'Pendente'} }}</p>
                @if ($registration->payments->first())
                    @php $payment = $registration->payments->first(); @endphp
                    <p><strong>Pagamento</strong><br>{{ match ($payment->status->value) {'paid' => 'Pago', 'exempt' => 'Isento', default => 'Pendente'} }}</p>
                    <p><strong>Valor</strong><br>R$ {{ number_format((float) $payment->amount, 2, ',', '.') }}</p>
                @endif
                <p><strong>Grupo</strong><br>{{ $registration->joined_group ? 'Já entrou' : 'Ainda não entrou' }}</p>
            </aside>
        </div>
    </main>
@endsection
