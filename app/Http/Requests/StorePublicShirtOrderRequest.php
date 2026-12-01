<?php

namespace App\Http\Requests;

use App\Models\Event;
use App\Support\BrazilianPhone;
use App\Support\PublicEventFinder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePublicShirtOrderRequest extends FormRequest
{
    private ?Event $eventForOrder = null;

    public function authorize(): bool
    {
        return true;
    }

    public function eventForOrder(): Event
    {
        return $this->eventForOrder ??= app(PublicEventFinder::class)->find(
            (string) $this->route('slug'),
            $this->route('organizationSlug'),
        );
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'phone' => BrazilianPhone::normalize((string) $this->input('phone')),
        ]);
    }

    public function rules(): array
    {
        $event = $this->eventForOrder();

        return [
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'phone' => ['required', 'regex:/^[1-9][0-9](?:9[0-9]{8}|[2-9][0-9]{7})$/'],
            'shirt_size_id' => ['required', 'integer', Rule::exists('shirt_sizes', 'id')->where('organization_id', $event->organization_id)->whereNull('deleted_at')->when($this->input('model') === 'baby_look', fn ($rule) => $rule->where('category', 'adulto'))],
            'model' => ['required', Rule::in(['normal', 'baby_look'])],
            'quantity' => ['required', 'integer', 'between:1,10'],
            'privacy_accepted' => ['accepted'],
            'website' => ['nullable', 'string', 'max:0'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            $event = $this->eventForOrder();
            if (! $event->shirt_enabled || $event->ends_on->lt(today())) {
                $validator->errors()->add('event', 'Os pedidos de camiseta deste evento estão encerrados.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Informe o nome completo.',
            'phone.regex' => 'Informe um telefone brasileiro com DDD válido.',
            'shirt_size_id.exists' => 'Escolha um tamanho disponível para o modelo selecionado.',
            'privacy_accepted.accepted' => 'Aceite o aviso de privacidade para enviar o pedido.',
            'website.max' => 'Não foi possível enviar o pedido.',
        ];
    }
}
