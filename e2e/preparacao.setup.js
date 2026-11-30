// Roda antes de todos os testes (projeto "preparacao" do playwright.config.js).
// O banco já foi recriado pelo comando do webServer; aqui só fazemos o login
// uma vez e guardamos a sessão para os outros testes.
import { test as preparar, expect } from '@playwright/test';
import { ARQUIVO_SESSAO, SENHA, USUARIO } from './support/ambiente.js';

preparar('entra no sistema e guarda a sessão', async ({ page }) => {
    await page.goto('/login');
    await page.locator('#usuario').fill(USUARIO);
    await page.locator('#password').fill(SENHA);
    await page.getByRole('button', { name: 'Entrar no sistema' }).click();

    await expect(page).toHaveURL(/\/inicio$/);

    // todos os outros testes começam já conectados com esta sessão
    await page.context().storageState({ path: ARQUIVO_SESSAO });
});
