// @ts-check
import { defineConfig, devices } from '@playwright/test';
import { ARQUIVO_SESSAO, PORTA, URL_BASE, garantirAmbiente } from './e2e/support/ambiente.js';

garantirAmbiente();

/**
 * Testes de ponta a ponta (navegador) do sistema da loja.
 * Como rodar: veja a seção "Testes de ponta a ponta" do README.md.
 */
export default defineConfig({
    testDir: './e2e',

    // O "php artisan serve" atende uma requisição por vez no Windows, então os
    // testes rodam um depois do outro, na ordem dos arquivos.
    fullyParallel: false,
    workers: 1,
    retries: 0,
    timeout: 45_000,
    expect: { timeout: 8_000 },

    // Evidências de cada teste (vídeo, screenshot, trace) ficam aqui...
    outputDir: './e2e/resultados',
    // ...e o relatório HTML, que junta tudo, aqui.
    reporter: [
        ['list'],
        ['html', { outputFolder: './e2e/relatorio', open: 'never' }],
    ],

    use: {
        baseURL: URL_BASE,
        locale: 'pt-BR',
        timezoneId: 'America/Sao_Paulo',
        viewport: { width: 1366, height: 768 },

        // grava sempre (e não só quando falha), para servir de evidência
        video: { mode: 'on', size: { width: 1366, height: 768 } },
        screenshot: 'on',
        trace: 'on',

        // SLOWMO=500 deixa cada ação mais lenta (bom para gravar a apresentação)
        launchOptions: { slowMo: Number(process.env.SLOWMO || 0) },
    },

    projects: [
        // 1º) recria o banco de teste e faz o login uma única vez
        {
            name: 'preparacao',
            testMatch: /preparacao\.setup\.js/,
        },
        // 2º) os testes, já conectados com a sessão salva no passo anterior
        {
            name: 'chromium',
            testMatch: /.*\.spec\.js/,
            dependencies: ['preparacao'],
            use: {
                ...devices['Desktop Chrome'],
                viewport: { width: 1366, height: 768 },
                storageState: ARQUIVO_SESSAO,
            },
        },
    ],

    // Recria o banco de teste do zero (só a conta do E2eSeeder) e sobe o
    // sistema numa porta só dos testes, lendo o .env.e2e (APP_ENV=e2e).
    webServer: {
        command: 'php artisan migrate:fresh --seed --seeder=E2eSeeder --force'
            + ` && php artisan serve --host=127.0.0.1 --port=${PORTA}`,
        url: `${URL_BASE}/login`,
        env: { APP_ENV: 'e2e' },
        reuseExistingServer: false,
        timeout: 60_000,
        stdout: 'ignore',
        stderr: 'pipe',
    },
});
