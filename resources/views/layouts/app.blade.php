<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    {{-- Exigido pelo clientes.js (csrfToken()) para as chamadas AJAX de
         criar/editar/excluir cliente. --}}
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') — @endif{{ \App\Services\Configuracoes::valor('loja.nome') }}</title>

    {{-- Config compartilhada com resources/js/clientes.js — evita manter a
         paleta de cores do avatar (App\Models\Cliente::CORES_AVATAR) e o DDI
         do WhatsApp duplicados "de cabeça" em PHP e em JS. --}}
    <script id="app-config" type="application/json">{!! json_encode([
        'avatarCores' => \App\Models\Cliente::coresAvatar(),
        'whatsappDdi' => \App\Services\Configuracoes::valor('clientes.whatsapp_ddi'),
    ]) !!}</script>

    {{-- Favicons: símbolo da logo PopStop (sem os textos) em branco sobre quadrado azul-marinho, que aparece bem
         em abas claras e escuras. Os traços originais são finos demais para 16px, então cada tamanho foi desenhado
         com o traço engrossado na medida certa: favicon.ico traz 16, 32, 48 e 64px (o navegador escolhe), e
         apple-touch-icon.png (180x180) é o ícone usado ao salvar o site na tela inicial do celular. --}}
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="16x16 32x32 48x48 64x64">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    @include('partials.pwa')

    {{-- Fonte Inter: vem do @fontsource importado no app.css (sem chamadas externas). --}}

    {{-- Ícones (Bootstrap Icons): usados no lugar dos ícones do Figma, que não
         podem ser exportados a partir deste ambiente. Trocar depois pelos SVGs
         exportados do Figma se quiser fidelidade 100% ao design. --}}
    {{-- Bootstrap Icons servidos pelo próprio sistema (npm run icones copia de node_modules) --}}
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">

    {{-- Tema escuro: aplicado aqui, antes do CSS, para a página não piscar
         branca ao carregar. A escolha fica salva no navegador ("tema":
         claro | escuro | sistema) e é trocada em Configurações > Aparência. --}}
    <script>
        (function () {
            var tema = 'claro';
            try { tema = localStorage.getItem('tema') || 'claro'; } catch (e) {}
            var escuro = tema === 'escuro'
                || (tema === 'sistema' && window.matchMedia('(prefers-color-scheme: dark)').matches);
            if (escuro) document.documentElement.setAttribute('data-theme', 'dark');
            // tamanho do texto (Configurações > Aparência), também por aparelho
            var texto = null;
            try { texto = localStorage.getItem('texto'); } catch (e) {}
            if (texto === 'grande' || texto === 'maior') document.documentElement.setAttribute('data-texto', texto);
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/css/estoque.css', 'resources/css/campeonatos.css', 'resources/css/clientes.css', 'resources/css/vendas.css', 'resources/css/configuracoes.css', 'resources/js/app.js'])
</head>
<body>
    <div class="app-shell">
        {{-- Navbar de largura total, só no desktop. No mobile ela fica
             escondida, porque lá quem faz a navegação é o menu inferior em arco. --}}
        @include('partials.topbar')

        {{-- páginas podem pedir uma área mais larga no desktop com
             @section('main_class', 'app-content--wide') --}}
        <main class="app-content @yield('main_class')">
            @yield('content')
        </main>

        {{-- Menu inferior: fixo, só aparece no mobile --}}
        @include('partials.bottom-nav')
    </div>

    {{-- Aviso flutuante único do sistema (sucesso / erro / "Desfazer") —
         preenchido por avisar() em resources/js/comum.js. Depois de um
         redirect o aviso vem do servidor em session('aviso'):
         ['texto' => ..., 'tipo' => 'sucesso|erro', 'desfazer' => ['url' => ..., 'metodo' => ...]] --}}
    <div class="mensagem-flutuante" data-mensagem hidden role="status"></div>
    @if (session('aviso'))
        <script type="application/json" data-aviso-inicial>{!! json_encode(session('aviso'), JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) !!}</script>
    @endif

    {{-- Busca geral (Ctrl+K ou "/"): clientes, produtos, cartas e vendas --}}
    @include('partials.busca-geral')
</body>
</html>
