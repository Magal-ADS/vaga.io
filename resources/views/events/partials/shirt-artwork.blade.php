@if ($shirtImageUrl || $shirtSizeChartUrl || $shirtSizeChartAdultUrl || $shirtSizeChartBabyLookUrl)
    <div class="shirt-art-grid">
        @if ($shirtImageUrl)
            <figure class="shirt-art-card"><img src="{{ $shirtImageUrl }}" alt="Imagem da camiseta do evento" loading="lazy"><figcaption>Imagem da camiseta</figcaption></figure>
        @endif
        @foreach (['infantil' => $shirtSizeChartUrl, 'adulto' => $shirtSizeChartAdultUrl, 'baby look' => $shirtSizeChartBabyLookUrl] as $chartLabel => $chartUrl)
            @if ($chartUrl)
                <figure class="shirt-art-card"><a href="{{ $chartUrl }}" target="_blank" rel="noopener"><img src="{{ $chartUrl }}" alt="Tabela de medidas {{ $chartLabel }}; toque para ampliar" loading="lazy"></a><figcaption><a href="{{ $chartUrl }}" target="_blank" rel="noopener">Ver medidas {{ $chartLabel }} ↗</a></figcaption></figure>
            @endif
        @endforeach
    </div>
@endif
