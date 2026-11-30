{{-- PWA: permite instalar o sistema na tela inicial (celular e computador)
     e abrir em janela própria, sem a barra do navegador. Ver
     public/manifest.webmanifest e public/sw.js. Só funciona com HTTPS (ou em
     localhost, nos testes no próprio computador). --}}
<link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
<meta name="theme-color" content="#2e3045">
<meta name="application-name" content="PopStop">
{{-- iPhone/iPad: abre em tela cheia ao entrar pelo ícone da tela de início --}}
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
{{-- "default": a barra do relógio fica separada do conteúdo (o layout não
     reserva espaço para ela, então "black-translucent" cobriria o topo) --}}
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="PopStop">
<script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('{{ asset('sw.js') }}').catch(function () {});
        });
    }
</script>
