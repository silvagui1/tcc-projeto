{{-- Menu inferior fixo — aparece em todas as páginas no mobile (ver .bottom-nav
     no app.css). No desktop ele é escondido e a navbar superior assume o lugar.
     Cada atalho tem o nome escrito embaixo do ícone: só o ícone confundia quem
     ainda não conhece o sistema. --}}
<nav class="bottom-nav" data-bottom-nav aria-label="Menu principal">
    <div class="bottom-nav__arc" id="bottom-nav-menu">
        <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'is-current' : '' }}" @if (request()->routeIs('home')) aria-current="page" @endif>
            <i class="bi bi-house-door-fill" aria-hidden="true"></i><span>Início</span>
        </a>
        <a href="{{ route('clientes.index') }}" class="{{ request()->routeIs('clientes.*') ? 'is-current' : '' }}" @if (request()->routeIs('clientes.*')) aria-current="page" @endif>
            <i class="bi bi-people-fill" aria-hidden="true"></i><span>Clientes</span>
        </a>
        <a href="{{ route('campeonatos.index') }}" class="{{ request()->routeIs('campeonatos.*') ? 'is-current' : '' }}" @if (request()->routeIs('campeonatos.*')) aria-current="page" @endif>
            <i class="bi bi-trophy-fill" aria-hidden="true"></i><span>Campeonatos</span>
        </a>
        <a href="{{ route('estoque.index') }}" class="{{ request()->routeIs('estoque.*') ? 'is-current' : '' }}" @if (request()->routeIs('estoque.*')) aria-current="page" @endif>
            <i class="bi bi-box-seam-fill" aria-hidden="true"></i><span>Estoque</span>
        </a>
        <a href="{{ route('vendas.index') }}" class="{{ request()->routeIs('vendas.*') ? 'is-current' : '' }}" @if (request()->routeIs('vendas.*')) aria-current="page" @endif>
            <i class="bi bi-credit-card-fill" aria-hidden="true"></i><span>Vendas</span>
        </a>
        <a href="{{ route('config') }}" class="{{ request()->routeIs('config') ? 'is-current' : '' }}" aria-label="Configurações" @if (request()->routeIs('config')) aria-current="page" @endif>
            <i class="bi bi-gear-fill" aria-hidden="true"></i><span aria-hidden="true">Config.</span>
        </a>
    </div>

    <button type="button" class="bottom-nav__toggle" data-bottom-nav-toggle aria-label="Abrir menu" aria-expanded="false" aria-controls="bottom-nav-menu">
        <i class="bi bi-list" aria-hidden="true"></i>
    </button>
</nav>
