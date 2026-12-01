<header class="site-header">
    <div class="container header-inner">
        <a href="{{ $homeUrl ?? route('home') }}" class="brand" aria-label="Página inicial de {{ config('app.name') }}">
            <span class="brand-mark" aria-hidden="true">✦</span>
            <span><span class="brand-name">{{ config('app.name') }}</span><span class="brand-sub">Eventos &amp; excursões</span></span>
        </a>
        <div class="header-actions">
            <nav class="nav-links" aria-label="Navegação principal"><a href="{{ $homeUrl ?? route('home') }}#events-section" class="nav-btn {{ $active === 'events' ? 'active' : '' }}">Eventos</a></nav>
            <button class="btn btn-outline btn-sm pwa-install-btn" type="button" data-install-app hidden>Instalar app</button>
            <a href="{{ route('login') }}" class="btn btn-outline btn-sm">Entrar</a>
        </div>
    </div>
</header>
