<?php

namespace App\Http\Requests;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdatePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(['paid', 'unpaid', 'exempt'])],
            'amount' => ['required', 'numeric', 'between:0,999999.99', 'decimal:0,2'],
            'method' => ['required_if:status,paid', 'nullable', Rule::in(['pix', 'cash', 'card'])],
            'paid_at' => ['required_if:status,paid', 'nullable', 'date_format:d/m/Y'],
            'exemption_reason' => ['required_if:status,exempt', 'nullable', 'string', 'min:5', 'max:1000'],
            'receipt' => ['nullable', 'file', 'mimes:pdf,jpeg,png,webp', 'max:5120', 'prohibited_unless:status,paid'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($this->input('status') !== 'paid' || $validator->errors()->has('paid_at')) {
                return;
            }

            if (Carbon::createFromFormat('!d/m/Y', (string) $this->input('paid_at'))->gt(today())) {
                $validator->errors()->add('paid_at', 'A data do pagamento não pode estar no futuro.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'method.required_if' => 'Informe a forma de pagamento.',
            'paid_at.required_if' => 'Informe a data do pagamento.',
            'paid_at.date_format' => 'Informe uma data válida no formato dd/mm/aaaa.',
            'exemption_reason.required_if' => 'Descreva o motivo da isenção.',
            'receipt.mimes' => 'O comprovante deve ser PDF, JPG, PNG ou WebP.',
        ];
    }
}
