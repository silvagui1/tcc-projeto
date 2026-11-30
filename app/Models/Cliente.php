<?php

namespace App\Models;

use App\Services\Configuracoes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Cliente extends Model
{
    use HasFactory;

    /**
     * Paleta usada para gerar a cor de fundo do avatar padrão (iniciais).
     * Mesmos valores dos tokens --blue-400/--pink-400/--purple-500/
     * --purple-light-800/--navy-900 em resources/css/app.css (portados de
     * mobilenav_atualizado) — se a paleta mudar lá, atualizar aqui e em
     * resources/js/clientes.js (AVATAR_CORES) também, pois CSS não é
     * acessível a partir do PHP/JS.
     */
    private const CORES_AVATAR = [
        '#8bbaed', // --blue-400
        '#b47194', // --pink-400
        '#53577d', // --purple-500
        '#6c6588', // --purple-light-800
        '#2e3045', // --navy-900
    ];

    /**
     * Valores de `cadastro` (ver migration add_cadastro_to_clientes_table).
     */
    public const CADASTRO_CLIENTE = 'cliente';
    public const CADASTRO_PROVISORIO = 'provisorio';
    public const CADASTRO_AVULSO = 'avulso';

    /**
     * Por quanto tempo um crédito recebido pode ser gasto. Depois disso o
     * que sobrou dele vence (ver expirarCreditosVencidos).
     */
    public const VALIDADE_CREDITOS_MESES = 12;

    protected $fillable = [
        'nome',
        'data_nascimento',
        'whatsapp',
        'status',
        'cadastro',
        'foto',
        'observacoes',
        'creditos',
    ];

    protected $casts = [
        'data_nascimento' => 'date',
        'creditos' => 'decimal:2',
    ];

    /**
     * Expõe a paleta de avatares para quem precisa gerar a mesma cor fora do
     * PHP (ver resources/views/layouts/app.blade.php, que injeta este valor
     * num <script type="application/json"> lido por resources/js/clientes.js)
     * — evita manter a lista duplicada "de cabeça" em dois arquivos.
     *
     * @return array<int, string>
     */
    public static function coresAvatar(): array
    {
        return self::CORES_AVATAR;
    }

    public function historicoCreditos()
    {
        return $this->hasMany(ClienteCreditoHistorico::class)->latest('id');
    }

    public function vendas()
    {
        return $this->hasMany(Venda::class);
    }

    public function campeonatos()
    {
        return $this->belongsToMany(Campeonato::class, 'campeonato_cliente')
            ->withPivot('valor_pago', 'venda_id', 'colocacao')
            ->withTimestamps();
    }

    public function lotesCredito()
    {
        return $this->hasMany(ClienteCreditoLote::class);
    }

    /**
     * Soma (valor positivo) ou desconta (negativo) créditos do saldo e
     * registra o lançamento no histórico — usado pela premiação dos
     * campeonatos.
     *
     * @throws ValidationException quando o saldo ficaria negativo
     */
    public function lancarCredito(float $valor, string $motivo): void
    {
        $this->movimentarCreditos($valor >= 0 ? 'adicionar' : 'descontar', abs($valor), $motivo);
    }

    /**
     * Único ponto do sistema que muda o saldo de créditos: atualiza
     * `creditos`, os lotes com validade e o extrato, tudo na mesma transação.
     * A linha do cliente é travada para dois lançamentos simultâneos não
     * calcularem sobre o mesmo saldo.
     *
     * - adicionar: cria um lote novo, válido por 1 ano a partir de hoje;
     * - descontar: gasta dos lotes que vencem primeiro;
     * - definir: o saldo passa a ser `$valor` (a diferença vira lote novo ou
     *   é descontada dos lotes, como acima).
     *
     * @param  'adicionar'|'descontar'|'definir'  $tipo
     *
     * @throws ValidationException quando o saldo ficaria negativo
     */
    public function movimentarCreditos(string $tipo, float $valor, ?string $motivo = null): void
    {
        DB::transaction(function () use ($tipo, $valor, $motivo) {
            $atual = self::query()->whereKey($this->id)->lockForUpdate()->firstOrFail();
            $saldoAnterior = round((float) $atual->creditos, 2);
            $valor = round($valor, 2);

            $saldoNovo = round(match ($tipo) {
                'adicionar' => $saldoAnterior + $valor,
                'descontar' => $saldoAnterior - $valor,
                'definir' => $valor,
            }, 2);

            if ($saldoNovo < 0) {
                throw ValidationException::withMessages([
                    'creditos' => "Saldo insuficiente: {$atual->nome} tem R$ ".number_format($saldoAnterior, 2, ',', '.').' em créditos.',
                ]);
            }

            $diferenca = round($saldoNovo - $saldoAnterior, 2);

            if ($diferenca > 0) {
                $atual->lotesCredito()->create([
                    'valor' => $diferenca,
                    'restante' => $diferenca,
                    'expira_em' => today()->addMonths(self::VALIDADE_CREDITOS_MESES),
                ]);
            } elseif ($diferenca < 0) {
                $atual->consumirLotes(-$diferenca);
            }

            $atual->update(['creditos' => $saldoNovo]);
            $this->creditos = $saldoNovo;

            $atual->historicoCreditos()->create([
                'tipo' => $tipo,
                // em "definir" o extrato mostra o saldo definido, não a diferença
                'valor' => $tipo === 'definir' ? $saldoNovo : abs($diferenca),
                'saldo_anterior' => $saldoAnterior,
                'saldo_novo' => $saldoNovo,
                'motivo' => $motivo !== null ? Str::limit($motivo, 120, '') : null,
            ]);
        });
    }

    /**
     * Tira `$valor` dos lotes, começando pelo que vence primeiro. Se os lotes
     * não cobrirem tudo (saldo antigo, de antes da validade existir), o
     * resto sai só do saldo, sem lote.
     */
    private function consumirLotes(float $valor): void
    {
        $falta = round($valor, 2);

        $lotes = $this->lotesCredito()->comSaldo()->ordemDeUso()->lockForUpdate()->get();

        foreach ($lotes as $lote) {
            if ($falta <= 0) {
                break;
            }

            $usado = min((float) $lote->restante, $falta);
            $lote->update(['restante' => round((float) $lote->restante - $usado, 2)]);
            $falta = round($falta - $usado, 2);
        }
    }

    /**
     * Lote de créditos que vence primeiro (com o valor que ainda resta
     * nele), ou null se o cliente não tem créditos a vencer.
     */
    public function proximoVencimentoCreditos(): ?ClienteCreditoLote
    {
        return $this->lotesCredito()->comSaldo()
            ->whereDate('expira_em', '>=', today())
            ->ordemDeUso()
            ->first();
    }

    /**
     * Baixa do saldo os créditos que passaram de 1 ano sem ser usados, com
     * um lançamento "Créditos vencidos" no extrato de cada cliente. Roda
     * todo dia (agendador e ExpirarCreditos, no primeiro acesso do dia).
     *
     * @return int quantos clientes tiveram créditos vencidos
     */
    public static function expirarCreditosVencidos(): int
    {
        $clientes = ClienteCreditoLote::vencidos()->distinct()->pluck('cliente_id');

        foreach ($clientes as $clienteId) {
            DB::transaction(function () use ($clienteId) {
                $cliente = self::query()->whereKey($clienteId)->lockForUpdate()->first();

                if (! $cliente) {
                    return;
                }

                $lotes = $cliente->lotesCredito()->vencidos()->lockForUpdate()->get();
                $saldoAnterior = round((float) $cliente->creditos, 2);
                // nunca baixa mais do que o saldo (caso o saldo tenha sido
                // mexido por fora dos lotes)
                $vencido = round(min((float) $lotes->sum('restante'), $saldoAnterior), 2);

                $lotes->each->update(['restante' => 0]);

                if ($vencido <= 0) {
                    return;
                }

                $saldoNovo = round($saldoAnterior - $vencido, 2);
                $cliente->update(['creditos' => $saldoNovo]);

                $datas = $lotes->map(fn (ClienteCreditoLote $l) => $l->expira_em->format('d/m/Y'))->unique()->implode(', ');

                $cliente->historicoCreditos()->create([
                    'tipo' => 'expirar',
                    'valor' => $vencido,
                    'saldo_anterior' => $saldoAnterior,
                    'saldo_novo' => $saldoNovo,
                    'motivo' => Str::limit("Validade de 1 ano encerrada em {$datas}", 120, ''),
                ]);

                Atividade::registrar('clientes', 'Créditos vencidos: R$ '.number_format($vencido, 2, ',', '.')." de {$cliente->nome}");
            });
        }

        return $clientes->count();
    }

    /**
     * Participante "fantasma" de campeonato: nunca veio à loja, então entra
     * só com o nome (e o WhatsApp, se quiser). Ganha créditos normalmente;
     * no fim a loja decide se ele vira cliente (tornarCliente) ou não
     * (descartarProvisorio).
     */
    public static function criarProvisorio(string $nome, ?string $whatsapp = null): self
    {
        return self::create([
            'nome' => $nome,
            'whatsapp' => $whatsapp ?: null,
            'status' => 'ativo',
            'cadastro' => self::CADASTRO_PROVISORIO,
            'creditos' => 0,
        ]);
    }

    public function provisorio(): bool
    {
        return $this->cadastro === self::CADASTRO_PROVISORIO;
    }

    /**
     * Provisório que vira cliente de verdade: passa a aparecer em Clientes,
     * com o aviso de cadastro incompleto até preencherem o nascimento.
     */
    public function tornarCliente(): void
    {
        $this->update(['cadastro' => self::CADASTRO_CLIENTE]);
    }

    /**
     * Provisório que não vai virar cliente: continua no histórico do
     * campeonato (nome, colocação, inscrição paga), mas some das buscas. Os
     * créditos que ganhou e não usou são zerados, com o motivo no histórico.
     * Chamar dentro de uma DB::transaction (ver lancarCredito).
     */
    public function descartarProvisorio(string $motivo): void
    {
        if ((float) $this->creditos > 0) {
            $this->lancarCredito(-(float) $this->creditos, $motivo);
        }

        $this->update(['cadastro' => self::CADASTRO_AVULSO]);
    }

    /**
     * Cliente que entrou pelo campeonato e ainda não tem nascimento.
     */
    public function getIncompletoAttribute(): bool
    {
        return $this->cadastro === self::CADASTRO_CLIENTE && $this->data_nascimento === null;
    }

    /**
     * Dados curtos do cliente (avatar, nome e nascimento) usados nas telas
     * de campeonato — lista de participantes e busca para inscrever.
     *
     * @return array<string, mixed>
     */
    public function dadosParticipante(): array
    {
        return [
            'id' => $this->id,
            'nome' => $this->nome,
            'nascimento' => $this->data_nascimento?->format('d/m/Y') ?? '',
            'avatar' => $this->avatar_url,
            'cadastro' => $this->cadastro ?? self::CADASTRO_CLIENTE,
            'incompleto' => $this->incompleto,
        ];
    }

    /**
     * Dados curtos do cliente (avatar, nome e saldo) usados pela tela de
     * Vendas — busca de cliente, detalhes da venda e do aluguel.
     *
     * @return array<string, mixed>
     */
    public function dadosResumidos(): array
    {
        return [
            'id' => $this->id,
            'nome' => $this->nome,
            'iniciais' => $this->iniciais,
            'cor_avatar' => $this->cor_avatar,
            'foto_url' => $this->foto_url,
            'creditos' => (float) $this->creditos,
            'inativo' => $this->status === 'inativo',
            'provisorio' => $this->provisorio(),
        ];
    }

    public function scopeAtivos(Builder $query): Builder
    {
        return $query->where('status', 'ativo');
    }

    /**
     * Só quem está na lista de Clientes (sem os participantes provisórios
     * de campeonato e os que não viraram clientes).
     */
    public function scopeCadastrados(Builder $query): Builder
    {
        return $query->where('cadastro', self::CADASTRO_CLIENTE);
    }

    public function scopeProvisorios(Builder $query): Builder
    {
        return $query->where('cadastro', self::CADASTRO_PROVISORIO);
    }

    public function scopeIncompletos(Builder $query): Builder
    {
        return $query->cadastrados()->whereNull('data_nascimento');
    }

    public function scopeInativos(Builder $query): Builder
    {
        return $query->where('status', 'inativo');
    }

    public function scopeComSaldo(Builder $query): Builder
    {
        return $query->where('creditos', '>', 0);
    }

    public function scopeSemSaldo(Builder $query): Builder
    {
        return $query->where('creditos', '<=', 0);
    }

    /**
     * Clientes cujo dia de nascimento cai no mês informado (mês corrente por
     * padrão) — usado no card de resumo "Aniversariantes do mês" e no filtro
     * de mesmo nome na listagem. Compara só o mês (whereMonth), não o dia,
     * pois o objetivo é planejar contato/campanha ao longo do mês inteiro.
     */
    public function scopeAniversariantesDoMes(Builder $query, ?int $mes = null): Builder
    {
        return $query->whereMonth('data_nascimento', $mes ?? now()->month);
    }

    /**
     * Idade atual do cliente, em anos completos.
     */
    public function getIdadeAttribute(): ?int
    {
        return $this->data_nascimento?->age;
    }

    /**
     * URL pública da foto do cliente, ou null quando ele ainda não tem
     * foto cadastrada (nesse caso a tela usa o avatar de iniciais).
     *
     * Usa asset() em vez de Storage::disk('public')->url() (que só
     * concatena env('APP_URL'), sem saber da subpasta real da requisição —
     * ver config/filesystems.php) porque este atributo só é acessado durante
     * uma requisição HTTP de verdade (views, respostas JSON do
     * ClienteController), então asset() sempre tem uma requisição para
     * calcular a URL certa, mesmo servindo o app numa subpasta.
     */
    public function getFotoUrlAttribute(): ?string
    {
        return $this->foto ? asset('storage/'.$this->foto) : null;
    }

    /**
     * Imagem pronta para um <img>: a foto do cliente ou, sem foto, um SVG
     * com as iniciais na cor do avatar (o mesmo avatar padrão da tela de
     * Clientes, só que como imagem — as telas de campeonato usam <img>).
     */
    public function getAvatarUrlAttribute(): string
    {
        if ($this->foto_url) {
            return $this->foto_url;
        }

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40">'
            .'<rect width="40" height="40" rx="20" fill="'.$this->cor_avatar.'"/>'
            .'<text x="20" y="20" dy=".35em" text-anchor="middle" fill="#fff" font-family="Inter, sans-serif" font-size="15" font-weight="600">'
            .e($this->iniciais).'</text></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    /**
     * Duas primeiras letras do nome, usadas no avatar padrão quando o
     * cliente não possui foto cadastrada.
     */
    public function getIniciaisAttribute(): string
    {
        return mb_strtoupper(mb_substr(trim($this->nome), 0, 2));
    }

    /**
     * Cor de fundo determinística do avatar de iniciais, com base no id
     * do cliente, para que cada cliente sempre tenha a mesma cor.
     */
    public function getCorAvatarAttribute(): string
    {
        return self::CORES_AVATAR[$this->id % count(self::CORES_AVATAR)];
    }

    /**
     * Link "wa.me" pronto para abrir uma conversa com o cliente, ou null
     * quando ele não tem WhatsApp cadastrado. `whatsapp` é armazenado só com
     * DDD + número (ver migration); o DDI vem de Configurações > Clientes.
     */
    public function getWhatsappUrlAttribute(): ?string
    {
        if (! $this->whatsapp) {
            return null;
        }

        $ddi = preg_replace('/\D/', '', (string) Configuracoes::valor('clientes.whatsapp_ddi'));

        return 'https://wa.me/'.$ddi.preg_replace('/\D/', '', $this->whatsapp);
    }
}
