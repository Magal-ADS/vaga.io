@extends('layouts.app')

@section('title', 'Pedir camiseta — ' . $event->title)

@section('content')
    @include('partials.public-header', ['active' => 'events'])
    <main class="main container public-registration">
        <a href="{{ $eventUrl }}" class="back-link">← Voltar ao evento</a>
        <div class="registration-heading"><span class="eyebrow">{{ $event->organization->name }}</span><h1>Pedido de camiseta</h1><p>Peça a camiseta sem fazer uma inscrição no retiro. Este pedido não reserva vaga no evento.</p></div>
        @if (! $event->shirt_enabled || $event->ends_on->lt(today()) || $sizes->isEmpty())
            <div class="empty-state"><h2>Pedidos indisponíveis</h2><p>A organização ainda não abriu pedidos de camiseta ou não cadastrou os tamanhos.</p></div>
        @else
            @if ($errors->any())<div class="registration-alert" role="alert"><strong>Revise os campos indicados.</strong><ul>@foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>@endif
            <form method="post" action="{{ $storeUrl }}" class="panel shirt-order-form" x-data="shirtOrderForm({{ (float) $event->shirt_price }})" x-on:submit="submitting = true">
                @csrf
                @include('events.partials.shirt-artwork')
                <div class="form-grid two">
                    <div class="field full"><label for="shirt-name">Nome completo *</label><input class="input" id="shirt-name" name="name" value="{{ old('name') }}" autocomplete="name" maxlength="255" required></div>
                    <div class="field"><label for="shirt-phone">Telefone com DDD *</label><input class="input" id="shirt-phone" name="phone" type="tel" inputmode="tel" value="{{ old('phone') }}" placeholder="(16) 99999-9999" autocomplete="tel" x-on:input="formatPhone($event.target)" required></div>
                    <div class="field"><label for="shirt-model">Modelo *</label><select class="select" id="shirt-model" name="model" x-ref="shirtModel" x-on:change="filterShirtSizes($refs.shirtModel, $refs.shirtSize)" required><option value="">Selecione</option><option value="infantil" @selected(old('model') === 'infantil')>Infantil</option><option value="normal" @selected(old('model') === 'normal')>Normal</option><option value="baby_look" @selected(old('model') === 'baby_look')>Baby look</option></select></div>
                    <div class="field"><label for="shirt-size">Tamanho *</label><select class="select" id="shirt-size" name="shirt_size_id" x-ref="shirtSize" required><option value="">Selecione</option>@foreach ($sizes as $size)<option value="{{ $size->id }}" data-category="{{ $size->category }}" @selected(old('shirt_size_id') == $size->id)>{{ $size->label }}</option>@endforeach</select></div>
                    <div class="field"><label for="shirt-quantity">Quantidade *</label><input class="input" id="shirt-quantity" name="quantity" type="number" min="1" max="10" value="{{ old('quantity', 1) }}" x-model.number="quantity" required></div>
                </div>
                <p class="registration-total">Valor unitário: R$ {{ number_format((float) $event->shirt_price, 2, ',', '.') }} · Total: <strong x-text="total">R$ {{ number_format((float) $event->shirt_price, 2, ',', '.') }}</strong></p>
                <div class="privacy-notice"><h3>Aviso de privacidade</h3><p>{{ $event->organization->name }} usará seu nome e telefone somente para organizar o pedido de camiseta e entrar em contato sobre pagamento e entrega. Você pode solicitar correção ou exclusão à organização, observados os prazos legais de guarda.</p></div>
                <label class="consent-row"><input type="checkbox" name="privacy_accepted" value="1" @checked(old('privacy_accepted')) required><span>Li e aceito o aviso de privacidade para enviar o pedido. *</span></label>
                <div class="registration-honeypot" aria-hidden="true"><label for="shirt-website">Site</label><input id="shirt-website" name="website" tabindex="-1" autocomplete="off"></div>
                <div class="form-actions"><button class="btn btn-primary" type="submit" :disabled="submitting">Enviar pedido de camiseta</button></div>
            </form>
        @endif
    </main>
    @include('partials.public-footer')
@endsection
