@extends('layouts.app')

@section('title')Liberação de idade — {{ $event->title }} — {{ config('app.name') }}@endsection

@section('content')
    @include('admin.partials.header', ['active' => 'events'])
    <main class="main container">
        <a href="{{ route('admin.events.show', $event) }}" class="back-link">← Voltar ao evento</a>
        <div class="section-heading"><div><span class="eyebrow">{{ $event->title }}</span><h2>Liberação de idade</h2><p class="muted">A idade mínima pública continua em {{ $event->minimum_age }} anos no início do evento. Cada código libera uma inscrição na idade indicada.</p></div></div>

        @if (session('success'))<div class="admin-success" role="status">{{ session('success') }}</div>@endif
        @if (session('generated_age_exception_code'))
            <div class="panel age-code-result" role="status"><h3>Código para enviar à família</h3><p class="age-code-value">{{ session('generated_age_exception_code') }}</p><p>Copie agora. Por segurança, o código não aparecerá novamente nesta lista.</p></div>
        @endif
        @if ($errors->any())<div class="registration-alert" role="alert">Confira os campos da liberação. @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif

        <details class="panel report-tutorial registration-tutorial">
            <summary>Como gerar um código de liberação — vídeo rápido</summary>
            <p class="muted small">Tutorial com legendas, sem áudio, gravado com dados fictícios.</p>
            <video controls preload="none" playsinline aria-label="Tutorial de liberação de idade">
                <source src="{{ route('admin.events.age-exceptions.tutorial', $event) }}" type="video/mp4">
                Seu navegador não reproduz este vídeo. <a href="{{ route('admin.events.age-exceptions.tutorial', $event) }}">Abrir tutorial</a>.
            </video>
        </details>

        <div class="panel age-exception-panel">
            <h3>Gerar código</h3>
            <p>Escolha a idade que a pessoa terá no início do evento. O código só funciona para essa idade, neste evento e uma única vez. Informe a razão da exceção para a equipe, sem dados pessoais da criança.</p>
            <form method="post" action="{{ route('admin.events.age-exceptions.store', $event) }}" class="form-grid two">
                @csrf
                <div class="field"><label for="authorized_age">Idade liberada *</label><input class="input" id="authorized_age" name="authorized_age" type="number" min="0" max="{{ max(0, $event->minimum_age - 1) }}" value="{{ old('authorized_age', max(0, $event->minimum_age - 1)) }}" required>@error('authorized_age')<p class="form-error">{{ $message }}</p>@enderror</div>
                <div class="field"><label for="duration_minutes">Validade *</label><select class="select" id="duration_minutes" name="duration_minutes" required><option value="30" @selected(old('duration_minutes') == '30')>30 minutos</option><option value="60" @selected(old('duration_minutes') == '60')>1 hora</option><option value="1440" @selected(old('duration_minutes') == '1440')>1 dia</option></select>@error('duration_minutes')<p class="form-error">{{ $message }}</p>@enderror</div>
                <div class="field full"><label for="reason">Justificativa *</label><textarea class="textarea" id="reason" name="reason" minlength="10" maxlength="1000" required placeholder="Explique por que esta participação foi autorizada">{{ old('reason') }}</textarea>@error('reason')<p class="form-error">{{ $message }}</p>@enderror</div>
                <div class="field full"><button class="btn" type="submit">Gerar código</button></div>
            </form>
        </div>

        <section class="panel age-exception-panel" aria-labelledby="age-exception-history"><h3 id="age-exception-history">Liberações deste evento</h3>
            @forelse ($codes as $code)
                <article class="info-block">
                    <h4>{{ $code->authorized_age }} anos ·
                        @if ($code->used_at)
                            Usado
                        @elseif ($code->revoked_at)
                            Cancelado
                        @elseif ($code->expires_at->isPast())
                            Vencido
                        @else
                            Válido até {{ $code->expires_at->format('d/m/Y H:i') }}
                        @endif
                    </h4>
                    <p>{{ $code->reason }}</p>
                    <p class="muted small">Criado por {{ $code->creator->name }} em {{ $code->created_at->format('d/m/Y H:i') }} · Vence em {{ $code->expires_at->format('d/m/Y H:i') }}</p>
                    @if ($code->registration)<p>Usado na <a href="{{ route('admin.registrations.show', $code->registration) }}">inscrição de {{ $code->registration->full_name }}</a>.</p>@endif
                    @if (! $code->used_at && ! $code->revoked_at && $code->expires_at->isFuture())
                        <form method="post" action="{{ route('admin.events.age-exceptions.destroy', ['event' => $event, 'code' => $code]) }}" onsubmit="return confirm('Cancelar este código? Ele deixará de funcionar.')">@csrf @method('DELETE')<button class="btn btn-outline btn-sm" type="submit">Cancelar código</button></form>
                    @endif
                </article>
            @empty
                <p>Nenhum código gerado para este evento.</p>
            @endforelse
        </section>
    </main>
@endsection
