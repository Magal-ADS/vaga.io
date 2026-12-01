@extends('layouts.app')

@section('title', ($event ? 'Editar evento' : 'Criar evento') . ' — ' . config('app.name'))

@section('content')
    @include('admin.partials.header', ['active' => 'events'])
    <main class="main container">
        <a class="back-link" href="{{ $event ? route('admin.events.show', $event) : route('admin.events.index') }}">← Voltar para eventos</a>
        <div class="section-heading">
            <div><span class="eyebrow">Organização</span><h2>{{ $event ? 'Editar evento' : 'Criar evento' }}</h2><p class="muted">Cadastre as informações que aparecerão na página pública do evento.</p></div>
        </div>

        @if ($errors->any())
            <div class="registration-alert" role="alert"><strong>Revise os campos indicados.</strong><ul>@foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>
        @endif

        <form method="post" enctype="multipart/form-data" action="{{ $event ? route('admin.events.update', $event) : route('admin.events.store') }}"
              x-data="eventEditor(@js($scheduleRows), @js($windowRows), @js(['banner' => $bannerUrl, 'shirt_image' => $shirtImageUrl, 'shirt_size_chart' => $shirtSizeChartUrl, 'shirt_size_chart_adult' => $shirtSizeChartAdultUrl, 'shirt_size_chart_baby_look' => $shirtSizeChartBabyLookUrl]), @js(old('status', $event?->status?->value ?? 'draft')))" class="event-editor">
            @csrf
            @if ($event) @method('PUT') @endif

            <section class="panel" aria-labelledby="event-basics-heading">
                <span class="eyebrow">01 · Apresentação</span><h3 id="event-basics-heading">Dados do evento</h3>
                <div class="form-grid two">
                    <div class="field full"><label for="title">Nome do evento *</label><input class="input" id="title" name="title" value="{{ old('title', $event?->title) }}" maxlength="255" required></div>
                    <div class="field"><label for="category">Categoria *</label><select class="select" id="category" name="category" required>@foreach (['Retiro', 'Encontro', 'Peregrinação', 'Passeio', 'Outro'] as $category)<option value="{{ $category }}" @selected(old('category', $event?->category ?? 'Retiro') === $category)>{{ $category }}</option>@endforeach</select></div>
                    <div class="field"><label for="location">Local *</label><input class="input" id="location" name="location" value="{{ old('location', $event?->location) }}" maxlength="255" placeholder="Escola Norival Mendes, Monte Alto – SP" required></div>
                    <div class="field"><label for="starts_on">Data inicial *</label><input class="input" id="starts_on" name="starts_on" value="{{ old('starts_on', $event?->starts_on?->format('d/m/Y')) }}" inputmode="numeric" maxlength="10" placeholder="dd/mm/aaaa" @input="formatDate($event)" required></div>
                    <div class="field"><label for="ends_on">Data final *</label><input class="input" id="ends_on" name="ends_on" value="{{ old('ends_on', $event?->ends_on?->format('d/m/Y')) }}" inputmode="numeric" maxlength="10" placeholder="dd/mm/aaaa" @input="formatDate($event)" required></div>
                    <div class="field"><label for="minimum_age">Idade mínima *</label><input class="input" id="minimum_age" name="minimum_age" type="number" min="0" max="100" value="{{ old('minimum_age', $event?->minimum_age ?? 12) }}" required></div>
                    <div class="field full"><label for="description">Descrição pública *</label><textarea class="textarea" id="description" name="description" rows="7" maxlength="10000" required>{{ old('description', $event?->description) }}</textarea><span class="field-hint">Conte o objetivo do encontro, a organização, o local e o que os participantes viverão.</span></div>
                </div>
                <div class="event-editor-subheading"><h4>Fotos solicitadas na inscrição</h4></div>
                <p class="muted small">Escolha quais fotos cada participante precisa enviar neste evento. Você pode desativar todas.</p>
                <div class="event-editor-checks">
                    @foreach (['requires_photo_current' => 'Foto atual', 'requires_photo_childhood' => 'Foto de quando era criança', 'requires_photo_family' => 'Foto com a família'] as $field => $label)
                        <label class="check-row"><input type="hidden" name="{{ $field }}" value="0"><input type="checkbox" name="{{ $field }}" value="1" @checked(old($field, $event?->$field ?? true))> {{ $label }}</label>
                    @endforeach
                </div>
            </section>

            <section class="panel" aria-labelledby="event-payment-heading">
                <span class="eyebrow">02 · Inscrição</span><h3 id="event-payment-heading">Valores e pagamentos</h3>
                <div class="form-grid two">
                    <div class="field"><label for="registration_price">Inscrição + kit (R$) *</label><input class="input" id="registration_price" name="registration_price" type="number" min="0" max="999999.99" step="0.01" value="{{ old('registration_price', $event?->registration_price) }}" required></div>
                    <div class="field"><label for="shirt_price">Camiseta (R$)</label><input class="input" id="shirt_price" name="shirt_price" type="number" min="0" max="999999.99" step="0.01" value="{{ old('shirt_price', $event?->shirt_price) }}"><span class="field-hint">Obrigatório quando a camiseta estiver disponível.</span></div>
                    <label class="check-row full"><input type="hidden" name="shirt_enabled" value="0"><input type="checkbox" name="shirt_enabled" value="1" @checked(old('shirt_enabled', $event?->shirt_enabled))> Oferecer camiseta opcional</label>
                    @if ($shirtSizeCount === 0)<p class="field-hint full">Ainda não há tamanhos cadastrados nesta organização. Os participantes só poderão pedir camiseta depois que você <a href="{{ route('admin.shirt-sizes.index') }}">cadastrar os tamanhos disponíveis</a>.</p>@else<p class="field-hint full">Para alterar os tamanhos oferecidos, acesse <a href="{{ route('admin.shirt-sizes.index') }}">Gerenciar tamanhos</a>.</p>@endif
                    <div class="field"><label for="shirt_image">Imagem da camiseta</label><input class="input" id="shirt_image" name="shirt_image" type="file" accept="image/jpeg,image/png,image/webp" @change="imageChanged($event, 'shirt_image')"><span class="field-hint">Mostra o modelo que será oferecido. JPG, PNG ou WebP, até 5 MB.</span><span class="field-hint" x-show="imageNames.shirt_image" x-text="imageNames.shirt_image" role="status"></span><div x-show="imagePreviews.shirt_image" x-cloak><img class="event-editor-preview" :src="imagePreviews.shirt_image" alt="Prévia da imagem da camiseta"></div>@if ($shirtImageUrl)<label class="check-row"><input type="checkbox" name="remove_shirt_image" value="1" @checked(old('remove_shirt_image'))> Remover imagem da camiseta</label>@endif</div>
                    @foreach (['shirt_size_chart' => ['Infantil', $shirtSizeChartUrl], 'shirt_size_chart_adult' => ['Adulto', $shirtSizeChartAdultUrl], 'shirt_size_chart_baby_look' => ['Baby look', $shirtSizeChartBabyLookUrl]] as $chartField => [$chartLabel, $chartUrl])
                        <div class="field"><label for="{{ $chartField }}">Tabela de medidas {{ strtolower($chartLabel) }}</label><input class="input" id="{{ $chartField }}" name="{{ $chartField }}" type="file" accept="image/jpeg,image/png,image/webp" @change="imageChanged($event, '{{ $chartField }}')"><span class="field-hint">JPG, PNG ou WebP, até 5 MB. @if ($chartField === 'shirt_size_chart') A tabela já enviada fica na categoria infantil. @endif</span><span class="field-hint" x-show="imageNames.{{ $chartField }}" x-text="imageNames.{{ $chartField }}" role="status"></span><div x-show="imagePreviews.{{ $chartField }}" x-cloak><img class="event-editor-preview" :src="imagePreviews.{{ $chartField }}" alt="Prévia da tabela de medidas {{ strtolower($chartLabel) }}"></div>@if ($chartUrl)<label class="check-row"><input type="checkbox" name="remove_{{ $chartField }}" value="1" @checked(old('remove_'.$chartField))> Remover tabela {{ strtolower($chartLabel) }}</label>@endif</div>
                    @endforeach
                    <div class="field full"><label>Formas de pagamento *</label><div class="event-editor-checks">@foreach (\App\Enums\PaymentMethod::cases() as $method)<label class="check-row"><input type="checkbox" name="payment_methods[]" value="{{ $method->value }}" @checked(in_array($method->value, old('payment_methods', $event?->payment_methods ?? []), true))> {{ $method->label() }}</label>@endforeach</div></div>
                    <div class="field full"><label for="whatsapp_group_url">Convite oficial do grupo de WhatsApp</label><input class="input" id="whatsapp_group_url" name="whatsapp_group_url" type="url" value="{{ old('whatsapp_group_url', $event?->whatsapp_group_url) }}" placeholder="https://chat.whatsapp.com/..." maxlength="255"><span class="field-hint">O botão público só aparece quando um convite válido é informado.</span></div>
                </div>
                <div class="event-editor-subheading"><h4>Janelas de pagamento</h4><button class="btn btn-outline btn-sm" type="button" @click="addWindow()">Adicionar prazo</button></div>
                <p class="muted small">Use uma linha por período. Para uma data ainda indefinida, marque “Data a confirmar”.</p>
                <template x-for="(row, index) in windowRows" :key="row.key">
                    <div class="event-editor-row event-editor-window">
                        <div class="field"><label :for="`window-label-${index}`">Rótulo</label><input class="input" :id="`window-label-${index}`" :name="`payment_windows[${index}][label]`" x-model="row.label" placeholder="Primeira janela de pagamento"></div>
                        <div class="field"><label :for="`window-start-${index}`">De</label><input class="input" :id="`window-start-${index}`" :name="`payment_windows[${index}][starts_on]`" x-model="row.starts_on" @input="formatDate($event); row.starts_on = $event.target.value" inputmode="numeric" maxlength="10" placeholder="dd/mm/aaaa"></div>
                        <div class="field"><label :for="`window-end-${index}`">Até</label><input class="input" :id="`window-end-${index}`" :name="`payment_windows[${index}][ends_on]`" x-model="row.ends_on" @input="formatDate($event); row.ends_on = $event.target.value" inputmode="numeric" maxlength="10" placeholder="dd/mm/aaaa"></div>
                        <div class="field"><label :for="`window-confirmed-${index}`">Situação</label><select class="select" :id="`window-confirmed-${index}`" :name="`payment_windows[${index}][confirmed]`" x-model="row.confirmed"><option value="1">Confirmado</option><option value="0">Data a confirmar</option></select></div>
                        <button class="btn btn-outline btn-sm" type="button" @click="windowRows.splice(index, 1)" :aria-label="`Remover prazo ${index + 1}`">Remover</button>
                    </div>
                </template>
            </section>

            <section class="panel" aria-labelledby="event-schedule-heading">
                <div class="event-editor-subheading"><div><span class="eyebrow">03 · Atividades</span><h3 id="event-schedule-heading">Programação</h3></div><button class="btn btn-outline btn-sm" type="button" @click="addSchedule()">Adicionar horário</button></div>
                <div class="field"><label for="schedule_overview">Programação geral</label><textarea class="textarea" id="schedule_overview" name="schedule_overview" rows="4" maxlength="5000" placeholder="Resumo do que acontecerá durante os dias do retiro">{{ old('schedule_overview', $event?->schedule_overview) }}</textarea></div>
                <p class="muted small">Você pode começar sem programação e acrescentá-la depois.</p>
                <template x-for="(row, index) in scheduleRows" :key="row.key">
                    <div class="event-editor-row event-editor-schedule">
                        <div class="field"><label :for="`schedule-day-${index}`">Dia</label><input class="input" :id="`schedule-day-${index}`" :name="`schedule[${index}][day]`" x-model="row.day" @input="formatDate($event); row.day = $event.target.value" inputmode="numeric" maxlength="10" placeholder="dd/mm/aaaa"></div>
                        <div class="field"><label :for="`schedule-time-${index}`">Horário</label><input class="input" :id="`schedule-time-${index}`" :name="`schedule[${index}][time]`" x-model="row.time" type="time"></div>
                        <div class="field"><label :for="`schedule-activity-${index}`">Atividade</label><input class="input" :id="`schedule-activity-${index}`" :name="`schedule[${index}][activity]`" x-model="row.activity" maxlength="255" placeholder="Acolhida e abertura"></div>
                        <button class="btn btn-outline btn-sm" type="button" @click="scheduleRows.splice(index, 1)" :aria-label="`Remover atividade ${index + 1}`">Remover</button>
                    </div>
                </template>
            </section>

            <section class="panel" aria-labelledby="event-publish-heading">
                <span class="eyebrow">04 · Divulgação</span><h3 id="event-publish-heading">Arte e publicação</h3>
                <div class="form-grid two">
                    <div class="field full"><label for="banner">Arte oficial do evento</label><input class="input" id="banner" name="banner" type="file" accept="image/jpeg,image/png,image/webp" @change="imageChanged($event, 'banner')"><span class="field-hint">JPG, PNG ou WebP, até 5 MB. Arquivos PowerPoint devem ser exportados como imagem. A arte aparece no banner público e no cartão do evento.</span>@if ($event?->usesRetreat2027ConceptArt() && ! $bannerUrl)<span class="field-hint">Enquanto a arte oficial não for enviada, a página pública usa uma composição com o padrão do cartaz e as informações corretas do retiro.</span>@endif<span class="field-hint" x-show="imageNames.banner" x-text="imageNames.banner" role="status"></span></div>
                    <div class="field full" x-show="imagePreviews.banner" x-cloak><img class="event-editor-preview" :src="imagePreviews.banner" alt="Prévia da arte do evento"></div>
                    @if ($bannerUrl)<label class="check-row full"><input type="checkbox" name="remove_banner" value="1" @checked(old('remove_banner'))> Remover a arte atual</label>@endif
                    <div class="field"><label for="status">Visibilidade *</label><select class="select" id="status" name="status" x-model="status" @change="if (status !== 'published') $refs.registrationsOpen.checked = false"><option value="draft">Rascunho — não aparece ao público</option><option value="published">Publicado — aparece ao público</option></select></div>
                    <div class="field"><label>Inscrições</label><label class="check-row"><input type="hidden" name="registrations_open" value="0"><input x-ref="registrationsOpen" type="checkbox" name="registrations_open" value="1" :disabled="status !== 'published'" @checked(old('registrations_open', $event?->registrations_open))> Aceitar inscrições</label><span class="field-hint">Só é possível abrir inscrições em um evento publicado.</span></div>
                </div>
            </section>

            <div class="form-actions"><a class="btn btn-outline" href="{{ $event ? route('admin.events.show', $event) : route('admin.events.index') }}">Cancelar</a><button class="btn" type="submit">{{ $event ? 'Salvar evento' : 'Criar evento' }}</button></div>
        </form>
    </main>
@endsection
