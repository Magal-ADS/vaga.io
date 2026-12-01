@extends('layouts.app')

@section('title', 'Pedidos de camisetas — ' . config('app.name'))

@section('content')
    @include('admin.partials.header', ['active' => 'shirts'])
    <main class="main container">
        <div class="section-heading"><div><span class="eyebrow">Operação manual</span><h2>Camisetas</h2><p class="muted">Pedidos feitos junto da inscrição e pedidos somente de camiseta.</p></div><a class="btn btn-outline" href="{{ route('admin.shirt-sizes.index') }}">Gerenciar tamanhos</a></div>
        @if (session('success'))<div class="admin-success" role="status">{{ session('success') }}</div>@endif
        @if ($errors->any())<div class="registration-alert" role="alert"><strong>Não foi possível salvar o pagamento.</strong><ul>@foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>@endif
        <div class="stat-grid"><div class="stat-card"><span class="stat-label">Pedidos</span><strong>{{ $totalOrders }}</strong></div><div class="stat-card"><span class="stat-label">Não pagos</span><strong>{{ $pendingOrders }}</strong></div></div>
        <section class="panel shirt-summary"><h3>Quantidade por tamanho</h3><div class="shirt-summary-list">@forelse ($sizes as $size)<div><strong>{{ $size->label }}</strong><span>{{ $summary[$size->id] ?? 0 }} un.{{ $size->trashed() ? ' · Arquivado' : '' }}</span></div>@empty<p class="muted">Cadastre os tamanhos para receber pedidos.</p>@endforelse</div></section>
        <form method="get" action="{{ route('admin.shirts.index') }}" class="filters admin-filters">
            <div class="field"><label for="shirt-event">Evento</label><select class="select" id="shirt-event" name="event"><option value="">Todos</option>@foreach ($events as $event)<option value="{{ $event->id }}" @selected($eventId === $event->id)>{{ $event->title }}</option>@endforeach</select></div>
            <div class="field"><label for="shirt-size-filter">Tamanho</label><select class="select" id="shirt-size-filter" name="size"><option value="">Todos</option>@foreach ($sizes as $size)<option value="{{ $size->id }}" @selected($sizeId === $size->id)>{{ $size->label }}</option>@endforeach</select></div>
            <div class="field"><label for="shirt-status">Pagamento</label><select class="select" id="shirt-status" name="status"><option value="">Todos</option><option value="paid" @selected($status === 'paid')>Pago</option><option value="unpaid" @selected($status === 'unpaid')>Não pago</option></select></div>
            <div class="field"><label for="shirt-source">Origem</label><select class="select" id="shirt-source" name="source"><option value="">Todas</option><option value="registration" @selected($source === 'registration')>Com inscrição</option><option value="separate" @selected($source === 'separate')>Somente camiseta</option></select></div>
            <button class="btn" type="submit">Filtrar</button>
        </form>
        <div class="shirt-order-list">
            @forelse ($orders as $order)
                @php $payment = $order->payments->firstWhere('type', 'shirt'); @endphp
                <article class="panel shirt-order-card">
                    <div class="shirt-order-heading"><div><span class="eyebrow">{{ $order->registration_id ? 'Com inscrição' : 'Somente camiseta' }} · {{ $order->event->title }}</span><h3>{{ $order->name }}</h3><p class="muted small">{{ $order->phone }} @if ($order->tracking_code) · Código {{ $order->tracking_code }} @endif</p></div><x-payment-badge :status="$order->payment_status" /></div>
                    <p><strong>{{ $order->quantity }} un. · {{ $order->size?->label ?? 'Tamanho não disponível' }} · {{ $order->model->value === 'baby_look' ? 'Baby look' : 'Normal' }}</strong> · R$ {{ number_format((float) $order->total_amount, 2, ',', '.') }}</p>
                    @if ($order->registration_id)
                        <a class="btn btn-outline btn-sm" href="{{ route('admin.registrations.show', $order->registration_id) }}">Ver inscrição e pagamento →</a>
                    @elseif ($payment)
                        <details class="shirt-payment-details" @if ((string) old('payment_id') === (string) $payment->id) open @endif><summary>Registrar pagamento da camiseta</summary>
                            @include('admin.shirts.payment-form', ['payment' => $payment])
                        </details>
                    @endif
                </article>
            @empty
                <div class="empty-state"><h3>Nenhum pedido encontrado</h3><p>Os pedidos de camiseta aparecerão aqui.</p></div>
            @endforelse
        </div>
        <div class="pagination-links">{{ $orders->links() }}</div>
    </main>
@endsection
