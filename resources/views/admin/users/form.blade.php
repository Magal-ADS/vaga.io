@extends('layouts.app')

@section('title', ($user ? 'Editar administrador' : 'Adicionar administrador') . ' — ' . config('app.name'))

@section('content')
    @include('admin.partials.header', ['active' => 'users'])
    <main class="main container">
        <a class="back-link" href="{{ route('admin.users.index') }}">← Voltar para a equipe</a>
        <div class="section-heading">
            <div><span class="eyebrow">Equipe administrativa</span><h2>{{ $user ? 'Editar acesso' : 'Adicionar administrador' }}</h2><p class="muted">{{ $user ? 'Atualize os dados desta conta. Deixe a senha em branco para mantê-la.' : 'A nova pessoa terá acesso completo aos dados da organização.' }}</p></div>
        </div>

        <form class="panel" method="post" action="{{ $user ? route('admin.users.update', $user->id) : route('admin.users.store') }}">
            @csrf
            @if ($user) @method('PUT') @endif
            <div class="form-grid two">
                <div class="field">
                    <label for="name">Nome *</label>
                    <input class="input" id="name" name="name" type="text" value="{{ old('name', $user?->name) }}" maxlength="255" autocomplete="name" required autofocus>
                    @error('name') <p class="form-error" role="alert">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label for="email">E-mail de acesso *</label>
                    <input class="input" id="email" name="email" type="email" value="{{ old('email', $user?->email) }}" maxlength="255" autocomplete="email" required>
                    @error('email') <p class="form-error" role="alert">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label for="password">{{ $user ? 'Nova senha' : 'Senha inicial *' }}</label>
                    <input class="input" id="password" name="password" type="password" minlength="8" autocomplete="new-password" {{ $user ? '' : 'required' }}>
                    <span class="field-hint">Pelo menos 8 caracteres. {{ $user ? 'Deixe em branco para manter a senha atual.' : 'Informe a senha à pessoa de forma privada; o sistema não envia convites.' }}</span>
                    @error('password') <p class="form-error" role="alert">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label for="password_confirmation">Confirmar {{ $user ? 'nova senha' : 'senha *' }}</label>
                    <input class="input" id="password_confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password" {{ $user ? '' : 'required' }}>
                </div>
            </div>
            <div class="form-actions">
                <a class="btn btn-outline" href="{{ route('admin.users.index') }}">Cancelar</a>
                <button class="btn" type="submit">{{ $user ? 'Salvar alterações' : 'Criar administrador' }}</button>
            </div>
        </form>
    </main>
@endsection
