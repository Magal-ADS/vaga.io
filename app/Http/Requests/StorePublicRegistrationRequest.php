<?php

namespace App\Http\Requests;

use App\Models\Event;
use App\Support\AgeException;
use App\Support\BrazilianPhone;
use App\Support\PublicEventFinder;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePublicRegistrationRequest extends FormRequest
{
    private ?Event $eventForRegistration = null;

    public function authorize(): bool
    {
        return true;
    }

    public function eventForRegistration(): Event
    {
        return $this->eventForRegistration ??= app(PublicEventFinder::class)->find(
            (string) $this->route('slug'),
            $this->route('organizationSlug'),
        );
    }

    protected function prepareForValidation(): void
    {
        $hasPhone = array_key_exists('has_phone', $this->all())
            ? $this->input('has_phone')
            : ($this->filled('phone') ? '1' : '0');
        $phones = [];
        foreach (['phone', 'guardian_one_phone', 'guardian_two_phone'] as $field) {
            if ($this->filled($field)) {
                $phones[$field] = BrazilianPhone::normalize((string) $this->input($field));
            }
        }
        if ($hasPhone === '0') {
            $phones['phone'] = null;
        }
        $data = ['has_phone' => $hasPhone, ...$phones];
        if ($this->input('uses_continuous_medication') === '0') {
            $data['continuous_medication_details'] = null;
        }
        $this->merge($data);
    }

    public function rules(): array
    {
        $event = $this->eventForRegistration();
        $requiredPhotos = $event->requiredPhotoFields();
        $phonePattern = 'regex:/^[1-9][0-9](?:9[0-9]{8}|[2-9][0-9]{7})$/';

        return [
            'full_name' => ['required', 'string', 'min:3', 'max:255'],
            'birth_date' => ['required', 'date_format:d/m/Y'],
            'age_exception_code' => ['nullable', 'string', 'max:32'],
            'has_phone' => ['required', 'boolean'],
            'phone' => ['required_if:has_phone,1', 'nullable', $phonePattern],
            'address' => ['required', 'string', 'min:10', 'max:1000'],
            'guardian_one_name' => ['required', 'string', 'min:3', 'max:255'],
            'guardian_one_phone' => ['required', $phonePattern],
            'guardian_two_name' => ['required', 'string', 'min:3', 'max:255'],
            'guardian_two_phone' => ['required', $phonePattern],
            'allergy' => ['nullable', 'string', 'max:1000'],
            'dietary_restriction' => ['nullable', 'string', 'max:1000'],
            'uses_continuous_medication' => ['required', 'boolean'],
            'continuous_medication_details' => ['required_if:uses_continuous_medication,1', 'nullable', 'string', 'max:1000'],
            'sport' => ['nullable', 'string', 'max:255'],
            'likes_dancing' => ['required', 'boolean'],
            'likes_games' => ['required', 'boolean'],
            'instrument' => ['nullable', 'string', 'max:255'],
            'sings' => ['required', 'boolean'],
            'dances' => ['required', 'boolean'],
            'talent' => ['nullable', 'string', 'max:255'],
            'previous_retreat' => ['required', 'boolean'],
            'previous_retreat_name' => ['required_if:previous_retreat,1', 'nullable', 'string', 'max:255'],
            'ministry' => ['nullable', 'string', 'max:255'],
            'photo_current' => [in_array('photo_current', $requiredPhotos, true) ? 'required' : 'nullable', 'file', 'mimes:jpeg,png,webp', 'max:5120'],
            'photo_childhood' => [in_array('photo_childhood', $requiredPhotos, true) ? 'required' : 'nullable', 'file', 'mimes:jpeg,png,webp', 'max:5120'],
            'photo_family' => [in_array('photo_family', $requiredPhotos, true) ? 'required' : 'nullable', 'file', 'mimes:jpeg,png,webp', 'max:5120'],
            'shirt_requested' => [$event->shirt_enabled ? 'required' : 'prohibited', 'boolean'],
            'shirt_size_id' => ['required_if:shirt_requested,1', 'nullable', 'integer', Rule::exists('shirt_sizes', 'id')->where('organization_id', $event->organization_id)->whereNull('deleted_at')->where('category', $this->input('shirt_model') === 'infantil' ? 'infantil' : 'adulto')],
            'shirt_model' => ['required_if:shirt_requested,1', 'nullable', Rule::in(['infantil', 'normal', 'baby_look'])],
            'shirt_quantity' => ['required_if:shirt_requested,1', 'nullable', 'integer', 'between:1,10'],
            'authorizes_image' => ['required', 'boolean'],
            'guardians_consent' => ['nullable', 'boolean'],
            'privacy_accepted' => ['accepted'],
            'website' => ['nullable', 'string', 'max:0'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            $event = $this->eventForRegistration();
            if (! $event->registrations_open || $event->ends_on->lt(today())) {
                $validator->errors()->add('event', 'As inscrições deste evento estão encerradas.');
            }

            if ($validator->errors()->has('birth_date')) {
                return;
            }

            $birthDate = Carbon::createFromFormat('!d/m/Y', (string) $this->input('birth_date'));
            if ($birthDate->gt(today())) {
                $validator->errors()->add('birth_date', 'A data de nascimento não pode estar no futuro.');

                return;
            }

            $age = (int) floor($birthDate->diffInYears($event->starts_on));
            if ($age < $event->minimum_age) {
                if (! $this->filled('age_exception_code')) {
                    $validator->errors()->add('birth_date', "A idade mínima para este evento é de {$event->minimum_age} anos na data de início. Se recebeu um código de liberação, informe-o abaixo.");
                } elseif (! app(AgeException::class)->findValid($event, (string) $this->input('age_exception_code'), $age)) {
                    $validator->errors()->add('age_exception_code', 'Código inválido, vencido, cancelado, já usado ou não autorizado para esta idade. Peça outro à organização.');
                }
            }
            if ($age < 18 && ! $this->boolean('guardians_consent')) {
                $validator->errors()->add('guardians_consent', 'A autorização dos responsáveis é obrigatória para menores de 18 anos.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'has_phone.required' => 'Informe se o participante possui telefone.',
            'phone.required_if' => 'Informe o telefone do participante ou marque que ele não possui número.',
            'phone.regex' => 'Informe um telefone brasileiro com DDD válido.',
            'guardian_one_phone.regex' => 'Informe um telefone brasileiro com DDD válido.',
            'guardian_two_phone.regex' => 'Informe um telefone brasileiro com DDD válido.',
            'uses_continuous_medication.required' => 'Informe se usa algum remédio de uso contínuo.',
            'continuous_medication_details.required_if' => 'Informe qual remédio de uso contínuo você usa.',
            'shirt_size_id.exists' => 'Escolha um tamanho disponível para o modelo selecionado.',
            'privacy_accepted.accepted' => 'É necessário aceitar o aviso de privacidade para enviar a inscrição.',
            'birth_date.date_format' => 'Informe uma data válida no formato dd/mm/aaaa.',
            'website.max' => 'Não foi possível enviar a inscrição.',
        ];
    }
}
