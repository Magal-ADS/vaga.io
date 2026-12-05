<header class="site-header">
    <div class="container header-inner">
        <a href="{{ route('admin.dashboard') }}" class="brand">
            <span class="brand-mark" aria-hidden="true">✦</span>
            <span><span class="brand-name">{{ config('app.name') }}</span><span class="brand-sub">Eventos &amp; excursões</span></span>
        </a>
        <div class="header-actions">
            <nav class="nav-links" aria-label="Navegação administrativa">
                <a href="{{ route('admin.dashboard') }}" class="nav-btn {{ $active === 'dashboard' ? 'active' : '' }}">Visão geral</a>
                <a href="{{ route('admin.events.index') }}" class="nav-btn {{ $active === 'events' ? 'active' : '' }}">Eventos</a>
                <a href="{{ route('admin.registrations.index') }}" class="nav-btn {{ $active === 'registrations' ? 'active' : '' }}">Inscrições</a>
                <a href="{{ route('admin.shirts.index') }}" class="nav-btn {{ $active === 'shirts' ? 'active' : '' }}">Camisetas</a>
                <a href="{{ route('admin.reports.index') }}" class="nav-btn {{ $active === 'reports' ? 'active' : '' }}">Relatórios</a>
                <details class="nav-more">
                    <summary class="nav-btn {{ in_array($active, ['emergency', 'exemptions', 'users'], true) ? 'active' : '' }}">Mais <span aria-hidden="true">▾</span></summary>
                    <div class="nav-more-menu">
                        <a href="{{ route('admin.emergency-contacts') }}" class="nav-btn {{ $active === 'emergency' ? 'active' : '' }}">Emergência</a>
                        <a href="{{ route('admin.exemptions.index') }}" class="nav-btn {{ $active === 'exemptions' ? 'active' : '' }}">Isenções</a>
                        <a href="{{ route('admin.users.index') }}" class="nav-btn {{ $active === 'users' ? 'active' : '' }}">Equipe</a>
                    </div>
                </details>
            </nav>
            <button class="btn btn-outline btn-sm pwa-install-btn" type="button" data-install-app hidden>Instalar app</button>
            <span class="user-chip">Olá, {{ Str::before(auth()->user()->name, ' ') }}</span>
            <form action="{{ route('admin.logout') }}" method="post">@csrf<button class="btn btn-outline btn-sm" type="submit">Sair</button></form>
        </div>
    </div>
</header>
