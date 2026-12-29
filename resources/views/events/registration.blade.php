@extends('layouts.app')

@section('title')Inscrição — {{ $event->title }} — {{ config('app.name') }}@endsection

@section('content')
    @include('partials.public-header', ['active' => 'events'])
    @php
        $photoLabels = ['photo_current' => 'Foto atual', 'photo_childhood' => 'Foto de quando era criança', 'photo_family' => 'Foto com a família'];
        $requestedPhotos = array_intersect_key($photoLabels, array_flip($event->requiredPhotoFields()));
    @endphp
    <main class="main container public-registration">
        <a href="{{ $eventUrl }}" class="back-link">← Voltar ao evento</a>
        <div class="registration-heading">
            <span class="eyebrow">{{ $event->organization->name }}</span>
            <h1>Inscrição para {{ $event->title }}</h1>
            <p>Preencha os dados com atenção. Campos com * são obrigatórios.@if ($requestedPhotos) As fotos solicitadas ficam em armazenamento privado.@endif</p>
        </div>

        @if (! $event->registrations_open || $event->ends_on->lt(today()))
            <div class="empty-state"><h2>Inscrições encerradas</h2><p>Este evento não está recebendo novas inscrições.</p></div>
        @else
            @if ($errors->any())
                <div class="registration-alert" role="alert"><strong>Revise os campos destacados.</strong><p>A inscrição ainda não foi enviada. Depois de corrigir os dados, envie novamente.@if ($requestedPhotos) As fotos precisam ser selecionadas outra vez.@endif</p></div>
            @endif
            @error('duplicate_registration')
                <div class="registration-alert" role="alert"><strong>{{ $message }}</strong> <a href="{{ $recoveryUrl }}">Perdi meu código de acompanhamento →</a></div>
            @enderror

            @php
                $initialStep = 0;
                $stepFields = [
                    ['full_name', 'birth_date', 'age_exception_code', 'has_phone', 'phone', 'address'],
                    ['guardian_one_name', 'guardian_one_phone', 'guardian_two_name', 'guardian_two_phone'],
                    ['allergy', 'dietary_restriction', 'uses_continuous_medication', 'continuous_medication_details', 'sport', 'likes_dancing', 'likes_games', 'instrument', 'sings', 'dances', 'talent', 'previous_retreat', 'previous_retreat_name', 'ministry'],
                    array_keys($requestedPhotos),
                    ['shirt_requested', 'shirt_size_id', 'shirt_model', 'shirt_quantity'],
                    ['authorizes_image', 'guardians_consent', 'privacy_accepted', 'website', 'event'],
                ];
                foreach ($stepFields as $index => $fields) {
                    if ($errors->hasAny($fields)) { $initialStep = $index; break; }
                }
            @endphp
            <form action="{{ $storeUrl }}" method="post" enctype="multipart/form-data" class="registration-form panel" x-data="registrationWizard({{ $initialStep }}, {{ (float) $event->shirt_price }}, @js((bool) $requestedPhotos), @js(old('has_phone', old('phone') ? '1' : '')))" x-on:submit="submitting = true">
                @csrf
                <div class="registration-progress"><span>Etapa <span x-text="displayStep">1</span> de <span x-text="totalSteps">{{ $requestedPhotos ? 6 : 5 }}</span></span><div class="progress" aria-hidden="true"><span :style="`width: ${(displayStep / totalSteps) * 100}%`"></span></div></div>

                <section class="registration-step" x-show="step === 0" aria-labelledby="step-personal">
                    <span class="eyebrow">01 · Dados pessoais</span><h2 id="step-personal">Quem vai participar?</h2>
                    <div class="form-grid two">
                        <div class="field full"><label for="full_name">Nome completo *</label><input class="input" id="full_name" name="full_name" value="{{ old('full_name') }}" required maxlength="255" autocomplete="name">@error('full_name')<p class="form-error">{{ $message }}</p>@enderror</div>
                        <div class="field"><label for="birth_date">Data de nascimento *</label><input class="input" id="birth_date" name="birth_date" type="text" inputmode="numeric" autocomplete="bday" placeholder="dd/mm/aaaa" pattern="[0-9]{2}/[0-9]{2}/[0-9]{4}" maxlength="10" value="{{ old('birth_date') }}" x-on:input="formatBirthDate($event)" required><span class="field-hint">Digite dia, mês e ano. Idade mínima: {{ $event->minimum_age }} anos no início do evento.</span>@error('birth_date')<p class="form-error">{{ $message }}</p>@enderror</div>
                        <div class="field"><label for="age_exception_code">Código de liberação de idade (se recebeu um)</label><input class="input" id="age_exception_code" name="age_exception_code" value="{{ old('age_exception_code') }}" maxlength="32" autocomplete="off" placeholder="Ex.: A1B2C3-D4E5F6"><span class="field-hint">Informe o código enviado pela organização. Ele precisa estar válido quando você enviar a inscrição.</span>@error('age_exception_code')<p class="form-error">{{ $message }}</p>@enderror</div>
                        <div class="field"><label for="has_phone">O participante possui telefone? *</label><select class="select" id="has_phone" name="has_phone" x-model="hasParticipantPhone" x-on:change="if (hasParticipantPhone === '0') $refs.participantPhone.value = ''" required><option value="">Selecione</option><option value="1" @selected(old('has_phone') === '1')>Sim</option><option value="0" @selected(old('has_phone') === '0')>Não</option></select>@error('has_phone')<p class="form-error">{{ $message }}</p>@enderror</div>
                        <div class="field" x-show="hasParticipantPhone === '1'" x-cloak><label for="phone">Telefone do participante com DDD *</label><input class="input" id="phone" name="phone" type="tel" inputmode="tel" value="{{ old('phone') }}" x-ref="participantPhone" :required="hasParticipantPhone === '1'" :disabled="hasParticipantPhone !== '1'" autocomplete="tel" placeholder="(16) 99999-9999" data-phone-mask x-on:input="formatPhone($event.target)" x-on:change="formatPhone($event.target)">@error('phone')<p class="form-error">{{ $message }}</p>@enderror</div>
                        <div class="field full"><label for="address">Endereço completo *</label><textarea class="textarea" id="address" name="address" required maxlength="1000" autocomplete="street-address" placeholder="Rua, número, complemento, bairro, cidade, estado e CEP">{{ old('address') }}</textarea>@error('address')<p class="form-error">{{ $message }}</p>@enderror</div>
                    </div>
                </section>

                <section class="registration-step" x-show="step === 1" aria-labelledby="step-guardians">
                    <span class="eyebrow">02 · Contatos</span><h2 id="step-guardians">Responsáveis e emergência</h2>
                    <p>Informe duas pessoas que possamos contatar se necessário. Para menores de 18 anos, a autorização de um responsável será exigida no fim.</p>
                    <div class="form-grid two">
                        <div class="field"><label for="guardian_one_name">Responsável 1: nome completo *</label><input class="input" id="guardian_one_name" name="guardian_one_name" value="{{ old('guardian_one_name') }}" required maxlength="255">@error('guardian_one_name')<p class="form-error">{{ $message }}</p>@enderror</div>
                        <div class="field"><label for="guardian_one_phone">Responsável 1: telefone *</label><input class="input" id="guardian_one_phone" name="guardian_one_phone" type="tel" inputmode="tel" value="{{ old('guardian_one_phone') }}" required placeholder="(16) 99999-9999" data-phone-mask x-on:input="formatPhone($event.target)" x-on:change="formatPhone($event.target)">@error('guardian_one_phone')<p class="form-error">{{ $message }}</p>@enderror</div>
                        <div class="field"><label for="guardian_two_name">Responsável 2: nome completo *</label><input class="input" id="guardian_two_name" name="guardian_two_name" value="{{ old('guardian_two_name') }}" required maxlength="255">@error('guardian_two_name')<p class="form-error">{{ $message }}</p>@enderror</div>
                        <div class="field"><label for="guardian_two_phone">Responsável 2: telefone *</label><input class="input" id="guardian_two_phone" name="guardian_two_phone" type="tel" inputmode="tel" value="{{ old('guardian_two_phone') }}" required placeholder="(16) 99999-9999" data-phone-mask x-on:input="formatPhone($event.target)" x-on:change="formatPhone($event.target)">@error('guardian_two_phone')<p class="form-error">{{ $message }}</p>@enderror</div>
                    </div>
                </section>

                <section class="registration-step" x-show="step === 2" aria-labelledby="step-profile">
                    <span class="eyebrow">03 · Perfil e saúde</span><h2 id="step-profile">Conte um pouco sobre você</h2>
                    <p>Dados de saúde são usados apenas para cuidados durante o evento e ficam criptografados no banco. Se não houver alergias ou restrições, deixe os campos em branco.</p>
                    <div class="form-grid two">
                        <div class="field"><label for="allergy">Alergias: quais?</label><textarea class="textarea" id="allergy" name="allergy" maxlength="1000">{{ old('allergy') }}</textarea>@error('allergy')<p class="form-error">{{ $message }}</p>@enderror</div>
                        <div class="field"><label for="dietary_restriction">Restrições alimentares: quais?</label><textarea class="textarea" id="dietary_restriction" name="dietary_restriction" maxlength="1000">{{ old('dietary_restriction') }}</textarea>@error('dietary_restriction')<p class="form-error">{{ $message }}</p>@enderror</div>
                        <div class="field"><label for="uses_continuous_medication">Você usa algum remédio de uso contínuo? *</label><select class="select" id="uses_continuous_medication" name="uses_continuous_medication" x-model="usesContinuousMedication" x-on:change="if (usesContinuousMedication !== '1') $refs.medicationDetails.value = ''" required><option value="">Selecione</option><option value="1" @selected(old('uses_continuous_medication') === '1')>Sim</option><option value="0" @selected(old('uses_continuous_medication') === '0')>Não</option></select>@error('uses_continuous_medication')<p class="form-error">{{ $message }}</p>@enderror</div>
                        <div class="field" x-show="usesContinuousMedication === '1'" x-cloak><label for="continuous_medication_details">Qual(is) remédio(s) você usa? *</label><textarea class="textarea" id="continuous_medication_details" name="continuous_medication_details" x-ref="medicationDetails" :required="usesContinuousMedication === '1'" :disabled="usesContinuousMedication !== '1'" maxlength="1000">{{ old('continuous_medication_details') }}</textarea>@error('continuous_medication_details')<p class="form-error">{{ $message }}</p>@enderror</div>
                        <div class="field"><label for="sport">Esporte preferido</label><input class="input" id="sport" name="sport" value="{{ old('sport') }}" maxlength="255">@error('sport')<p class="form-error">{{ $message }}</p>@enderror</div>
                        <div class="field"><label for="instrument">Instrumento que toca</label><input class="input" id="instrument" name="instrument" value="{{ old('instrument') }}" maxlength="255">@error('instrument')<p class="form-error">{{ $message }}</p>@enderror</div>
                        <div class="field"><label for="talent">Talento que gostaria de compartilhar</label><input class="input" id="talent" name="talent" value="{{ old('talent') }}" maxlength="255">@error('talent')<p class="form-error">{{ $message }}</p>@enderror</div>
                        <div class="field"><label for="ministry">Pastoral ou grupo de que participa</label><input class="input" id="ministry" name="ministry" value="{{ old('ministry') }}" maxlength="255">@error('ministry')<p class="form-error">{{ $message }}</p>@enderror</div>
                        @foreach (['likes_dancing' => 'Gosta de dança?', 'likes_games' => 'Gosta de jogos?', 'sings' => 'Canta?', 'dances' => 'Dança?', 'previous_retreat' => 'Já participou de um retiro?'] as $name => $label)
                            <div class="field"><label for="{{ $name }}">{{ $label }} *</label><select class="select" id="{{ $name }}" name="{{ $name }}" required><option value="">Selecione</option><option value="1" @selected(old($name) === '1')>Sim</option><option value="0" @selected(old($name) === '0')>Não</option></select>@error($name)<p class="form-error">{{ $message }}</p>@enderror</div>
                        @endforeach
                        <div class="field"><label for="previous_retreat_name">Se sim, qual retiro?</label><input class="input" id="previous_retreat_name" name="previous_retreat_name" value="{{ old('previous_retreat_name') }}" maxlength="255">@error('previous_retreat_name')<p class="form-error">{{ $message }}</p>@enderror</div>
                    </div>
                </section>

                <section class="registration-step" x-show="step === 3" aria-labelledby="step-photos">
                    @if ($requestedPhotos)
                    <span class="eyebrow">04 · Fotos</span><h2 id="step-photos">{{ count($requestedPhotos) === 1 ? 'Envie a foto solicitada' : 'Envie as fotos solicitadas' }}</h2>
                    <p>Arquivos JPG, PNG ou WebP, até 5 MB cada. As fotos serão usadas pela equipe do evento e não ficam públicas.</p>
                    <div class="form-grid">
                        @foreach ($requestedPhotos as $name => $label)
                            <div class="field">
                                <label for="{{ $name }}">{{ $label }} *</label>
                                <input class="input" id="{{ $name }}" name="{{ $name }}" type="file" accept="image/jpeg,image/png,image/webp" x-on:change="photoChanged($event, '{{ $name }}')" required>
                                <div class="photo-feedback" x-show="photoStates['{{ $name }}']" style="display:none" :class="photoStates['{{ $name }}']?.error ? 'photo-feedback-error' : 'photo-feedback-ready'" role="status" aria-live="polite">
                                    <template x-if="photoStates['{{ $name }}']?.preview"><img :src="photoStates['{{ $name }}'].preview" alt="Prévia da foto selecionada"></template>
                                    <div><strong x-text="photoStates['{{ $name }}']?.error || '✓ Foto selecionada e pronta para envio'"></strong><span x-text="photoStates['{{ $name }}']?.name ? `${photoStates['{{ $name }}'].name} · ${photoStates['{{ $name }}'].size}` : ''"></span></div>
                                </div>
                                @error($name)<p class="form-error">{{ $message }}</p>@enderror
                            </div>
                        @endforeach
                    </div>
                    @endif
                </section>

                <section class="registration-step" x-show="step === 4" aria-labelledby="step-shirt">
                    <span class="eyebrow">05 · Camiseta</span><h2 id="step-shirt">Camiseta opcional</h2>
                    @if ($event->shirt_enabled)
                        <p>Valor unitário: <strong>R$ {{ number_format((float) $event->shirt_price, 2, ',', '.') }}</strong>. O pedido será registrado junto com a inscrição.</p>
                        <p class="muted small">Quer somente a camiseta? <a href="{{ $shirtOrderUrl }}">Faça um pedido separado.</a></p>
                        @include('events.partials.shirt-artwork')
                        @if ($sizes->isEmpty())<p class="demo-notice">A organização ainda precisa cadastrar os tamanhos disponíveis. Por enquanto, é possível concluir a inscrição sem camiseta.</p>@endif
                        <div class="form-grid two">
                            <div class="field"><label for="shirt_requested">Deseja uma camiseta? *</label><select class="select" id="shirt_requested" name="shirt_requested" x-model="shirtRequested" required><option value="">Selecione</option><option value="0" @selected(old('shirt_requested') === '0')>Não</option>@if ($sizes->isNotEmpty())<option value="1" @selected(old('shirt_requested') === '1')>Sim</option>@endif</select>@error('shirt_requested')<p class="form-error">{{ $message }}</p>@enderror</div>
                            @if ($sizes->isNotEmpty())
                            <div class="field" x-show="shirtRequested === '1'"><label for="shirt_model">Modelo *</label><select class="select" id="shirt_model" name="shirt_model" x-ref="shirtModel" x-on:change="filterShirtSizes($refs.shirtModel, $refs.shirtSize)" :required="shirtRequested === '1'"><option value="">Selecione</option><option value="infantil" @selected(old('shirt_model') === 'infantil')>Infantil</option><option value="normal" @selected(old('shirt_model') === 'normal')>Normal</option><option value="baby_look" @selected(old('shirt_model') === 'baby_look')>Baby look</option></select>@error('shirt_model')<p class="form-error">{{ $message }}</p>@enderror</div>
                            <div class="field" x-show="shirtRequested === '1'"><label for="shirt_size_id">Tamanho *</label><select class="select" id="shirt_size_id" name="shirt_size_id" x-ref="shirtSize" :required="shirtRequested === '1'"><option value="">Selecione</option>@foreach ($sizes as $size)<option value="{{ $size->id }}" data-category="{{ $size->category }}" @selected(old('shirt_size_id') == $size->id)>{{ $size->label }}</option>@endforeach</select>@error('shirt_size_id')<p class="form-error">{{ $message }}</p>@enderror</div>
                            <div class="field" x-show="shirtRequested === '1'"><label for="shirt_quantity">Quantidade *</label><input class="input" id="shirt_quantity" name="shirt_quantity" type="number" min="1" max="10" value="{{ old('shirt_quantity', 1) }}" x-model.number="shirtQuantity" :required="shirtRequested === '1'">@error('shirt_quantity')<p class="form-error">{{ $message }}</p>@enderror</div>
                            @endif
                        </div>
                        @if ($sizes->isNotEmpty())
                        <p class="registration-total" x-show="shirtRequested === '1'">Total da camiseta: <strong x-text="shirtTotal">R$ 0,00</strong></p>
                        @endif
                    @else
                        <p>A organização não oferece camiseta neste evento.</p>
                    @endif
                </section>

                <section class="registration-step" x-show="step === 5" aria-labelledby="step-consent">
                    <span class="eyebrow">06 · Autorizações</span><h2 id="step-consent">Revise e autorize</h2>
                    <div class="privacy-notice"><h3>Aviso de privacidade</h3><p>{{ $event->organization->name }} usará seus dados para organizar o evento, entrar em contato, cuidar dos participantes e registrar pagamentos. As informações de saúde são criptografadas.@if ($requestedPhotos) As fotos solicitadas ficam em armazenamento privado, com acesso administrativo da organização.@endif Você pode solicitar correção ou exclusão à organização, observados os prazos legais de guarda. O aceite, a data e o IP serão registrados.</p></div>
                    <div class="form-grid">
                        <div class="field"><label for="authorizes_image">Autoriza o uso da sua imagem em registros e divulgação do evento? *</label><select class="select" id="authorizes_image" name="authorizes_image" required><option value="">Selecione</option><option value="1" @selected(old('authorizes_image') === '1')>Sim, autorizo</option><option value="0" @selected(old('authorizes_image') === '0')>Não autorizo</option></select>@error('authorizes_image')<p class="form-error">{{ $message }}</p>@enderror</div>
                        <label class="consent-row"><input type="checkbox" name="guardians_consent" value="1" @checked(old('guardians_consent'))><span>Se o participante for menor de 18 anos, declaro que sou um dos responsáveis informados e autorizo sua participação e o tratamento dos dados necessários. *</span></label>@error('guardians_consent')<p class="form-error">{{ $message }}</p>@enderror
                        <label class="consent-row"><input type="checkbox" name="privacy_accepted" value="1" @checked(old('privacy_accepted')) required><span>Li e aceito o aviso de privacidade para enviar esta inscrição. *</span></label>@error('privacy_accepted')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="registration-honeypot" aria-hidden="true"><label for="website">Site</label><input id="website" name="website" tabindex="-1" autocomplete="off"></div>
                </section>

                <div class="registration-actions"><button type="button" class="btn btn-outline" x-show="step > 0" x-on:click="previous()">Voltar</button><button type="button" class="btn" x-show="step < 5" x-on:click="next($event)">Continuar</button><button type="submit" class="btn btn-primary" x-show="step === 5" :disabled="submitting">Enviar inscrição</button></div>
            </form>
        @endif
    </main>
    @include('partials.public-footer')
@endsection
