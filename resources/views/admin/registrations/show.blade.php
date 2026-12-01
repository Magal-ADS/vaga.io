@extends('layouts.app')

@section('title')Inscrição de {{ $registration->full_name }} — {{ config('app.name') }}@endsection

@section('content')
    @include('admin.partials.header', ['active' => 'registrations'])
    <main class="main container">
        <a href="{{ route('admin.registrations.index', ['event' => $registration->event_id]) }}" class="back-link">← Inscrições do evento</a>
        @if (session('success'))<div class="demo-notice" role="status">{{ session('success') }}</div>@endif
        @if ($errors->any())<div class="registration-alert" role="alert">Não foi possível atualizar o pagamento. Revise os campos indicados.</div>@endif
        <div class="section-heading"><div><span class="eyebrow">Inscrição {{ $registration->tracking_code }}</span><h2>{{ $registration->full_name }} @if ($registration->is_demo)<span class="soon">Demonstração</span>@endif</h2><p class="muted">{{ $registration->event->title }}</p></div></div>
        <div class="panel detail-grid">
            <div>
                <div class="info-block"><h4>Contato do participante</h4><p>{{ $registration->phone ?: 'Não possui telefone' }}</p></div>
                <div class="info-block"><h4>Data de nascimento</h4><p>{{ $registration->birth_date->format('d/m/Y') }} · {{ $registration->age }} anos</p></div>
                <div class="info-block"><h4>Endereço</h4><p>{{ $registration->address }}</p></div>
                <div class="emergency-block"><h3>Contatos de emergência</h3>
                    @if ($registration->guardian_one_name)<p><strong>Responsável 1:</strong> {{ $registration->guardian_one_name }} · {{ $registration->guardian_one_phone }}</p>@endif
                    @if ($registration->guardian_two_name)<p><strong>Responsável 2:</strong> {{ $registration->guardian_two_name }} · {{ $registration->guardian_two_phone }}</p>@endif
                    @unless ($registration->guardian_one_name || $registration->guardian_two_name)<p>Não informados.</p>@endunless
                </div>
                <div class="info-block"><h4>Cuidados de saúde</h4>
                    <p><strong>Alergias:</strong> {{ $registration->allergy ?: 'Não informadas' }}</p>
                    <p><strong>Restrições alimentares:</strong> {{ $registration->dietary_restriction ?: 'Não informadas' }}</p>
                    <p><strong>Remédio de uso contínuo:</strong> {{ match ($registration->uses_continuous_medication) {'1' => 'Sim', '0' => 'Não', default => 'Não informado'} }}</p>
                    @if ($registration->uses_continuous_medication === '1')<p><strong>Qual(is):</strong> {{ $registration->continuous_medication_details }}</p>@endif
                </div>
                @if ($registration->photos->isNotEmpty())
                    <div class="info-block"><h4>Fotos privadas</h4><div class="registration-actions">@foreach ($registration->photos as $photo)<a class="btn btn-outline btn-sm" href="{{ route('admin.registrations.photos.show', ['registration' => $registration->id, 'photo' => $photo->id]) }}" target="_blank" rel="noopener">{{ match ($photo->type->value) {'current' => 'Foto atual', 'childhood' => 'Foto de criança', default => 'Foto com a família'} }}</a>@endforeach</div></div>
                @endif
            </div>
            <aside>
                <p><strong>Situação da inscrição</strong><br>{{ match ($registration->status->value) {'confirmed' => 'Confirmada', 'canceled' => 'Cancelada', default => 'Pendente'} }}</p>
                @if ($registration->payments->first())
                    @php $payment = $registration->payments->first(); @endphp
                    <p><strong>Pagamento</strong><br><x-payment-badge :status="$payment->status" /></p>
                    <p><strong>Valor</strong><br>R$ {{ number_format((float) $payment->amount, 2, ',', '.') }}</p>
                @endif
                <p><strong>Grupo</strong><br>{{ $registration->joined_group ? 'Já entrou' : 'Ainda não entrou' }}</p>
                <form method="post" action="{{ route('admin.registrations.group.update', $registration) }}">@csrf @method('PATCH')<input type="hidden" name="joined_group" value="{{ $registration->joined_group ? '0' : '1' }}"><button class="btn btn-outline btn-sm" type="submit">{{ $registration->joined_group ? 'Marcar como fora do grupo' : 'Confirmar entrada no grupo' }}</button></form>
            </aside>
        </div>
        <section class="payment-section" aria-labelledby="payments-heading">
            <div class="section-heading"><div><span class="eyebrow">Operação manual</span><h2 id="payments-heading">Pagamentos</h2><p class="muted">Registre o recebimento, um comprovante ou uma isenção. As mudanças são identificadas pelo administrador.</p></div></div>
            <div class="payment-card-grid">
                @foreach ($registration->payments as $payment)
                    @include('admin.registrations.payment-form', ['payment' => $payment, 'isShirt' => false])
                @endforeach
                @foreach ($registration->shirtOrders as $order)
                    @foreach ($order->payments as $payment)
                        @include('admin.registrations.payment-form', ['payment' => $payment, 'isShirt' => true])
                    @endforeach
                @endforeach
            </div>
            @if ($registration->exemptions->isNotEmpty())
                <div class="panel exemption-detail"><h3>Isenção autorizada</h3>@foreach ($registration->exemptions as $exemption)<p>{{ $exemption->reason }} · {{ $exemption->authorizedBy?->name ?? 'Administrador não disponível' }} · {{ $exemption->authorized_at->format('d/m/Y H:i') }}</p>@endforeach</div>
            @endif
            @if ($paymentAuditLogs->isNotEmpty())
                <div class="panel payment-history"><h3>Histórico de pagamentos</h3><ul>@foreach ($paymentAuditLogs as $log)<li><strong>{{ $log->user?->name ?? 'Administrador não disponível' }}</strong> · {{ $log->created_at->format('d/m/Y H:i') }} · {{ match ($log->after_values['status'] ?? '') {'paid' => 'Pago', 'exempt' => 'Isento', default => 'Não pago'} }} · R$ {{ number_format((float) ($log->after_values['amount'] ?? 0), 2, ',', '.') }}</li>@endforeach</ul></div>
            @endif
        </section>
    </main>
@endsection
