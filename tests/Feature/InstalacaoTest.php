<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tela /instalar: primeiro acesso numa hospedagem sem terminal. Cria o
 * administrador e fecha de vez quando já existe um.
 */
class InstalacaoTest extends TestCase
{
    use RefreshDatabase;

    protected bool $entrarAutomaticamente = false;

    private string $marcador;

    protected function setUp(): void
    {
        parent::setUp();

        $this->marcador = sys_get_temp_dir().'/loja-instalado-'.uniqid();
        config([
            'instalacao.verificar' => true,
            'instalacao.marcador' => $this->marcador,
            'instalacao.codigo' => 'ABCD-1234',
        ]);
    }

    protected function tearDown(): void
    {
        @unlink($this->marcador);
        parent::tearDown();
    }

    private function dados(array $extra = []): array
    {
        return $extra + [
            'codigo' => 'ABCD-1234',
            'nome' => 'Dona da Loja',
            'usuario' => ' Dona ',
            'senha' => 'loja2026',
            'senha_confirmation' => 'loja2026',
        ];
    }

    public function test_sem_admin_tudo_leva_para_a_instalacao(): void
    {
        $this->get('/login')->assertRedirect('/instalar');
        $this->get('/inicio')->assertRedirect('/instalar');
        $this->get('/instalar')->assertOk()->assertSee('Instalação do sistema')->assertSee('Código de instalação');
    }

    public function test_cria_o_admin_com_codigo_e_fecha_a_instalacao(): void
    {
        $this->post('/instalar', $this->dados(['codigo' => 'errado']))->assertSessionHasErrors('codigo');
        $this->post('/instalar', $this->dados(['senha_confirmation' => 'outra123']))->assertSessionHasErrors('senha');
        $this->assertSame(0, User::count());

        $this->post('/instalar', $this->dados())->assertRedirect(route('login', ['instalado' => 1]));

        $admin = User::sole();
        $this->assertSame('dona', $admin->usuario);
        $this->assertSame('admin', $admin->papel);
        $this->assertFalse($admin->deve_trocar_senha);
        $this->assertFileExists($this->marcador);

        // depois de instalado, a tela não cria mais ninguém
        $this->get('/instalar')->assertRedirect('/login');
        $this->post('/instalar', $this->dados(['usuario' => 'intruso']))->assertRedirect('/login');
        $this->assertSame(1, User::count());

        $this->get('/login?instalado=1')->assertOk()->assertSee('Sistema instalado!');
        $this->post('/login', ['usuario' => 'dona', 'password' => 'loja2026'])->assertRedirect(route('home'));
    }

    public function test_em_producao_sem_codigo_a_instalacao_fica_travada(): void
    {
        config(['instalacao.codigo' => null]);
        $this->app['env'] = 'production';

        $this->get('/instalar')->assertOk()->assertSee('Falta o código de instalação.');
        // fora do ambiente "testing" o Laravel volta a conferir o token CSRF
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class)
            ->post('/instalar', $this->dados())->assertSessionHasErrors('codigo');
        $this->assertSame(0, User::count());
    }

    public function test_no_computador_sem_codigo_a_instalacao_continua_livre(): void
    {
        config(['instalacao.codigo' => null]);

        $this->get('/instalar')->assertOk()->assertDontSee('Falta o código de instalação.')->assertDontSee('Código de instalação');
        $this->post('/instalar', $this->dados())->assertRedirect(route('login', ['instalado' => 1]));
        $this->assertSame(1, User::count());
    }

    public function test_banco_importado_com_admin_ja_conta_como_instalado(): void
    {
        User::factory()->admin()->create();

        $this->get('/login')->assertOk();
        $this->assertFileExists($this->marcador);
    }
}
