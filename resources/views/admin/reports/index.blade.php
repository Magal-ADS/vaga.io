@extends('layouts.app')

@section('title', 'Relatórios — ' . config('app.name'))

@section('content')
    @include('admin.partials.header', ['active' => 'reports'])
    <main class="main container">
        <div class="section-heading">
            <div>
                <span class="eyebrow">Exportações</span>
                <h2>Relatórios</h2>
                <p class="muted">Escolha a lista, o evento e a ordem dos nomes para baixar o arquivo.</p>
            </div>
        </div>

        <form method="get" action="{{ route('admin.reports.download') }}" class="panel report-form">
            <div class="form-grid two">
                <div class="field full">
                    <label for="type">Lista</label>
                    <select class="select" id="type" name="type" required>
                        @foreach ($types as $value => $label)
                            <option value="{{ $value }}" @selected(old('type') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <span class="field-hint">As listas de camisetas incluem pedidos feitos junto da inscrição e pedidos avulsos.</span>
                    @error('type') <span class="form-error">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="event">Evento</label>
                    <select class="select" id="event" name="event">
                        <option value="">Todos os eventos</option>
                        @foreach ($events as $event)
                            <option value="{{ $event->id }}" @selected(old('event') == $event->id)>{{ $event->title }}</option>
                        @endforeach
                    </select>
                    @error('event') <span class="form-error">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="order">Ordenar por</label>
                    <select class="select" id="order" name="order" required>
                        <option value="alphabetical">Ordem alfabética</option>
                        <option value="registration">Ordem de inscrição ou pedido</option>
                    </select>
                    @error('order') <span class="form-error">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="format">Formato</label>
                    <select class="select" id="format" name="format" required>
                        <option value="xlsx">Excel (.xlsx)</option>
                        <option value="pdf">PDF (.pdf)</option>
                    </select>
                    @error('format') <span class="form-error">{{ $message }}</span> @enderror
                </div>
            </div>
            <button class="btn" type="submit">Baixar relatório</button>
        </form>
        <details class="panel report-tutorial">
            <summary>▶ Como usar os relatórios — vídeo de 2 min 19 s</summary>
            <p class="muted small">Veja as listas, os filtros e o download passo a passo. O vídeo tem legendas e não precisa de áudio.</p>
            <video controls preload="none" playsinline aria-label="Tutorial do menu Relatórios">
                <source src="{{ route('admin.reports.tutorial') }}" type="video/mp4">
                Seu navegador não reproduz este vídeo. <a href="{{ route('admin.reports.tutorial') }}">Abrir tutorial</a>.
            </video>
        </details>
    </main>
@endsection
