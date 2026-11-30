<?php

namespace App\Console\Commands;

use App\Models\Cliente;
use Illuminate\Console\Command;

/**
 * Baixa do saldo dos clientes os créditos que passaram de 1 ano sem ser
 * usados. Agendado para rodar todo dia (ver app/Console/Kernel.php).
 */
class ExpirarCreditos extends Command
{
    protected $signature = 'creditos:expirar';

    protected $description = 'Baixa os créditos de clientes que venceram (validade de 1 ano)';

    public function handle(): int
    {
        $clientes = Cliente::expirarCreditosVencidos();

        $this->info($clientes === 0
            ? 'Nenhum crédito vencido.'
            : "Créditos vencidos baixados de {$clientes} cliente(s).");

        return self::SUCCESS;
    }
}
