<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Tipo de campeonato (Liga semanal, Challenge, Cup, Pré-lançamento e os
 * que a loja cadastrar). campeonatos.tipo guarda a chave. Um tipo pode
 * valer para todos os jogos (jogos vazio) ou só para alguns.
 */
class TipoCampeonato extends Model
{
    protected $table = 'tipos_campeonato';

    protected $fillable = [
        'chave', 'rotulo', 'icone', 'oficial', 'resumo', 'exemplos', 'estrutura', 'requisitos', 'jogos', 'padrao',
    ];

    protected $casts = [
        'oficial' => 'boolean',
        'padrao' => 'boolean',
        'requisitos' => 'array',
        'jogos' => 'array',
    ];

    /**
     * Ícones que a loja pode escolher para um tipo novo.
     */
    public const ICONES = [
        'bi-trophy' => 'Troféu',
        'bi-cup-hot' => 'Caneca',
        'bi-flag' => 'Bandeira',
        'bi-box-seam' => 'Caixa',
        'bi-star' => 'Estrela',
        'bi-lightning-charge' => 'Raio',
        'bi-fire' => 'Fogo',
        'bi-gem' => 'Joia',
        'bi-people' => 'Pessoas',
        'bi-controller' => 'Controle',
    ];

    /** Chave do cache da requisição (no container: some a cada teste). */
    private const CACHE = 'tipos_campeonato.todos';

    protected static function booted(): void
    {
        $limpar = fn () => app()->forgetInstance(self::CACHE);
        static::saved($limpar);
        static::deleted($limpar);
    }

    public function campeonatos()
    {
        return $this->hasMany(Campeonato::class, 'tipo', 'chave');
    }

    /**
     * Todos os tipos (padrões primeiro, depois os da loja), no formato que
     * as telas usam.
     *
     * @return array<string, array{id: int, rotulo: string, icone: string, oficial: bool, resumo: string, exemplos: string, estrutura: string, requisitos: array<int, string>, jogos: array<int, string>, padrao: bool}>
     */
    public static function todos(): array
    {
        if (! app()->bound(self::CACHE)) {
            $tipos = self::orderByDesc('padrao')->orderBy('id')->get()
                ->mapWithKeys(fn (self $tipo) => [$tipo->chave => $tipo->dados()])
                ->all();
            app()->instance(self::CACHE, $tipos);
        }

        return app(self::CACHE);
    }

    /**
     * @return array<string, mixed>
     */
    public function dados(): array
    {
        return [
            'id' => $this->id,
            'rotulo' => $this->rotulo,
            'icone' => $this->icone ?: 'bi-trophy',
            'oficial' => $this->oficial,
            'resumo' => (string) $this->resumo,
            'exemplos' => (string) $this->exemplos,
            'estrutura' => (string) ($this->estrutura ?: 'Formato combinado na loja'),
            // na ordem do catálogo, sem itens que não existem mais
            'requisitos' => array_values(array_intersect(array_keys(Campeonato::REQUISITOS), $this->requisitos ?? [])),
            'jogos' => array_values($this->jogos ?? []),
            'padrao' => $this->padrao,
        ];
    }

    /**
     * O tipo pode ser usado num campeonato deste jogo?
     */
    public static function valeParaJogo(string $tipo, string $jogo): bool
    {
        $info = self::todos()[$tipo] ?? null;

        return $info !== null && ($info['jogos'] === [] || in_array($jogo, $info['jogos'], true));
    }

    /**
     * Texto curto mostrado embaixo dos tipos ao escolher um.
     */
    public static function descricao(array $info): string
    {
        $texto = $info['resumo'] !== '' ? $info['resumo'] : ($info['oficial'] ? 'Evento oficial, com checklist.' : 'Evento casual da loja.');

        return $info['exemplos'] !== '' ? "{$texto} Ex.: {$info['exemplos']}." : $texto;
    }

    /**
     * Chave curta e única a partir do nome ("Commander Night" → "commanderni").
     */
    public static function novaChave(string $rotulo): string
    {
        $base = Str::limit(Str::slug($rotulo, ''), 10, '') ?: 'tipo';
        $existentes = self::pluck('chave')->all();
        $chave = $base;
        for ($i = 2; in_array($chave, $existentes, true); $i++) {
            $chave = $base.$i;
        }

        return $chave;
    }

    /**
     * Jogo excluído: sai da lista dos tipos. Tipo que era só dele (e não tem
     * campeonato) é apagado junto — senão ele passaria a valer para todos.
     */
    public static function esquecerJogo(string $jogo): void
    {
        // filtro em PHP: o SQLite dos testes não tem whereJsonContains
        self::all()->filter(fn (self $tipo) => in_array($jogo, $tipo->jogos ?? [], true))->each(function (self $tipo) use ($jogo) {
            $restantes = array_values(array_diff($tipo->jogos ?? [], [$jogo]));

            if ($restantes === [] && ! $tipo->padrao && ! $tipo->campeonatos()->exists()) {
                $tipo->delete();
            } elseif ($restantes !== []) {
                $tipo->update(['jogos' => $restantes]);
            }
        });
    }
}
