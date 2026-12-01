@php
    $editing = (string) old('payment_id') === (string) $payment->id;
    $currentStatus = $editing ? old('status', $payment->status->value) : $payment->status->value;
    $allowedMethods = collect(\App\Enums\PaymentMethod::cases())->filter(fn ($method) => in_array($method->value, $order->event->payment_methods ?? [], true));
@endphp
<form class="shirt-payment-form" method="post" enctype="multipart/form-data" action="{{ route('admin.shirts.payments.update', ['order' => $order->id, 'payment' => $payment->id]) }}" x-data="paymentEditor('{{ $currentStatus }}')">
    @csrf
    <input type="hidden" name="payment_id" value="{{ $payment->id }}">
    <div class="form-grid two">
        <div class="field"><label for="shirt-payment-status-{{ $payment->id }}">Situação *</label><select class="select" id="shirt-payment-status-{{ $payment->id }}" name="status" x-model="status" x-on:change="onStatusChange($event)" required><option value="unpaid">Não pago</option><option value="paid">Pago</option></select></div>
        <div class="field"><label for="shirt-payment-amount-{{ $payment->id }}">Valor (R$) *</label><input class="input" id="shirt-payment-amount-{{ $payment->id }}" name="amount" type="number" min="0" max="999999.99" step="0.01" value="{{ $editing ? old('amount', $payment->amount) : $payment->amount }}" required></div>
        <div class="field" x-show="status === 'paid'"><label for="shirt-payment-method-{{ $payment->id }}">Forma *</label><select class="select" id="shirt-payment-method-{{ $payment->id }}" name="method" :required="status === 'paid'" :disabled="status !== 'paid'"><option value="">Selecione</option>@foreach ($allowedMethods as $method)<option value="{{ $method->value }}" @selected(($editing ? old('method') : $payment->method?->value) === $method->value)>{{ $method->label() }}</option>@endforeach</select></div>
        <div class="field" x-show="status === 'paid'"><label for="shirt-payment-date-{{ $payment->id }}">Data do pagamento *</label><input class="input" id="shirt-payment-date-{{ $payment->id }}" name="paid_at" inputmode="numeric" maxlength="10" placeholder="dd/mm/aaaa" value="{{ $editing ? old('paid_at') : $payment->paid_at?->format('d/m/Y') }}" x-on:input="formatDate($event)" :required="status === 'paid'" :disabled="status !== 'paid'"></div>
        <div class="field full"><label for="shirt-payment-receipt-{{ $payment->id }}">Comprovante (opcional)</label><input class="input" id="shirt-payment-receipt-{{ $payment->id }}" name="receipt" type="file" accept="application/pdf,image/jpeg,image/png,image/webp" x-ref="receipt" x-on:change="onReceiptChange($event)"><span class="field-hint payment-receipt-selected" x-show="receiptName" x-text="`Arquivo selecionado: ${receiptName}`" role="status"></span></div>
    </div>
    @if ($payment->receipt_path)<div class="payment-receipt-links"><a href="{{ route('admin.shirts.payments.receipt', ['order' => $order->id, 'payment' => $payment->id]) }}" target="_blank" rel="noopener">Visualizar comprovante</a><a href="{{ route('admin.shirts.payments.receipt', ['order' => $order->id, 'payment' => $payment->id, 'download' => 1]) }}">Baixar comprovante</a></div>@endif
    <button class="btn" type="submit">Salvar pagamento</button>
</form>
