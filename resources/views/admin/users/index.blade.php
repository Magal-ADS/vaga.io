@extends('layouts.app')

@section('title', 'Equipe — ' . config('app.name'))

@section('content')
    @include('admin.partials.header', ['active' => 'users'])
    <main class="main container">
        <div class="section-heading">
            <div><span class="eyebrow">Organização</span><h2>Equipe administrativa</h2><p class="muted">Cada pessoa usa seu próprio e-mail e senha para acessar o painel.</p></div>
            <a class="btn" href="{{ route('admin.users.create') }}">Adicionar administrador</a>
        </div>

        @if (session('success'))
            <div class="admin-success" role="status">{{ session('success') }}</div>
        @endif

        <div class="admin-events">
            @foreach ($users as $user)
                <article class="admin-event">
                    <div>
                        <h3>{{ $user->name }} @if ($user->is(auth()->user()))<span class="soon">Você</span>@endif</h3>
                        <div class="meta">
                            <span>{{ $user->email }}</span>
                            <span>{{ $user->role === \App\Enums\UserRole::Owner ? 'Responsável principal' : 'Administrador' }}</span>
                            <span class="badge {{ $user->trashed() ? 'badge-canceled' : 'badge-paid' }}">{{ $user->trashed() ? 'Desativado' : 'Ativo' }}</span>
                        </div>
                    </div>
                    <div class="registration-actions">
                        @if (! $user->trashed())
                            @can('update', $user)
                                <a class="btn btn-outline btn-sm" href="{{ route('admin.users.edit', $user->id) }}">Editar</a>
                            @endcan
                            @can('delete', $user)
                                <form method="post" action="{{ route('admin.users.destroy', $user->id) }}" onsubmit="return confirm('Desativar o acesso deste administrador?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-danger btn-sm" type="submit">Desativar</button>
                                </form>
                            @endcan
                        @else
                            @can('restore', $user)
                                <form method="post" action="{{ route('admin.users.restore', $user->id) }}">
                                    @csrf
                                    <button class="btn btn-outline btn-sm" type="submit">Reativar</button>
                                </form>
                            @endcan
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    </main>
@endsection
