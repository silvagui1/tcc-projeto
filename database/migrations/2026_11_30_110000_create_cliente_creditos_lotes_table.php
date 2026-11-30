<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Créditos valem 1 ano: cada entrada de créditos vira um lote com a sua
     * data de vencimento. Os gastos consomem primeiro os lotes que vencem
     * antes; o que sobrar num lote vencido é baixado do saldo
     * (ver Cliente::expirarCreditosVencidos).
     */
    public function up(): void
    {
        Schema::create('cliente_creditos_lotes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->constrained('clientes')->cascadeOnDelete();
            $table->decimal('valor', 10, 2);
            $table->decimal('restante', 10, 2);
            // último dia em que o lote ainda pode ser usado
            $table->date('expira_em');
            $table->timestamps();

            $table->index(['cliente_id', 'expira_em']);
            $table->index(['expira_em', 'restante']);
        });

        // Saldos que já existiam não têm data de entrada confiável: ganham
        // 1 ano a partir de hoje, para ninguém perder créditos de surpresa.
        $hoje = now();
        $expiraEm = $hoje->copy()->addYear()->toDateString();

        DB::table('clientes')->where('creditos', '>', 0)->orderBy('id')
            ->each(function ($cliente) use ($hoje, $expiraEm) {
                DB::table('cliente_creditos_lotes')->insert([
                    'cliente_id' => $cliente->id,
                    'valor' => $cliente->creditos,
                    'restante' => $cliente->creditos,
                    'expira_em' => $expiraEm,
                    'created_at' => $hoje,
                    'updated_at' => $hoje,
                ]);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('cliente_creditos_lotes');
    }
};
