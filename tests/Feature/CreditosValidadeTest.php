<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\ClienteCreditoLote;
use App\Models\Produto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * Créditos de clientes valem 1 ano: cada entrada vira um lote com
 * vencimento, os gastos consomem primeiro o que vence antes e o que sobrar
 * depois do vencimento é baixado do saldo.
 */
class CreditosValidadeTest extends TestCase
{
    use RefreshDatabase;

    private function clienteSemCreditos(): Cliente
    {
        return Cliente::factory()->semCreditos()->create(['status' => 'ativo']);
    }

    public function test_credito_adicionado_vale_por_um_ano(): void
    {
        $cliente = $this->clienteSemCreditos();

        $this->postJson("/clientes/{$cliente->id}/creditos", ['tipo' => 'adicionar', 'valor' => 50])
            ->assertOk()
            ->assertJsonPath('vencimento.data', today()->addYear()->format('d/m/Y'))
            ->assertJsonPath('vencimento.valor', 50);

        $lote = ClienteCreditoLote::sole();
        $this->assertEquals(50, (float) $lote->restante);
        $this->assertTrue($lote->expira_em->isSameDay(today()->addYear()));
    }

    public function test_gasto_consome_primeiro_o_credito_que_vence_antes(): void
    {
        $cliente = $this->clienteSemCreditos();

        $this->travel(-6)->months();
        $cliente->movimentarCreditos('adicionar', 30, 'Antigo');
        $this->travelBack();
        $cliente->movimentarCreditos('adicionar', 40, 'Novo');

        $produto = Produto::create([
            'nome' => 'Booster', 'preco' => 50, 'quantidade' => 5,
            'categoria_id' => Categoria::firstOrCreate(['nome' => 'Cartas'])->id,
        ]);

        $this->postJson('/vendas', [
            'cliente_id' => $cliente->id,
            'itens' => [['tipo' => 'produto', 'id' => $produto->id, 'quantidade' => 1]],
            'usar_creditos' => true,
        ])->assertCreated();

        $lotes = $cliente->lotesCredito()->ordemDeUso()->pluck('restante')->map(fn ($v) => (float) $v)->all();
        $this->assertSame([0.0, 20.0], $lotes);
        $this->assertEquals(20, (float) $cliente->fresh()->creditos);
    }

    public function test_credito_nao_usado_em_um_ano_vence_e_sai_do_saldo(): void
    {
        $cliente = $this->clienteSemCreditos();

        $this->travel(-13)->months();
        $cliente->movimentarCreditos('adicionar', 30, 'Prêmio antigo');
        $this->travelBack();
        $cliente->movimentarCreditos('adicionar', 15, 'Recente');

        $this->assertSame(1, Cliente::expirarCreditosVencidos());

        $this->assertEquals(15, (float) $cliente->fresh()->creditos);
        $this->assertDatabaseHas('cliente_creditos_historico', [
            'cliente_id' => $cliente->id,
            'tipo' => 'expirar',
            'valor' => 30,
            'saldo_novo' => 15,
        ]);

        // rodar de novo não baixa nada a mais
        $this->assertSame(0, Cliente::expirarCreditosVencidos());
        $this->assertEquals(15, (float) $cliente->fresh()->creditos);
    }

    public function test_credito_ainda_vale_no_dia_do_vencimento(): void
    {
        $cliente = $this->clienteSemCreditos();

        $this->travel(-1)->years();
        $cliente->movimentarCreditos('adicionar', 10);
        $this->travelBack();

        $this->assertSame(0, Cliente::expirarCreditosVencidos());
        $this->assertEquals(10, (float) $cliente->fresh()->creditos);

        $this->travel(1)->days();
        $this->assertSame(1, Cliente::expirarCreditosVencidos());
        $this->assertEquals(0, (float) $cliente->fresh()->creditos);
    }

    public function test_primeiro_acesso_do_dia_baixa_os_vencidos(): void
    {
        $cliente = $this->clienteSemCreditos();

        $this->travel(-2)->years();
        $cliente->movimentarCreditos('adicionar', 25);
        $this->travelBack();

        Cache::flush();
        $this->get('/inicio')->assertOk();

        $this->assertEquals(0, (float) $cliente->fresh()->creditos);
    }

    public function test_comando_agendado_baixa_os_vencidos(): void
    {
        $cliente = $this->clienteSemCreditos();

        $this->travel(-2)->years();
        $cliente->movimentarCreditos('adicionar', 25);
        $this->travelBack();

        $this->artisan('creditos:expirar')->assertSuccessful();

        $this->assertEquals(0, (float) $cliente->fresh()->creditos);
    }

    public function test_perfil_mostra_o_proximo_vencimento(): void
    {
        $cliente = $this->clienteSemCreditos();
        $cliente->movimentarCreditos('adicionar', 12.5);

        $this->getJson("/clientes/{$cliente->id}")
            ->assertOk()
            ->assertJsonPath('vencimento.valor', 12.5)
            ->assertJsonPath('vencimento.data', today()->addYear()->format('d/m/Y'));
    }
}
