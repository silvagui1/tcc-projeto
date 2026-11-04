<?php

namespace App\Http\Middleware;

use App\Services\Instalacao;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enquanto o sistema não tem nenhum administrador (primeiro acesso na
 * hospedagem), toda página leva para /instalar.
 *
 * Roda antes da sessão (middleware global): até a instalação criar a tabela
 * "sessions", a sessão fica em arquivo — senão a própria tela de instalação
 * quebraria tentando ler uma tabela que ainda não existe.
 */
class VerificarInstalacao
{
    public function __construct(private Instalacao $instalacao)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (! config('instalacao.verificar') || $this->instalacao->instalado()) {
            return $next($request);
        }

        config(['session.driver' => 'file']);

        if (! $request->is('instalar')) {
            return redirect('/instalar');
        }

        return $next($request);
    }
}
