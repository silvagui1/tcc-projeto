<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Cabeçalhos de segurança (App\Http\Middleware\CabecalhosDeSeguranca), PWA
 * e telas sem arquivos carregados de sites externos.
 */
class SegurancaTest extends TestCase
{
    use RefreshDatabase;

    private function assertCabecalhosDeSeguranca(TestResponse $resposta): void
    {
        $resposta->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Content-Security-Policy', "frame-ancestors 'none'")
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy')
            ->assertHeaderMissing('X-Powered-By');
    }

    public function test_paginas_erros_e_json_saem_com_os_cabecalhos(): void
    {
        $this->assertCabecalhosDeSeguranca($this->get('/inicio')->assertOk());
        $this->assertCabecalhosDeSeguranca($this->get('/nao-existe-esta-pagina')->assertNotFound());
        $this->assertCabecalhosDeSeguranca($this->getJson('/busca?q=ab')->assertOk());
    }

    public function test_tela_de_login_sai_com_os_cabecalhos(): void
    {
        $this->flushSession();
        auth()->logout();

        $this->assertCabecalhosDeSeguranca($this->get('/login')->assertOk());
    }

    public function test_hsts_so_no_ar_com_https(): void
    {
        $this->get('/inicio')->assertHeaderMissing('Strict-Transport-Security');
        $this->get('https://localhost/inicio')->assertHeaderMissing('Strict-Transport-Security');

        $this->app['env'] = 'production';
        $this->get('http://localhost/inicio')->assertHeaderMissing('Strict-Transport-Security');
        $this->get('https://localhost/inicio')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    public function test_telas_usam_so_arquivos_do_proprio_sistema(): void
    {
        $paginas = [$this->get('/inicio'), $this->get('/nao-existe-esta-pagina')];
        auth()->logout();
        $paginas[] = $this->get('/login');

        foreach ($paginas as $pagina) {
            $pagina->assertDontSee('cdnjs.cloudflare.com', false)
                ->assertSee('vendor/bootstrap-icons/bootstrap-icons.min.css', false);
        }
    }

    public function test_pwa_instalavel_no_sistema_e_no_login(): void
    {
        $this->get('/inicio')->assertSee('rel="manifest"', false)->assertSee('sw.js', false);
        auth()->logout();
        $this->get('/login')->assertSee('rel="manifest"', false)->assertSee('sw.js', false);

        $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true);
        $this->assertSame('standalone', $manifest['display']);
        foreach ($manifest['icons'] as $icone) {
            $this->assertFileExists(public_path($icone['src']));
        }
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('offline.html'));
    }
}
