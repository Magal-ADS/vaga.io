@extends('layouts.app')

@section('content')
    <main class="mx-auto flex min-h-screen max-w-5xl flex-col justify-center px-6 py-16">
        <div class="mb-10 flex items-center gap-3">
            <span class="flex size-11 items-center justify-center rounded-xl bg-vaga-navy text-xl text-white">✦</span>
            <span class="text-xl font-bold">{{ config('app.name') }}</span>
        </div>
        <section class="max-w-2xl" x-data="{ mostrar: false }">
            <p class="mb-4 text-sm font-bold uppercase tracking-[0.18em] text-amber-700">Eventos e excursões</p>
            <h1 class="text-5xl font-semibold leading-tight tracking-tight sm:text-6xl">Encontros que aproximam, jornadas que inspiram.</h1>
            <p class="mt-6 text-lg text-slate-600">Um lugar para descobrir experiências e participar da vida da comunidade.</p>
            <button type="button" class="mt-8 rounded-xl bg-vaga-navy px-5 py-3 font-semibold text-white hover:bg-slate-800 focus-visible:outline-3 focus-visible:outline-offset-3 focus-visible:outline-vaga-gold" x-on:click="mostrar = !mostrar" x-text="mostrar ? 'Ocultar aviso' : 'Saiba mais'"></button>
            <p class="mt-4 text-sm text-slate-600" x-show="mostrar" x-cloak>Os eventos serão publicados aqui em breve.</p>
            <a href="{{ route('login') }}" class="mt-8 inline-block text-sm font-semibold underline underline-offset-4">Acessar administração →</a>
        </section>
    </main>
@endsection
