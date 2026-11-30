<?php

namespace Tests\Feature;

use App\Models\Campeonato;
use App\Models\Cliente;
use App\Models\Premio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Clientes não são apagados: "Inativar" muda o status e o histórico
 * (créditos, campeonatos, prêmios) continua ligado a eles.
 */
class ClientesInativarTest extends TestCase
{
    use RefreshDatabase;

    public function test_inativar_mantem_o_historico_e_reativar_desfaz(): void
    {
        $cliente = Cliente::factory()->create(['nome' => 'Ana Prêmio', 'status' => 'ativo', 'creditos' => 40]);
        $outro = Cliente::factory()->create(['status' => 'ativo']);
        $campeonato = Campeonato::create(['nome' => 'Liga', 'jogo' => 'magic', 'deck' => 'd', 'data' => '2026-10-01', 'valor_inscricao' => 0, 'status' => 'finalizado']);
        $campeonato->participantes()->attach($cliente->id);
        Premio::create(['campeonato_id' => $campeonato->id, 'cliente_id' => $cliente->id, 'colocacao' => 1, 'valor' => 10]);

        $this->postJson('/clientes/inativar', ['ids' => [$cliente->id, $outro->id]])
            ->assertOk()->assertJsonPath('message', '2 clientes foram inativados.');

        $this->assertSame('inativo', $cliente->fresh()->status);
        $this->assertSame('inativo', $outro->fresh()->status);
        $this->assertEquals(40, (float) $cliente->fresh()->creditos);
        $this->assertTrue(DB::table('campeonato_cliente')->where('cliente_id', $cliente->id)->exists());
        $this->assertSame(1, Premio::where('cliente_id', $cliente->id)->count());

        $this->postJson('/clientes/reativar', ['ids' => [$cliente->id]])
            ->assertOk()->assertJsonPath('message', 'Ana Prêmio foi reativado.');
        $this->assertSame('ativo', $cliente->fresh()->status);

        // não existe mais exclusão definitiva
        $this->deleteJson("/clientes/{$cliente->id}")->assertStatus(405);
        $this->assertNotNull($cliente->fresh());
    }

    public function test_inativar_valida_os_ids(): void
    {
        $this->postJson('/clientes/inativar', ['ids' => []])->assertStatus(422)->assertJsonValidationErrors('ids');
        $this->postJson('/clientes/inativar', ['ids' => [999]])->assertStatus(422);
    }

    public function test_exportacao_nao_vira_formula_no_excel(): void
    {
        Cliente::factory()->create(['nome' => '=cmd|calc', 'status' => 'ativo']);

        $arquivo = tempnam(sys_get_temp_dir(), 'teste');
        file_put_contents($arquivo, $this->get('/clientes/exportar')->assertOk()->getContent());
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($arquivo) === true);
        $folha = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        unlink($arquivo);

        // Texto vai como string literal (inlineStr), nunca como fórmula (<f>).
        $this->assertStringContainsString('t="inlineStr"><is><t xml:space="preserve">=cmd|calc</t>', $folha);
        $this->assertStringNotContainsString('<f>', $folha);
    }
}
