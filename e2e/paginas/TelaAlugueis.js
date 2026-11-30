// Page Object da aba "Aluguéis de mesas": agenda do dia, formulário de
// novo aluguel, detalhes da reserva e cancelamento.
import { expect } from '@playwright/test';

export class TelaAlugueis {
    /** @param {import('@playwright/test').Page} page */
    constructor(page) {
        this.page = page;
        this.mensagem = page.locator('[data-mensagem]');

        this.form = page.locator('[data-modal="aluguel"]');
        this.errosDoForm = this.form.locator('[data-aluguel-erros]');
        this.dicaRepeticao = this.form.locator('[data-repetir-dica]');
        this.valor = this.form.locator('[data-aluguel-valor]');

        this.detalhes = page.locator('[data-modal="detalhes-aluguel"]');
        this.dialogoCancelar = page.locator('[data-modal="cancelar-aluguel"]');
    }

    /** Abre a agenda num dia ("AAAA-MM-DD"). */
    async abrirAgenda(dia) {
        await this.page.goto(`/vendas?aba=alugueis&dia=${dia}`);
        await expect(this.page.locator('.agenda')).toBeVisible();
    }

    /**
     * Preenche e envia o formulário de Novo aluguel.
     * @param {{ mesa: string, data: string, inicio: string, duracao?: string,
     *           responsavel: string, tipoJogo?: string, toda_semana_ate?: string }} dados
     */
    async reservar(dados) {
        await this.preencher(dados);
        await this.form.locator('[data-aluguel-salvar]').click();
    }

    async preencher({ mesa, data, inicio, duracao = '3h', responsavel, tipoJogo = 'RPG', toda_semana_ate = null }) {
        await this.page.locator('.vendas-acoes [data-abrir-novo-aluguel]').click();
        await expect(this.form).toBeVisible();

        await this.form.locator('.mesa-opcao', { hasText: mesa }).click();
        await this.form.locator('[data-aluguel-data]').fill(data);
        await this.form.locator('[data-aluguel-inicio]').fill(inicio);
        await this.form.locator('label.chip-opcao', { hasText: duracao }).click();

        if (toda_semana_ate) {
            await this.form.locator('label.segmentado__opcao', { hasText: 'Toda semana' }).click();
            await this.form.locator('[data-aluguel-repetir-ate]').fill(toda_semana_ate);
        }

        // quem não é cliente: digita o nome e escolhe "Usar “nome”"
        const seletor = this.form.locator('[data-seletor-cliente="aluguel"]');
        await seletor.locator('[data-cliente-busca]').fill(responsavel);
        await seletor.locator('.sugestoes__item--avulso').click();

        await this.form.locator('label.chip-opcao', { hasText: tipoJogo }).click();
    }

    cartao(texto) {
        return this.page.locator('.aluguel-card', { hasText: texto });
    }

    async abrirReserva(texto) {
        await this.cartao(texto).click();
        await expect(this.detalhes).toBeVisible();
    }

    /** Cancela a reserva aberta: escopo "este" ou "proximos" (série semanal). */
    async cancelarReservaAberta(escopo = 'este') {
        await this.detalhes.locator('[data-reserva-cancelar]').click();
        await expect(this.dialogoCancelar).toBeVisible();
        if (escopo === 'proximos') {
            await this.dialogoCancelar.locator('label.opcao-cancelamento', { hasText: 'Esta e as próximas' }).click();
        }
        await this.dialogoCancelar.locator('[data-cancelar-aluguel-confirmar]').click();
    }
}
