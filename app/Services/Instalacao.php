<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Instalação e atualização do banco pelo navegador. Existe porque a
 * hospedagem (InfinityFree) não tem terminal: não dá para rodar
 * `php artisan migrate` nem `php artisan loja:criar-admin` lá.
 *
 * - Instalação (tela /instalar): cria as tabelas e a primeira conta de
 *   administrador. Só fica aberta enquanto não existe nenhum admin; depois
 *   disso a rota não faz mais nada.
 * - Atualização (Configurações > Dados, só admin): quando uma versão nova do
 *   sistema traz migrations novas, roda as que faltam.
 *
 * "Instalado" = existe pelo menos um admin. Para não consultar o banco em
 * toda página, isso fica marcado num arquivo em storage/app.
 */
class Instalacao
{
    public function arquivoMarcador(): string
    {
        return config('instalacao.marcador');
    }

    /**
     * Rápido (só olha o arquivo); se o arquivo não existe, confere no banco
     * e cria o arquivo quando já houver admin (ex.: banco importado).
     */
    public function instalado(): bool
    {
        if (is_file($this->arquivoMarcador())) {
            return true;
        }

        try {
            $temAdmin = Schema::hasTable('users') && User::where('papel', 'admin')->exists();
        } catch (\Throwable) {
            return false;
        }

        if ($temAdmin) {
            $this->marcarInstalado();
        }

        return $temAdmin;
    }

    public function marcarInstalado(): void
    {
        $arquivo = $this->arquivoMarcador();

        if (! is_dir(dirname($arquivo))) {
            @mkdir(dirname($arquivo), 0755, true);
        }

        @file_put_contents($arquivo, 'Instalado em '.now()->format('d/m/Y H:i').PHP_EOL);
    }

    /**
     * null se o banco conecta; senão, a mensagem do erro (para a tela de
     * instalação dizer o que conferir no .env).
     */
    public function erroDeConexao(): ?string
    {
        try {
            DB::connection()->getPdo();

            return null;
        } catch (\Throwable $erro) {
            return $erro->getMessage();
        }
    }

    /**
     * Nomes das migrations que ainda não rodaram neste banco.
     *
     * @return array<int, string>
     */
    public function migracoesPendentes(): array
    {
        $migrator = app('migrator');
        $arquivos = array_keys($migrator->getMigrationFiles([database_path('migrations')]));

        try {
            $repositorio = $migrator->getRepository();
            $rodadas = $repositorio->repositoryExists() ? $repositorio->getRan() : [];
        } catch (\Throwable) {
            $rodadas = [];
        }

        return array_values(array_diff($arquivos, $rodadas));
    }

    /**
     * Roda as migrations pendentes. Devolve a saída do comando (vai para o
     * log de atividades / tela, para saber o que foi feito).
     */
    public function migrar(): string
    {
        Artisan::call('migrate', ['--force' => true]);

        return trim(Artisan::output());
    }
}
