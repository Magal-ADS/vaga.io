@extends('layouts.app')

@section('title', 'Entrar na administração — ' . config('app.name'))

@section('content')
    <div class="login-wrap">
        <div class="login-side">
            <a href="{{ route('home') }}" class="brand" aria-label="Página inicial de {{ config('app.name') }}">
                <span class="brand-mark" aria-hidden="true">✦</span>
                <span><span class="brand-name">{{ config('app.name') }}</span><span class="brand-sub">Eventos &amp; excursões</span></span>
            </a>
            <h1>Boas jornadas começam com um encontro.</h1>
            <p>Encontros que aproximam, jornadas que inspiram.</p>
        </div>
        <main class="login-main">
            <div class="login-card">
                <a href="{{ route('home') }}" class="back-link">← Ver eventos sem entrar</a>
                <a href="{{ route('home') }}" class="brand" aria-label="Página inicial de {{ config('app.name') }}">
                    <span class="brand-mark" aria-hidden="true">✦</span>
                    <span><span class="brand-name">{{ config('app.name') }}</span><span class="brand-sub">Eventos &amp; excursões</span></span>
                </a>
                <span class="eyebrow">Bem-vindo de volta</span>
                <h2>Entre na sua conta</h2>
                <p class="muted">Acompanhe sua comunidade e organize os próximos encontros.</p>
                @if ($organizations->count() === 1)
                    <p class="muted small">Organização: {{ $organizations->first()->name }}</p>
                @endif
                <form action="{{ route('admin.login.store') }}" method="post">
                    @csrf
                    @if ($organizations->count() === 1)
                        <input type="hidden" name="organization_slug" value="{{ $organizations->first()->slug }}">
                    @else
                        <div class="field">
                            <label for="organization_slug">Identificador da organização</label>
                            <input class="input" id="organization_slug" name="organization_slug" type="text" value="{{ old('organization_slug') }}" autocomplete="organization" required>
                            @error('organization_slug') <p class="form-error" role="alert">{{ $message }}</p> @enderror
                        </div>
                    @endif
                    <div class="field">
                        <label for="email">E-mail</label>
                        <input class="input" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
                        @error('email') <p class="form-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div class="field">
                        <label for="password">Senha</label>
                        <input class="input" id="password" name="password" type="password" autocomplete="current-password" required>
                        @error('password') <p class="form-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <button class="btn" type="submit">Entrar</button>
                </form>
            </div>
        </main>
    </div>
@endsection
