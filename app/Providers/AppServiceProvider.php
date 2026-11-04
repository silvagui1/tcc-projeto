<?php

namespace App\Providers;

use App\Services\Configuracoes;
use App\View\Composers\CabecalhoDoEstoque;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // uma leitura da tabela de configurações por requisição
        $this->app->singleton(Configuracoes::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Hospedagem com HTTPS (o SSL grátis do InfinityFree): todos os
        // links, assets e formulários saem com https://, mesmo quando o
        // proxy da hospedagem repassa a requisição como http — senão o
        // navegador bloqueia CSS/JS como "conteúdo misto".
        if ($this->app->environment('production') && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // cabeçalho das abas Produtos e Cartas do estoque
        View::composer('pages.estoque.partials.cabecalho', CabecalhoDoEstoque::class);
    }
}
