@extends('layouts.app')

@section('title')Isenções — {{ config('app.name') }}@endsection

@section('content')
    @include('admin.partials.header', ['active' => 'exemptions'])
    <main class="main container">
        <div class="section-heading"><div><span class="eyebrow">Pagamentos</span><h1>Isenções</h1><p class="muted">Inscrições dispensadas de pagamento, com motivo e responsável pelo registro.</p></div></div>
        <div class="registration-list">
            @forelse ($exemptions as $exemption)
                <article class="registration-card"><div><h3>{{ $exemption->registration->full_name }} <x-payment-badge status="exempt" /></h3><p class="muted small">{{ $exemption->registration->event->title }} · {{ $exemption->authorized_at->format('d/m/Y H:i') }}</p><p>{{ $exemption->reason }}</p><p class="small muted">Autorizado por {{ $exemption->authorizedBy?->name ?? 'Administrador não disponível' }}</p></div><a class="btn btn-outline btn-sm" href="{{ route('admin.registrations.show', $exemption->registration) }}">Ver inscrição →</a></article>
            @empty
                <div class="empty-state"><h2>Nenhuma isenção registrada</h2><p>As isenções aparecerão aqui quando forem autorizadas.</p></div>
            @endforelse
        </div>
        <div class="pagination-links">{{ $exemptions->links() }}</div>
    </main>
@endsection
