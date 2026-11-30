<?php

namespace App\Http\Middleware;

use App\Models\Cliente;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Créditos de clientes valem 1 ano. O agendador (app/Console/Kernel.php)
 * baixa os vencidos todo dia, mas hospedagem simples nem sempre tem cron —
 * então o primeiro acesso de cada dia também faz essa baixa. O Cache::add
 * garante que roda uma vez só por dia, mesmo com várias abas abertas.
 */
class ExpirarCreditos
{
    public function handle(Request $request, Closure $next): Response
    {
        $chave = 'creditos-expirados:'.today()->toDateString();

        if (Cache::add($chave, true, now()->endOfDay())) {
            try {
                Cliente::expirarCreditosVencidos();
            } catch (\Throwable $e) {
                // não derruba a página: tenta de novo no próximo acesso
                Cache::forget($chave);
                report($e);
            }
        }

        return $next($request);
    }
}
