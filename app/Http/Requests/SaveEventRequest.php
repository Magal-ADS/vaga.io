<?php

namespace App\Http\Requests;

use App\Enums\EventStatus;
use App\Enums\PaymentMethod;
use App\Models\Event;
use App\Support\SafeWhatsappInvite;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($this->route('event')) {
            $event = Event::query()->findOrFail((int) $this->route('event'));

            return Gate::allows('update', $event);
        }

        return Gate::allows('create', Event::class);
    }

    protected function prepareForValidation(): void
    {
        $data = [
            'title' => trim((string) $this->input('title')),
            'category' => trim((string) $this->input('category')),
            'location' => trim((string) $this->input('location')),
            'whatsapp_group_url' => trim((string) $this->input('whatsapp_group_url')),
            'shirt_enabled' => $this->boolean('shirt_enabled'),
            'requires_photo_current' => $this->boolean('requires_photo_current', true),
            'requires_photo_childhood' => $this->boolean('requires_photo_childhood', true),
            'requires_photo_family' => $this->boolean('requires_photo_family', true),
            'registrations_open' => $this->boolean('registrations_open'),
            'remove_banner' => $this->boolean('remove_banner'),
            'remove_shirt_image' => $this->boolean('remove_shirt_image'),
            'remove_shirt_size_chart' => $this->boolean('remove_shirt_size_chart'),
            'remove_shirt_size_chart_adult' => $this->boolean('remove_shirt_size_chart_adult'),
            'remove_shirt_size_chart_baby_look' => $this->boolean('remove_shirt_size_chart_baby_look'),
        ];

        foreach (['schedule', 'payment_windows'] as $field) {
            $rows = $this->input($field);
            if (is_array($rows)) {
                $data[$field] = array_values(array_filter($rows, static function ($row) use ($field): bool {
                    if (! is_array($row)) {
                        return true;
                    }

                    $values = $field === 'payment_windows' ? collect($row)->except('confirmed') : collect($row);

                    return $values->contains(fn ($value): bool => filled($value));
                }));
            }
        }

        $this->merge($data);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:255'],
            'category' => ['required', Rule::in(['Retiro', 'Encontro', 'Peregrinação', 'Passeio', 'Outro'])],
            'description' => ['required', 'string', 'min:20', 'max:10000'],
            'schedule_overview' => ['nullable', 'string', 'max:5000'],
            'starts_on' => ['required', 'date_format:d/m/Y'],
            'ends_on' => ['required', 'date_format:d/m/Y'],
            'location' => ['required', 'string', 'max:255'],
            'minimum_age' => ['required', 'integer', 'between:0,100'],
            'registration_price' => ['required', 'numeric', 'between:0,999999.99', 'decimal:0,2'],
            'shirt_enabled' => ['required', 'boolean'],
            'requires_photo_current' => ['required', 'boolean'],
            'requires_photo_childhood' => ['required', 'boolean'],
            'requires_photo_family' => ['required', 'boolean'],
            'shirt_price' => ['required_if:shirt_enabled,1', 'nullable', 'numeric', 'between:0,999999.99', 'decimal:0,2'],
            'payment_methods' => ['required', 'array', 'min:1'],
            'payment_methods.*' => ['required', Rule::in(array_column(PaymentMethod::cases(), 'value')), 'distinct'],
            'whatsapp_group_url' => ['nullable', 'url:https', 'max:255'],
            'status' => ['required', Rule::in(array_column(EventStatus::cases(), 'value'))],
            'registrations_open' => ['required', 'boolean'],
            'banner' => ['nullable', 'file', 'mimes:jpeg,png,webp', 'max:5120'],
            'shirt_image' => ['nullable', 'file', 'mimes:jpeg,png,webp', 'max:5120'],
            'shirt_size_chart' => ['nullable', 'file', 'mimes:jpeg,png,webp', 'max:5120'],
            'shirt_size_chart_adult' => ['nullable', 'file', 'mimes:jpeg,png,webp', 'max:5120'],
            'shirt_size_chart_baby_look' => ['nullable', 'file', 'mimes:jpeg,png,webp', 'max:5120'],
            'remove_banner' => ['required', 'boolean'],
            'remove_shirt_image' => ['required', 'boolean'],
            'remove_shirt_size_chart' => ['required', 'boolean'],
            'remove_shirt_size_chart_adult' => ['required', 'boolean'],
            'remove_shirt_size_chart_baby_look' => ['required', 'boolean'],
            'schedule' => ['array', 'max:60'],
            'schedule.*.day' => ['required', 'date_format:d/m/Y'],
            'schedule.*.time' => ['required', 'date_format:H:i'],
            'schedule.*.activity' => ['required', 'string', 'max:255'],
            'payment_windows' => ['array', 'max:20'],
            'payment_windows.*.label' => ['required', 'string', 'max:255'],
            'payment_windows.*.starts_on' => ['required', 'date_format:d/m/Y'],
            'payment_windows.*.ends_on' => ['required', 'date_format:d/m/Y'],
            'payment_windows.*.confirmed' => ['required', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            $start = $this->dateIfValid($validator, 'starts_on');
            $end = $this->dateIfValid($validator, 'ends_on');

            if ($start && $end && $end->lt($start)) {
                $validator->errors()->add('ends_on', 'A data final deve ser igual ou posterior à inicial.');
            }

            if ($this->boolean('registrations_open') && $this->input('status') !== EventStatus::Published->value) {
                $validator->errors()->add('registrations_open', 'Publique o evento antes de abrir as inscrições.');
            }

            $url = $this->input('whatsapp_group_url');
            if ($url && ! $validator->errors()->has('whatsapp_group_url') && ! SafeWhatsappInvite::url($url)) {
                $validator->errors()->add('whatsapp_group_url', 'Informe um convite válido de chat.whatsapp.com.');
            }

            foreach ((array) $this->input('schedule', []) as $index => $row) {
                $day = $this->dateIfValid($validator, "schedule.$index.day");
                if ($day && $start && $end && ($day->lt($start) || $day->gt($end))) {
                    $validator->errors()->add("schedule.$index.day", 'O dia da atividade deve estar dentro do período do evento.');
                }
            }

            foreach ((array) $this->input('payment_windows', []) as $index => $row) {
                $windowStart = $this->dateIfValid($validator, "payment_windows.$index.starts_on");
                $windowEnd = $this->dateIfValid($validator, "payment_windows.$index.ends_on");
                if ($windowStart && $windowEnd && $windowEnd->lt($windowStart)) {
                    $validator->errors()->add("payment_windows.$index.ends_on", 'A data final deve ser igual ou posterior à inicial.');
                }
            }
        }];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Informe o nome do evento.',
            'title.min' => 'O nome do evento deve ter pelo menos 3 caracteres.',
            'category.required' => 'Escolha a categoria.',
            'description.required' => 'Informe a descrição pública.',
            'description.min' => 'A descrição precisa ter pelo menos 20 caracteres.',
            'starts_on.required' => 'Informe a data inicial.',
            'starts_on.date_format' => 'Digite a data inicial no formato dd/mm/aaaa.',
            'ends_on.required' => 'Informe a data final.',
            'ends_on.date_format' => 'Digite a data final no formato dd/mm/aaaa.',
            'location.required' => 'Informe o local do evento.',
            'minimum_age.required' => 'Informe a idade mínima.',
            'registration_price.required' => 'Informe o valor da inscrição.',
            'registration_price.numeric' => 'Informe um valor válido para a inscrição.',
            'shirt_price.numeric' => 'Informe um valor válido para a camiseta.',
            'banner.mimes' => 'A arte deve ser JPG, PNG ou WebP.',
            'banner.max' => 'A arte deve ter no máximo 5 MB.',
            'shirt_image.mimes' => 'A foto da camiseta deve ser JPG, PNG ou WebP.',
            'shirt_image.max' => 'A foto da camiseta deve ter no máximo 5 MB.',
            'shirt_size_chart.mimes' => 'A tabela de medidas deve ser JPG, PNG ou WebP.',
            'shirt_size_chart.max' => 'A tabela de medidas deve ter no máximo 5 MB.',
            'shirt_size_chart_adult.mimes' => 'A tabela de medidas adultas deve ser JPG, PNG ou WebP.',
            'shirt_size_chart_adult.max' => 'A tabela de medidas adultas deve ter no máximo 5 MB.',
            'shirt_size_chart_baby_look.mimes' => 'A tabela de medidas baby look deve ser JPG, PNG ou WebP.',
            'shirt_size_chart_baby_look.max' => 'A tabela de medidas baby look deve ter no máximo 5 MB.',
            'payment_methods.required' => 'Escolha pelo menos uma forma de pagamento.',
            'payment_methods.min' => 'Escolha pelo menos uma forma de pagamento.',
            'shirt_price.required_if' => 'Informe o valor da camiseta.',
            'schedule.*.day.required' => 'Informe o dia da atividade.',
            'schedule.*.day.date_format' => 'Digite o dia da atividade no formato dd/mm/aaaa.',
            'schedule.*.time.required' => 'Informe o horário da atividade.',
            'schedule.*.time.date_format' => 'Informe o horário no formato hh:mm.',
            'schedule.*.activity.required' => 'Descreva a atividade.',
            'payment_windows.*.label.required' => 'Informe o rótulo do prazo de pagamento.',
            'payment_windows.*.starts_on.required' => 'Informe a data inicial do prazo.',
            'payment_windows.*.starts_on.date_format' => 'Digite a data inicial do prazo no formato dd/mm/aaaa.',
            'payment_windows.*.ends_on.required' => 'Informe a data final do prazo.',
            'payment_windows.*.ends_on.date_format' => 'Digite a data final do prazo no formato dd/mm/aaaa.',
        ];
    }

    private function dateIfValid(Validator $validator, string $key): ?Carbon
    {
        if ($validator->errors()->has($key)) {
            return null;
        }

        $value = data_get($this->all(), $key);

        return is_string($value) && $value !== '' ? Carbon::createFromFormat('!d/m/Y', $value) : null;
    }
}
