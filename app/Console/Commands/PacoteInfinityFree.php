<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

/**
 * Monta, no computador, a pasta pronta para enviar por FTP ao InfinityFree
 * (que não tem terminal, composer nem link simbólico):
 *
 *   dist/infinityfree/htdocs/            -> conteúdo de public/ (index.php ajustado)
 *   dist/infinityfree/htdocs/sistema/    -> o resto do Laravel + vendor sem
 *                                           pacotes de desenvolvimento + .env
 *   dist/infinityfree/htdocs/storage/    -> pasta real dos uploads
 *
 * Depois é só enviar o conteúdo de htdocs/ para a pasta htdocs da hospedagem
 * e abrir o site: a tela /instalar cria as tabelas e o administrador.
 */
class PacoteInfinityFree extends Command
{
    protected $signature = 'loja:pacote-infinityfree
        {--saida=dist/infinityfree : Pasta onde o pacote é montado}
        {--url= : Endereço do site (ex.: https://minhaloja.infinityfreeapp.com)}
        {--db-host= : Servidor MySQL (ex.: sql123.infinityfree.com)}
        {--db-nome= : Nome do banco (ex.: if0_12345678_loja)}
        {--db-usuario= : Usuário do MySQL (ex.: if0_12345678)}
        {--db-senha= : Senha do MySQL (a do painel da hospedagem)}
        {--sem-composer : Copia o vendor/ local em vez de rodar composer install --no-dev}';

    protected $description = 'Monta a pasta pronta para enviar ao InfinityFree (htdocs com o sistema e o .env de produção)';

    /** Pastas/arquivos do projeto que vão para htdocs/sistema. */
    private const CODIGO = ['app', 'bootstrap', 'config', 'database', 'lang', 'resources/views', 'routes', 'artisan', 'composer.json', 'composer.lock'];

    public function handle(Filesystem $arquivos): int
    {
        $raiz = base_path();
        $saida = $this->caminhoAbsoluto((string) $this->option('saida'));
        $htdocs = $saida.'/htdocs';
        $sistema = $htdocs.'/sistema';
        $modelos = base_path('deploy/infinityfree');

        if (! is_file(public_path('build/manifest.json'))) {
            $this->error('Falta o build do CSS/JS (public/build). Rode "npm run build" antes.');

            return self::FAILURE;
        }

        $this->info('Montando o pacote em '.$saida);
        $arquivos->deleteDirectory($saida);
        $arquivos->ensureDirectoryExists($sistema);

        // 1) public/ -> htdocs/ (sem o link "storage" e sem o "hot" do vite dev)
        foreach ($arquivos->files(public_path(), true) as $arquivo) {
            if (in_array($arquivo->getFilename(), ['index.php', 'hot', 'storage'], true) || is_dir($arquivo->getPathname())) {
                continue;
            }
            $arquivos->copy($arquivo->getPathname(), $htdocs.'/'.$arquivo->getFilename());
        }
        foreach ($arquivos->directories(public_path()) as $pasta) {
            if (basename($pasta) === 'storage' || is_link($pasta)) {
                continue;
            }
            $arquivos->copyDirectory($pasta, $htdocs.'/'.basename($pasta));
        }
        $arquivos->copy($modelos.'/index.php', $htdocs.'/index.php');
        $arquivos->copy($modelos.'/htaccess-raiz', $htdocs.'/.htaccess');

        // 2) pasta real dos uploads (no PC é um link para storage/app/public)
        $arquivos->ensureDirectoryExists($htdocs.'/storage');
        $arquivos->copy($modelos.'/htaccess-uploads', $htdocs.'/storage/.htaccess');
        if (is_dir(storage_path('app/public')) && $this->confirm('Levar junto as imagens já enviadas neste computador (fotos, estoque, logo)?', false)) {
            foreach ($arquivos->directories(storage_path('app/public')) as $pasta) {
                $arquivos->copyDirectory($pasta, $htdocs.'/storage/'.basename($pasta));
            }
        }

        // 3) código do sistema -> htdocs/sistema
        foreach (self::CODIGO as $item) {
            $origem = $raiz.'/'.$item;
            is_dir($origem)
                ? $arquivos->copyDirectory($origem, $sistema.'/'.$item)
                : $arquivos->copy($origem, $sistema.'/'.$item);
        }
        // caches gerados no PC citam pacotes de desenvolvimento e caminhos
        // desta máquina: a hospedagem gera os dela no primeiro acesso
        foreach ($arquivos->files($sistema.'/bootstrap/cache') as $cache) {
            if ($cache->getExtension() === 'php') {
                $arquivos->delete($cache->getPathname());
            }
        }
        foreach (['app/public', 'framework/cache/data', 'framework/sessions', 'framework/views', 'logs'] as $pasta) {
            $arquivos->ensureDirectoryExists($sistema.'/storage/'.$pasta);
            $arquivos->put($sistema.'/storage/'.$pasta.'/.gitkeep', '');
        }
        $arquivos->copy($modelos.'/htaccess-bloqueado', $sistema.'/.htaccess');

        // 4) dependências sem os pacotes de desenvolvimento (phpunit, faker...)
        if (! $this->instalarDependencias($arquivos, $sistema)) {
            return self::FAILURE;
        }

        // 5) .env de produção (chave nova; nunca a do computador)
        $codigo = $this->codigoDeInstalacao();
        $url = rtrim($this->valor('url', 'Endereço do site (com https://)', 'https://seusite.infinityfreeapp.com'), '/');
        $env = strtr($arquivos->get($modelos.'/env.producao'), [
            '{{APP_KEY}}' => 'base64:'.base64_encode(random_bytes(32)),
            '{{APP_URL}}' => $url,
            '{{CODIGO_INSTALACAO}}' => $codigo,
            '{{DB_HOST}}' => $this->valor('db-host', 'Servidor MySQL (MySQL Hostname)', 'sqlXXX.infinityfree.com'),
            '{{DB_DATABASE}}' => $this->valor('db-nome', 'Nome do banco (MySQL DB Name)', 'if0_XXXXXXXX_loja'),
            '{{DB_USERNAME}}' => $this->valor('db-usuario', 'Usuário do MySQL (MySQL Username)', 'if0_XXXXXXXX'),
            '{{DB_PASSWORD}}' => $this->aspas($this->valor('db-senha', 'Senha do MySQL (MySQL Password)', '', true)),
            '{{SESSION_SECURE_COOKIE}}' => str_starts_with($url, 'https://') ? 'true' : 'false',
        ]);
        $arquivos->put($sistema.'/.env', $env);

        $arquivos->put($saida.'/LEIA-ME.txt', $this->instrucoes($url, $codigo));

        $this->newLine();
        $this->info('Pacote pronto: '.$htdocs);
        $this->line('Código de instalação (pedido na tela /instalar): <comment>'.$codigo.'</comment>');
        $this->line('O passo a passo está em '.$saida.'/LEIA-ME.txt');
        $this->warn('O .env gerado tem a senha do banco: não envie a pasta dist/ para o GitHub.');

        return self::SUCCESS;
    }

    private function instalarDependencias(Filesystem $arquivos, string $sistema): bool
    {
        if (! $this->option('sem-composer')) {
            $this->info('Instalando dependências de produção (composer install --no-dev)...');
            $processo = new Process(
                ['composer', 'install', '--no-dev', '--optimize-autoloader', '--no-interaction', '--no-scripts', '--no-progress'],
                $sistema,
                null,
                null,
                900,
            );

            try {
                $processo->run(fn ($tipo, $texto) => $this->getOutput()->write($texto));
                if ($processo->isSuccessful()) {
                    return true;
                }
            } catch (\Throwable $erro) {
                $this->warn('Não foi possível rodar o composer: '.$erro->getMessage());
            }

            $this->error('composer install falhou. Instale o Composer (getcomposer.org) ou rode de novo com --sem-composer.');

            return false;
        }

        $this->warn('Copiando o vendor/ deste computador (inclui pacotes de desenvolvimento).');
        $arquivos->copyDirectory(base_path('vendor'), $sistema.'/vendor');

        return true;
    }

    private function valor(string $opcao, string $pergunta, string $padrao, bool $secreto = false): string
    {
        $valor = $this->option($opcao);
        if ($valor !== null && $valor !== '') {
            return (string) $valor;
        }

        if (! $this->input->isInteractive()) {
            return $padrao;
        }

        $resposta = $secreto ? $this->secret($pergunta.' (pode deixar em branco e editar o .env depois)') : $this->ask($pergunta, $padrao);

        return trim((string) $resposta) !== '' ? trim((string) $resposta) : $padrao;
    }

    /** Ex.: "K7PX-3MRA-9QTE" — sem 0/O, 1/I/L, fácil de ditar e digitar. */
    private function codigoDeInstalacao(): string
    {
        $letras = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
        $codigo = '';
        for ($i = 0; $i < 12; $i++) {
            $codigo .= $letras[random_int(0, strlen($letras) - 1)].($i % 4 === 3 && $i < 11 ? '-' : '');
        }

        return $codigo;
    }

    /** Senha com espaço, # ou aspas precisa ir entre aspas no .env. */
    private function aspas(string $valor): string
    {
        return $valor === '' ? '' : '"'.addcslashes($valor, '"\\').'"';
    }

    private function caminhoAbsoluto(string $caminho): string
    {
        $caminho = str_replace('\\', '/', $caminho);

        return preg_match('#^([a-zA-Z]:)?/#', $caminho) ? rtrim($caminho, '/') : base_path(rtrim($caminho, '/'));
    }

    private function instrucoes(string $url, string $codigo): string
    {
        return <<<TXT
        PACOTE PARA O INFINITYFREE
        ==========================

        1. No painel do InfinityFree, confira se o PHP é 8.1 ou mais novo e
           ative o SSL grátis do domínio (HTTPS).

        2. Confira os dados do banco em htdocs/sistema/.env (DB_HOST,
           DB_DATABASE, DB_USERNAME, DB_PASSWORD e APP_URL). Eles ficam em
           Painel > MySQL Databases. O banco precisa estar criado (vazio).

        3. Envie TODO o conteúdo da pasta htdocs/ deste pacote para a pasta
           htdocs/ da hospedagem, por FTP (FileZilla, com os dados de
           Painel > FTP Details). Apague antes os arquivos de exemplo que a
           hospedagem coloca lá (ex.: index2.html).
           São muitos arquivos (vendor/): o primeiro envio demora.

        4. Abra {$url}
           O sistema abre a tela "Instalação do sistema". Informe:
             - código de instalação: {$codigo}
             - seu nome, o usuário e a senha do administrador
           As tabelas são criadas e você vai para o login.

        5. Entre com o usuário criado. Crie as contas da equipe em
           Configurações > Usuários. Nome, usuário e senha do administrador
           podem ser trocados em Configurações > Sua conta.

        ATUALIZAR O SISTEMA DEPOIS
        --------------------------
        Gere o pacote de novo e envie só o que mudou (normalmente
        htdocs/build/ e htdocs/sistema/ — sem sobrescrever htdocs/storage/ nem
        o htdocs/sistema/.env que já está lá). Se a versão nova trouxer
        mudanças no banco, Configurações > Dados mostra "Atualizar banco".

        SEGURANÇA
        ---------
        - htdocs/sistema/ é bloqueada para o navegador (.htaccess). Teste:
          {$url}/sistema/.env precisa dar "Forbidden".
        - Não envie a pasta dist/ para o GitHub: o .env tem a senha do banco.
        TXT;
    }
}
