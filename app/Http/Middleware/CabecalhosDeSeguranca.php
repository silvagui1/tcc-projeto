<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cabeçalhos de segurança em todas as respostas do sistema (páginas, JSON,
 * planilhas e telas de erro):
 *
 * - X-Frame-Options / frame-ancestors: nenhum outro site pode abrir o sistema
 *   dentro de uma moldura (evita "clickjacking": enganar alguém da equipe
 *   para clicar em botões escondidos).
 * - X-Content-Type-Options: o navegador não "adivinha" o tipo dos arquivos
 *   (uma imagem enviada nunca é executada como script).
 * - Referrer-Policy: links externos (WhatsApp, imagens) não recebem o
 *   endereço completo das páginas internas.
 * - Permissions-Policy: o sistema não usa câmera, microfone nem localização.
 * - Strict-Transport-Security: no ar com HTTPS, o navegador nunca mais tenta
 *   abrir o sistema por http://.
 * - Sem X-Powered-By: não revela a versão do PHP do servidor.
 */
class CabecalhosDeSeguranca
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $cabecalhos = $response->headers;
        $cabecalhos->set('X-Frame-Options', 'DENY');
        $cabecalhos->set('Content-Security-Policy', "frame-ancestors 'none'");
        $cabecalhos->set('X-Content-Type-Options', 'nosniff');
        $cabecalhos->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $cabecalhos->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');

        if ($request->isSecure() && app()->isProduction()) {
            $cabecalhos->set('Strict-Transport-Security', 'max-age=31536000');
        }

        $cabecalhos->remove('X-Powered-By');
        if (! headers_sent()) {
            header_remove('X-Powered-By');
        }

        return $response;
    }
}
