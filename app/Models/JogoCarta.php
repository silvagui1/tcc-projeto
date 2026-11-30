<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Jogo de cartas aceito no estoque (Pokémon, Magic...). Cadastrado em
 * Configurações > Estoque. cartas.jogo guarda a chave.
 */
class JogoCarta extends Model
{
    protected $table = 'jogos_carta';

    protected $fillable = ['chave', 'nome'];

    public function cartas()
    {
        return $this->hasMany(Carta::class, 'jogo', 'chave');
    }

    /**
     * campeonatos.jogo também guarda a chave.
     */
    public function campeonatos()
    {
        return $this->hasMany(Campeonato::class, 'jogo', 'chave');
    }

    /**
     * chave => nome, na ordem de cadastro.
     *
     * @return array<string, string>
     */
    public static function opcoes(): array
    {
        return self::orderBy('id')->pluck('nome', 'chave')->all();
    }

    /**
     * @return array<int, string>
     */
    public static function chaves(): array
    {
        return array_keys(self::opcoes());
    }

    /**
     * Cadastra um jogo com a chave tirada do nome ("Yu-Gi-Oh!" → "yugioh").
     * Usado em Configurações > Estoque e no pop-up de criar campeonato.
     */
    public static function cadastrar(string $nome): self
    {
        $base = Str::limit(Str::slug($nome, ''), 36, '') ?: 'jogo';
        $existentes = self::pluck('chave')->all();
        $chave = $base;
        for ($i = 2; in_array($chave, $existentes, true); $i++) {
            $chave = $base.$i;
        }

        return self::create(['chave' => $chave, 'nome' => $nome]);
    }

    public static function nomeDe(?string $chave): string
    {
        return self::opcoes()[$chave] ?? ucfirst((string) $chave);
    }
}
