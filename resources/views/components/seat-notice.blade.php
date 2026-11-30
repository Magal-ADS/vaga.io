@props(['registrationStatus', 'paymentStatus' => null])

@if ($registrationStatus === \App\Enums\RegistrationStatus::Canceled)
    <div class="seat-notice seat-notice-canceled" role="status">
        <span class="seat-notice-icon" aria-hidden="true">×</span>
        <div><strong>Inscrição cancelada</strong><p>Esta inscrição não garante vaga. Entre em contato com a organização se precisar de ajuda.</p></div>
    </div>
@elseif ($registrationStatus === \App\Enums\RegistrationStatus::Confirmed && $paymentStatus === \App\Enums\PaymentStatus::Paid)
    <div class="seat-notice seat-notice-confirmed" role="status">
        <span class="seat-notice-icon" aria-hidden="true">✓</span>
        <div><strong>Vaga garantida!</strong><p>O pagamento da inscrição foi confirmado pela organização. Sua vaga no evento está garantida.</p></div>
    </div>
@elseif ($registrationStatus === \App\Enums\RegistrationStatus::Confirmed && $paymentStatus === \App\Enums\PaymentStatus::Exempt)
    <div class="seat-notice seat-notice-confirmed" role="status">
        <span class="seat-notice-icon" aria-hidden="true">✓</span>
        <div><strong>Vaga garantida!</strong><p>A organização autorizou a isenção da inscrição. Sua vaga no evento está garantida.</p></div>
    </div>
@else
    <div class="seat-notice seat-notice-pending" role="status">
        <span class="seat-notice-icon" aria-hidden="true">!</span>
        <div><strong>Pré-inscrição em espera</strong><p>Seus dados foram recebidos, mas a vaga ainda não está garantida. Você fica na fila de espera até a organização confirmar o pagamento da inscrição.</p></div>
    </div>
@endif
