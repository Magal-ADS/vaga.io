@extends('layouts.app')

@section('title', 'Entrar na administração — ' . config('app.name'))

@section('content')
    <main class="mx-auto flex min-h-screen max-w-6xl items-center px-6 py-12">
        <div class="grid w-full overflow-hidden rounded-3xl bg-white shadow-xl md:grid-cols-2">
            <div class="bg-vaga-navy px-8 py-12 text-white sm:px-12 md:flex md:flex-col md:justify-center">
                <a href="{{ route('home') }}" class="mb-12 inline-flex items-center gap-3 text-lg font-bold text-white">
                    <span class="flex size-11 items-center justify-center rounded-xl bg-white/15 text-2xl">✦</span>
                    {{ config('app.name') }}
                </a>
                <p class="mb-3 text-sm font-semibold uppercase tracking-[0.2em] text-amber-200">Área administrativa</p>
                <h1 class="text-4xl font-semibold leading-tight">Organize encontros que ficam na memória.</h1>
                <p class="mt-5 text-slate-200">Entre para acompanhar sua organização e os próximos eventos.</p>
            </div>
            <div class="px-8 py-12 sm:px-12 md:py-16">
                <h2 class="text-3xl font-semibold">Acesse sua conta</h2>
                <p class="mt-2 text-slate-600">Use suas credenciais de administração.</p>

                <form action="{{ route('admin.login.store') }}" method="post" class="mt-8 space-y-5">
                    @csrf
                    @if ($organizations->count() === 1)
                        <input type="hidden" name="organization_slug" value="{{ $organizations->first()->slug }}">
                        <div>
                            <span class="block text-sm font-semibold">Organização</span>
                            <p class="mt-1 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-slate-700">{{ $organizations->first()->name }}</p>
                        </div>
                    @else
                        <div>
                            <label for="organization_slug" class="block text-sm font-semibold">Identificador da organização</label>
                            <input id="organization_slug" name="organization_slug" type="text" value="{{ old('organization_slug') }}" autocomplete="organization" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5 focus:border-vaga-navy focus:outline-none focus:ring-2 focus:ring-vaga-gold">
                            @error('organization_slug') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                        </div>
                    @endif
                    <div>
                        <label for="email" class="block text-sm font-semibold">E-mail</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5 focus:border-vaga-navy focus:outline-none focus:ring-2 focus:ring-vaga-gold">
                        @error('email') <p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="password" class="block text-sm font-semibold">Senha</label>
                        <input id="password" name="password" type="password" autocomplete="current-password" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5 focus:border-vaga-navy focus:outline-none focus:ring-2 focus:ring-vaga-gold">
                        @error('password') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" class="w-full rounded-xl bg-vaga-navy px-5 py-3 font-semibold text-white hover:bg-slate-800 focus-visible:outline-3 focus-visible:outline-offset-3 focus-visible:outline-vaga-gold">Entrar</button>
                </form>

                <a href="{{ route('home') }}" class="mt-7 inline-block text-sm font-semibold text-vaga-navy underline underline-offset-4">← Voltar para a página inicial</a>
            </div>
        </div>
    </main>
@endsection
