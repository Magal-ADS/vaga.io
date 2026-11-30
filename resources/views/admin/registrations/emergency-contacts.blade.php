@extends('layouts.app')

@section('title')Contatos de emergência — {{ config('app.name') }}@endsection

@section('content')
    @include('admin.partials.header', ['active' => 'emergency'])
    <main class="main container">
        <div class="section-heading"><div><span class="eyebrow">Organização do evento</span><h1>Contatos de emergência</h1><p class="muted">Responsáveis informados nas inscrições da sua organização.</p></div></div>
        <div class="registration-list">
            @forelse ($registrations as $registration)
                <article class="registration-card">
                    <div>
                        <h3>{{ $registration->full_name }}</h3>
                        <p class="small muted">{{ $registration->event->title }} @if ($registration->is_demo) · Demonstração @endif</p>
                        <p><strong>Responsável 1:</strong> {{ $registration->guardian_one_name }} · {{ $registration->guardian_one_phone }}</p>
                        @if ($registration->guardian_two_name)
                            <p><strong>Responsável 2:</strong> {{ $registration->guardian_two_name }} · {{ $registration->guardian_two_phone }}</p>
                        @endif
                    </div>
                    <a class="btn btn-outline btn-sm" href="{{ route('admin.registrations.show', $registration) }}">Ver inscrição →</a>
                </article>
            @empty
                <div class="empty-state"><h2>Nenhum contato informado</h2><p>Os contatos aparecerão aqui quando houver inscrições.</p></div>
            @endforelse
        </div>
        <div class="pagination-links">{{ $registrations->links() }}</div>
    </main>
@endsection
