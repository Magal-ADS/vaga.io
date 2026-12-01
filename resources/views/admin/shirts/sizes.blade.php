@extends('layouts.app')

@section('title', 'Tamanhos de camiseta — ' . config('app.name'))

@section('content')
    @include('admin.partials.header', ['active' => 'shirts'])
    <main class="main container">
        <a href="{{ route('admin.shirts.index') }}" class="back-link">← Voltar aos pedidos</a>
        <div class="section-heading"><div><span class="eyebrow">Camisetas</span><h2>Tamanhos disponíveis</h2><p class="muted">Cadastre os tamanhos antes de abrir os pedidos. Os infantis aparecem apenas no modelo normal; os adultos também aparecem no baby look. A ordem define como eles aparecem na inscrição.</p></div></div>
        @if (session('success'))<div class="admin-success" role="status">{{ session('success') }}</div>@endif
        @if ($errors->any())<div class="registration-alert" role="alert"><strong>Revise os dados.</strong><ul>@foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>@endif
        <section class="panel"><h3>Adicionar tamanho</h3>
            <form action="{{ route('admin.shirt-sizes.store') }}" method="post" class="shirt-size-form">
                @csrf
                <div class="field"><label for="new-size-label">Tamanho *</label><input class="input" id="new-size-label" name="label" value="{{ old('label') }}" maxlength="20" placeholder="Ex.: M, GG ou 12 anos" required></div>
                <div class="field"><label for="new-size-category">Categoria *</label><select class="select" id="new-size-category" name="category" required><option value="infantil" @selected(old('category') === 'infantil')>Infantil</option><option value="adulto" @selected(old('category', 'adulto') === 'adulto')>Adulto</option></select></div>
                <div class="field"><label for="new-size-order">Ordem *</label><input class="input" id="new-size-order" name="sort_order" type="number" min="0" max="9999" value="{{ old('sort_order', $sizes->whereNull('deleted_at')->count() + 1) }}" required></div>
                <button class="btn" type="submit">Salvar tamanho</button>
            </form>
        </section>
        <section class="panel"><h3>Tamanhos cadastrados</h3>
            @forelse ($sizes as $size)
                <div class="shirt-size-row">
                    <form action="{{ route('admin.shirt-sizes.update', $size) }}" method="post" class="shirt-size-form">
                        @csrf @method('PUT')
                        <div class="field"><label for="size-label-{{ $size->id }}">Tamanho</label><input class="input" id="size-label-{{ $size->id }}" name="label" value="{{ $size->label }}" maxlength="20" @disabled($size->trashed()) required></div>
                        <div class="field"><label for="size-category-{{ $size->id }}">Categoria</label><select class="select" id="size-category-{{ $size->id }}" name="category" @disabled($size->trashed()) required><option value="infantil" @selected($size->category === 'infantil')>Infantil</option><option value="adulto" @selected($size->category === 'adulto')>Adulto</option></select></div>
                        <div class="field"><label for="size-order-{{ $size->id }}">Ordem</label><input class="input" id="size-order-{{ $size->id }}" name="sort_order" type="number" min="0" max="9999" value="{{ $size->sort_order }}" @disabled($size->trashed()) required></div>
                        @unless ($size->trashed())<button class="btn btn-outline btn-sm" type="submit">Salvar</button>@endunless
                    </form>
                    <span class="small muted">{{ ucfirst($size->category) }} · {{ $size->shirt_orders_count }} pedido(s){{ $size->trashed() ? ' · Arquivado' : '' }}</span>
                    @if ($size->trashed())
                        <form method="post" action="{{ route('admin.shirt-sizes.restore', $size) }}">@csrf<button class="btn btn-outline btn-sm" type="submit">Reativar</button></form>
                    @else
                        <form method="post" action="{{ route('admin.shirt-sizes.destroy', $size) }}" onsubmit="return confirm('Arquivar este tamanho para novos pedidos?')">@csrf @method('DELETE')<button class="btn btn-outline btn-sm" type="submit">Arquivar</button></form>
                    @endif
                </div>
            @empty
                <p class="muted">Nenhum tamanho cadastrado.</p>
            @endforelse
        </section>
    </main>
@endsection
