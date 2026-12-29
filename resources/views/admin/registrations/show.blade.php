@extends('layouts.app')

@section('title')Inscrição de {{ $registration->full_name }} — {{ config('app.name') }}@endsection

@section('content')
    @include('admin.partials.header', ['active' => 'registrations'])
    <main class="main container">
        <a href="{{ route('admin.registrations.index', ['event' => $registration->event_id]) }}" class="back-link">← Inscrições do evento</a>
        @if (session('success'))<div class="admin-success" role="status">{{ session('success') }} @if (session('group_update'))<a href="{{ route('admin.registrations.index', ['group_status' => session('group_update')]) }}">Ver a lista correspondente →</a>@endif</div>@endif
        @if ($errors->any())<div class="registration-alert" role="alert">Não foi possível salvar a alteração. Revise os campos indicados.</div>@endif
        <div class="section-heading"><div><span class="eyebrow">Inscrição {{ $registration->tracking_code }}</span><h2>{{ $registration->full_name }} @if ($registration->is_demo)<span class="soon">Demonstração</span>@endif</h2><p class="muted">{{ $registration->event->title }}</p></div></div>
        <div class="panel detail-grid">
            <div>
                <div class="info-block"><h4>Contato do participante</h4><p>{{ $registration->phone ?: 'Não possui telefone' }}</p></div>
                <div class="info-block"><h4>Data de nascimento</h4><p>{{ $registration->birth_date->format('d/m/Y') }} · {{ $registration->age }} anos</p></div>
                @if ($registration->ageExceptionCode)<div class="info-block"><h4>Liberação de idade</h4><p>Autorizada para {{ $registration->ageExceptionCode->authorized_age }} anos no início do evento.</p><p>Justificativa: {{ $registration->ageExceptionCode->reason }}</p></div>@endif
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
                @if ($registration->duplicateOf)
                    <p><strong>Duplicata de</strong><br><a href="{{ route('admin.registrations.show', $registration->duplicateOf) }}">{{ $registration->duplicateOf->tracking_code }}</a></p>
                    @if ($duplicateAuditLog)<p class="small muted">Cancelada por {{ $duplicateAuditLog->user?->name ?? 'Administrador indisponível' }} em {{ $duplicateAuditLog->created_at->format('d/m/Y H:i') }}. Motivo: {{ $duplicateAuditLog->after_values['reason'] ?? 'Não informado' }}</p>@endif
                @endif
                @if ($registration->payments->first())
                    @php $payment = $registration->payments->first(); @endphp
                    <p><strong>Pagamento</strong><br><x-payment-badge :status="$payment->status" /></p>
                    <p><strong>Valor</strong><br>R$ {{ number_format((float) $payment->amount, 2, ',', '.') }}</p>
                @endif
                <p><strong>Grupo</strong><br>{{ $registration->joined_group ? 'Já entrou' : 'Ainda não entrou' }}</p>
                @if ($registration->status !== \App\Enums\RegistrationStatus::Canceled)<form method="post" action="{{ route('admin.registrations.group.update', $registration) }}">@csrf @method('PATCH')<input type="hidden" name="joined_group" value="{{ $registration->joined_group ? '0' : '1' }}"><button class="btn btn-outline btn-sm" type="submit">{{ $registration->joined_group ? 'Marcar como fora do grupo' : 'Confirmar entrada no grupo' }}</button></form>@endif
            </aside>
        </div>
        <section class="payment-section" aria-labelledby="payments-heading">
            <div class="section-heading"><div><span class="eyebrow">Operação manual</span><h2 id="payments-heading">Pagamentos</h2><p class="muted">Registre o recebimento, um comprovante ou uma isenção. As mudanças são identificadas pelo administrador.</p></div></div>
            @if ($registration->status === \App\Enums\RegistrationStatus::Canceled)<p class="muted">Inscrição cancelada. Os pagamentos permanecem no histórico e não podem ser editados aqui.</p>@endif
            <div class="payment-card-grid">
                @if ($registration->status !== \App\Enums\RegistrationStatus::Canceled)
                @foreach ($registration->payments as $payment)
                    @include('admin.registrations.payment-form', ['payment' => $payment, 'isShirt' => false])
                @endforeach
                @foreach ($registration->shirtOrders as $order)
                    @foreach ($order->payments as $payment)
                        @include('admin.registrations.payment-form', ['payment' => $payment, 'isShirt' => true])
                    @endforeach
                @endforeach
                @endif
            </div>
            @if ($registration->exemptions->isNotEmpty())
                <div class="panel exemption-detail"><h3>Isenção autorizada</h3>@foreach ($registration->exemptions as $exemption)<p>{{ $exemption->reason }} · {{ $exemption->authorizedBy?->name ?? 'Administrador não disponível' }} · {{ $exemption->authorized_at->format('d/m/Y H:i') }}</p>@endforeach</div>
            @endif
            @if ($paymentAuditLogs->isNotEmpty())
                <div class="panel payment-history"><h3>Histórico de pagamentos</h3><ul>@foreach ($paymentAuditLogs as $log)<li><strong>{{ $log->user?->name ?? 'Administrador não disponível' }}</strong> · {{ $log->created_at->format('d/m/Y H:i') }} · {{ match ($log->after_values['status'] ?? '') {'paid' => 'Pago', 'exempt' => 'Isento', default => 'Não pago'} }} · R$ {{ number_format((float) ($log->after_values['amount'] ?? 0), 2, ',', '.') }}</li>@endforeach</ul></div>
            @endif
        </section>
        @if ($registration->status !== \App\Enums\RegistrationStatus::Canceled)
            <section class="payment-section" aria-labelledby="duplicate-heading">
                <div class="section-heading"><div><span class="eyebrow">Correção administrativa</span><h2 id="duplicate-heading">Cancelar inscrição duplicada</h2><p class="muted">Confira as duas inscrições antes de continuar. Inscrições com pagamento recebido exigem resolução financeira prévia. O histórico será preservado.</p></div></div>
                <form class="panel registration-form" method="post" action="{{ route('admin.registrations.duplicate.cancel', $registration) }}" onsubmit="return confirm('Confirmar o cancelamento desta inscrição duplicada?')">
                    @csrf @method('PATCH')
                    <div class="field"><label for="kept_registration_code">Código da inscrição que será mantida *</label><input class="input" id="kept_registration_code" name="kept_registration_code" value="{{ old('kept_registration_code') }}" required maxlength="20">@error('kept_registration_code')<p class="form-error">{{ $message }}</p>@enderror</div>
                    <div class="field"><label for="duplicate_reason">Motivo do cancelamento *</label><textarea class="textarea" id="duplicate_reason" name="reason" required minlength="10" maxlength="500">{{ old('reason') }}</textarea>@error('reason')<p class="form-error">{{ $message }}</p>@enderror</div>
                    <div class="field"><label><input type="checkbox" name="confirm" value="1" required> Conferi as inscrições e quero cancelar esta duplicata.</label>@error('confirm')<p class="form-error">{{ $message }}</p>@enderror</div>
                    <button class="btn btn-outline" type="submit">Cancelar duplicata</button>
                </form>
            </section>
        @endif
    </main>
@endsection
