<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Uma entrada de créditos de um cliente, com validade de 1 ano
 * (Cliente::VALIDADE_CREDITOS_MESES). `restante` é quanto desse lote ainda
 * não foi gasto. A soma de `restante` dos lotes válidos é o saldo do
 * cliente — o campo `clientes.creditos` continua sendo o saldo oficial e é
 * atualizado junto, sempre por Cliente::movimentarCreditos().
 */
class ClienteCreditoLote extends Model
{
    protected $table = 'cliente_creditos_lotes';

    protected $fillable = [
        'cliente_id',
        'valor',
        'restante',
        'expira_em',
    ];

    protected $casts = [
        'valor' => 'decimal:2',
        'restante' => 'decimal:2',
        'expira_em' => 'date',
    ];

    public function cliente()
    {
        return $this->belongsTo(Cliente::class);
    }

    /** Lotes com saldo ainda não gasto. */
    public function scopeComSaldo(Builder $query): Builder
    {
        return $query->where('restante', '>', 0);
    }

    /** Lotes com saldo cuja validade já passou (o dia `expira_em` ainda vale). */
    public function scopeVencidos(Builder $query): Builder
    {
        return $query->comSaldo()->whereDate('expira_em', '<', today());
    }

    /** Ordem de consumo: primeiro o que vence antes. */
    public function scopeOrdemDeUso(Builder $query): Builder
    {
        return $query->orderBy('expira_em')->orderBy('id');
    }
}
