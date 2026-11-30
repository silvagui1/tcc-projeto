// Page Object da tela Vendas: lista de vendas, pop-up "Nova venda",
// recibo e cancelamento. Os testes falam a língua do balcão
// ("adicionar produto", "usar créditos") e os seletores ficam só aqui.
import { expect } from '@playwright/test';

const escapar = (texto) => texto.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');

export class TelaVendas {
    /** @param {import('@playwright/test').Page} page */
    constructor(page) {
        this.page = page;
        this.mensagem = page.locator('[data-mensagem]');

        // pop-up Nova venda
        this.modal = page.locator('[data-modal="venda"]');
        this.buscaCatalogo = this.modal.locator('[data-catalogo-busca]');
        this.carrinho = this.modal.locator('[data-carrinho]');
        this.subtotal = this.modal.locator('[data-total-subtotal]');
        this.creditos = this.modal.locator('[data-total-creditos]');
        this.totalAPagar = this.modal.locator('[data-total-pagar]');
        this.formasPagamento = this.modal.locator('[data-formas-pagamento]');
        this.avisoPagoComCreditos = this.modal.locator('[data-pago-com-creditos]');
        this.dica = this.modal.locator('[data-venda-dica]');
        this.botaoFinalizar = this.modal.locator('[data-finalizar-venda]');

        // recibo e cancelamento
        this.recibo = page.locator('[data-modal="detalhes-venda"]');
        this.dialogoCancelar = page.locator('[data-modal="cancelar-venda"]');
    }

    async abrir() {
        await this.page.goto('/vendas');
        await expect(this.page.getByRole('heading', { name: 'Vendas', level: 1 })).toBeVisible();
    }

    async novaVenda() {
        await this.page.getByRole('button', { name: /Nova venda/ }).click();
        await expect(this.modal).toBeVisible();
    }

    botaoDoCatalogo(nome) {
        return this.modal.getByRole('button', { name: new RegExp(`^Adicionar ${escapar(nome)},`) });
    }

    /** Busca o produto no catálogo e toca nele `vezes` vezes. */
    async adicionarProduto(nome, vezes = 1) {
        await this.buscaCatalogo.fill(nome);
        for (let i = 0; i < vezes; i++) {
            await this.botaoDoCatalogo(nome).click();
        }
    }

    itemDoCarrinho(nome) {
        return this.carrinho.locator('.carrinho__item', { hasText: nome });
    }

    async escolherCliente(nome) {
        const seletor = this.modal.locator('[data-seletor-cliente="venda"]');
        await seletor.locator('[data-cliente-busca]').fill(nome);
        await seletor.locator('.sugestoes__item', { hasText: nome }).click();
        await expect(seletor.locator('[data-cliente-nome]')).toHaveText(nome);
    }

    async usarCreditos() {
        await this.modal.locator('[data-usar-creditos-bloco]').click();
        await expect(this.modal.locator('[data-usar-creditos]')).toBeChecked();
    }

    async escolherPagamento(rotulo) {
        await this.formasPagamento.locator('label.forma-pagamento', { hasText: rotulo }).click();
    }

    /** Finaliza e espera a página recarregar com o aviso de sucesso. */
    async finalizar() {
        await expect(this.botaoFinalizar).toBeEnabled();
        await this.botaoFinalizar.click();
        await expect(this.mensagem).toContainText(/Venda #\d+ registrada/);
    }

    linhaDaVenda(texto) {
        return this.page.locator('.venda-linha', { hasText: texto });
    }

    async cancelarVenda(texto, motivo) {
        await this.linhaDaVenda(texto).first().locator('[data-abrir-venda]').click();
        await expect(this.recibo).toBeVisible();
        await this.recibo.getByRole('button', { name: 'Cancelar venda' }).click();

        await expect(this.dialogoCancelar).toBeVisible();
        await this.dialogoCancelar.locator('[data-cancelar-venda-motivo]').fill(motivo);
        await this.dialogoCancelar.locator('[data-cancelar-venda-confirmar]').click();
        await expect(this.mensagem).toContainText(/Venda #\d+ cancelada/);
    }
}
