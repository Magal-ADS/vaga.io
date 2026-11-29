@extends('layouts.app')

@section('title', 'Painel administrativo — ' . config('app.name'))

@section('content')
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-6 py-5">
            <div>
                <a href="{{ route('admin.dashboard') }}" class="text-xl font-bold">{{ config('app.name') }}</a>
                <p class="text-sm text-slate-600">{{ $organization->name }}</p>
            </div>
            <form action="{{ route('admin.logout') }}" method="post">
                @csrf
                <button type="submit" class="rounded-lg border border-slate-300 px-4 py-2 font-semibold hover:bg-slate-50">Sair</button>
            </form>
        </div>
    </header>
    <main class="mx-auto max-w-6xl px-6 py-12">
        <p class="text-sm font-semibold uppercase tracking-[0.18em] text-amber-700">Painel administrativo</p>
        <h1 class="mt-2 text-4xl font-semibold">Olá, {{ auth()->user()->name }}!</h1>
        <p class="mt-3 text-slate-600">Acompanhe os eventos e inscrições da sua organização.</p>

        <div class="mt-9 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['Eventos', $events->count()],
                ['Inscritos', $registrationCount],
                ['Pagos', $paidCount],
                ['Pendentes', $pendingCount],
            ] as [$label, $value])
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <p class="text-sm text-slate-600">{{ $label }}</p>
                    <strong class="mt-2 block text-3xl">{{ $value }}</strong>
                </div>
            @endforeach
        </div>

        <section class="mt-12">
            <h2 class="text-2xl font-semibold">Eventos da organização</h2>
            <div class="mt-5 grid gap-4">
                @forelse ($events as $event)
                    <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                        <h3 class="text-xl font-semibold">{{ $event->title }}</h3>
                        <p class="mt-2 text-sm text-slate-600">{{ $event->starts_on->translatedFormat('d \d\e F \d\e Y') }} · {{ $event->location }}</p>
                        <p class="mt-3 text-sm">{{ $event->registrations_count }} inscritos</p>
                    </article>
                @empty
                    <p class="rounded-2xl border border-slate-200 bg-white p-6 text-slate-600">Nenhum evento cadastrado.</p>
                @endforelse
            </div>
        </section>
    </main>
@endsection
