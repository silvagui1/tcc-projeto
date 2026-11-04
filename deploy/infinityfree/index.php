<?php

/*
|--------------------------------------------------------------------------
| Entrada do sistema na hospedagem (InfinityFree)
|--------------------------------------------------------------------------
|
| Na hospedagem, o conteúdo de public/ fica direto em htdocs/ e o resto do
| Laravel fica em htdocs/sistema/ (bloqueado para o navegador pelo
| .htaccess). Este arquivo é o public/index.php com os caminhos ajustados.
| Gerado por `php artisan loja:pacote-infinityfree`.
|
*/

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

if (file_exists($maintenance = __DIR__.'/sistema/storage/framework/maintenance.php')) {
    require $maintenance;
}

require __DIR__.'/sistema/vendor/autoload.php';

$app = require_once __DIR__.'/sistema/bootstrap/app.php';

// a pasta pública é esta (htdocs), não sistema/public
$app->usePublicPath(__DIR__);

$kernel = $app->make(Kernel::class);

$response = $kernel->handle(
    $request = Request::capture()
)->send();

$kernel->terminate($request, $response);
