<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tipos de campeonato (antes fixos em Campeonato::TIPOS). Os quatro de
     * sempre continuam, com as mesmas chaves (campeonatos.tipo não muda), e
     * a loja pode cadastrar outros direto no pop-up de criar campeonato —
     * valendo para todos os jogos ou só para alguns (ex.: "Commander Night"
     * só para Magic).
     */
    public function up(): void
    {
        Schema::create('tipos_campeonato', function (Blueprint $table) {
            $table->id();
            // a mesma coluna campeonatos.tipo (string de 12)
            $table->string('chave', 12)->unique();
            $table->string('rotulo', 40)->unique();
            $table->string('icone', 40)->default('bi-trophy');
            // oficial = tem checklist de burocracia (ver Campeonato::REQUISITOS)
            $table->boolean('oficial')->default(false);
            $table->string('resumo', 160)->nullable();
            $table->string('exemplos', 120)->nullable();
            $table->string('estrutura', 120)->nullable();
            // chaves do checklist, na ordem em que acontecem
            $table->json('requisitos')->nullable();
            // chaves de jogos_carta; vazio/nulo = vale para todos os jogos
            $table->json('jogos')->nullable();
            // os quatro tipos que vêm com o sistema não podem ser apagados
            $table->boolean('padrao')->default(false);
            $table->timestamps();
        });

        $padroes = [
            ['liga', 'Liga semanal', 'bi-cup-hot', false, 'Casual, sem sanção — a liguinha da loja.',
                'Liga Pokémon, Friday Night Magic', 'Formato combinado na loja', []],
            ['challenge', 'Challenge', 'bi-flag', true, 'Oficial de entrada: precisa de sanção e Player ID.',
                'League Challenge, Store Championship', 'Suíço, melhor de 1, sem top cut',
                ['sancao', 'player_id', 'listas', 'software', 'resultados']],
            ['cup', 'Cup', 'bi-trophy', true, 'Oficial maior: sanção antecipada, listas de deck e top cut.',
                'League Cup, RCQ', 'Suíço melhor de 1 + top cut melhor de 3, por divisão',
                ['sancao', 'player_id', 'listas', 'divisoes', 'software', 'resultados']],
            ['prerelease', 'Pré-lançamento', 'bi-box-seam', true, 'Selado, com os kits da coleção nova.',
                'Pré-release Pokémon e Magic', 'Selado: cada jogador monta o deck com o kit',
                ['sancao', 'player_id', 'kits', 'software', 'resultados']],
        ];

        DB::table('tipos_campeonato')->insert(array_map(fn (array $t) => [
            'chave' => $t[0],
            'rotulo' => $t[1],
            'icone' => $t[2],
            'oficial' => $t[3],
            'resumo' => $t[4],
            'exemplos' => $t[5],
            'estrutura' => $t[6],
            'requisitos' => json_encode($t[7]),
            'jogos' => null,
            'padrao' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ], $padroes));
    }

    public function down(): void
    {
        Schema::dropIfExists('tipos_campeonato');
    }
};
