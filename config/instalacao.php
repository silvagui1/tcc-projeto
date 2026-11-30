<?php

/*
|--------------------------------------------------------------------------
| Instalação pelo navegador (ver App\Services\Instalacao)
|--------------------------------------------------------------------------
|
| Na hospedagem sem terminal, o primeiro acesso ao site abre a tela
| /instalar, que cria as tabelas e a conta do administrador.
|
*/

return [

    // Desligado nos testes automatizados (phpunit.xml), que montam o banco
    // do jeito deles.
    'verificar' => (bool) env('VERIFICAR_INSTALACAO', true),

    // Código pedido na tela de instalação. Evita que outra pessoa que ache o
    // endereço do site antes de você crie o administrador. Defina no .env da
    // hospedagem; vazio = a tela não pede código (só use assim no seu PC).
    'codigo' => env('CODIGO_INSTALACAO'),

    // Arquivo que marca "já instalado" (para não consultar o banco em toda
    // página). Apagar este arquivo não reabre a instalação se já houver um
    // admin: ele é recriado na próxima visita.
    'marcador' => storage_path('app/instalado'),

];
