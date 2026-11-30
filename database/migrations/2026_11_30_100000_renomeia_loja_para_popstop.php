<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Rebranding: a loja deixou de se chamar ArtPlay e passou a ser PopStop.
     * O padrão novo já está em Configuracoes::PADROES; aqui só é trocado o
     * nome que tenha sido gravado em Configurações > Loja com o nome antigo
     * (um nome diferente, escolhido pela loja, é mantido).
     */
    public function up(): void
    {
        $this->trocar(['artplay', 'art play'], 'PopStop');
    }

    public function down(): void
    {
        $this->trocar(['popstop'], 'ArtPlay');
    }

    /** @param  list<string>  $nomesAntigos  comparados sem maiúsculas/espaços nas pontas */
    private function trocar(array $nomesAntigos, string $nomeNovo): void
    {
        $linha = DB::table('configuracoes')->where('chave', 'loja.nome')->first();

        if ($linha && in_array(mb_strtolower(trim((string) json_decode($linha->valor))), $nomesAntigos, true)) {
            DB::table('configuracoes')->where('chave', 'loja.nome')->update([
                'valor' => json_encode($nomeNovo),
                'updated_at' => now(),
            ]);
        }
    }
};
