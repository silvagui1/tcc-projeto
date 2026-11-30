// Funcionalidade 1: Nova venda (PDV)
//
// Regras cobertas: baixa de estoque, limite do estoque no carrinho,
// pagamento com créditos do cliente (parcial e total) e cancelamento com
// devolução de estoque e créditos.
import { test, expect } from '@playwright/test';
import { Api, unico } from './support/api.js';
import { TelaVendas } from './paginas/TelaVendas.js';

test.describe('Nova venda', () => {
    test('venda em dinheiro baixa o estoque do produto', async ({ page }) => {
        const api = new Api(page);
        const vendas = new TelaVendas(page);
        const produto = await api.criarProduto({ nome: `Refrigerante ${unico()}`, preco: 12.5, quantidade: 5 });

        await vendas.abrir();
        await vendas.novaVenda();
        await vendas.adicionarProduto(produto.nome, 2);

        await expect(vendas.itemDoCarrinho(produto.nome).locator('.stepper__valor')).toHaveText('2');
        await expect(vendas.subtotal).toHaveText('R$ 25,00');
        await expect(vendas.botaoFinalizar).toBeDisabled();
        await expect(vendas.dica).toHaveText('Escolha a forma de pagamento.');

        await vendas.escolherPagamento('Dinheiro');
        await expect(vendas.dica).toHaveText('R$ 25,00 em Dinheiro.');
        await vendas.finalizar();

        await expect(vendas.mensagem).toContainText('R$ 25,00');
        await expect(vendas.linhaDaVenda(produto.nome).first()).toContainText('Dinheiro');
        expect((await api.produto(produto.nome)).estoque).toBe(3);
    });

    test('não deixa vender mais do que há em estoque', async ({ page }) => {
        const api = new Api(page);
        const vendas = new TelaVendas(page);
        const produto = await api.criarProduto({ nome: `Booster ${unico()}`, preco: 30, quantidade: 1 });

        await vendas.abrir();
        await vendas.novaVenda();
        await vendas.adicionarProduto(produto.nome, 2);

        await expect(vendas.mensagem).toContainText(`Só há 1 de “${produto.nome}” em estoque.`);
        const item = vendas.itemDoCarrinho(produto.nome);
        await expect(item.locator('.stepper__valor')).toHaveText('1');
        await expect(item.getByRole('button', { name: `Aumentar quantidade de ${produto.nome}` })).toBeDisabled();
        await expect(vendas.subtotal).toHaveText('R$ 30,00');
    });

    test('créditos do cliente pagam parte e o resto vai no Pix', async ({ page }) => {
        const api = new Api(page);
        const vendas = new TelaVendas(page);
        const produto = await api.criarProduto({ nome: `Deck ${unico()}`, preco: 50 });
        const cliente = await api.criarCliente({ nome: `Ana ${unico()}`, creditos: 20 });

        await vendas.abrir();
        await vendas.novaVenda();
        await vendas.adicionarProduto(produto.nome);
        await vendas.escolherCliente(cliente.nome);
        await vendas.usarCreditos();

        await expect(vendas.creditos).toHaveText('− R$ 20,00');
        await expect(vendas.totalAPagar).toHaveText('R$ 30,00');
        await expect(vendas.dica).toHaveText('Escolha como o restante será pago.');

        await vendas.escolherPagamento('Pix');
        await vendas.finalizar();

        expect((await api.cliente(cliente.nome)).creditos).toBe(0);
        expect((await api.produto(produto.nome)).estoque).toBe(9);
    });

    test('créditos que cobrem tudo dispensam a forma de pagamento', async ({ page }) => {
        const api = new Api(page);
        const vendas = new TelaVendas(page);
        const produto = await api.criarProduto({ nome: `Sleeve ${unico()}`, preco: 15 });
        const cliente = await api.criarCliente({ nome: `Bruno ${unico()}`, creditos: 40 });

        await vendas.abrir();
        await vendas.novaVenda();
        await vendas.adicionarProduto(produto.nome);
        await vendas.escolherCliente(cliente.nome);
        await vendas.usarCreditos();

        await expect(vendas.totalAPagar).toHaveText('R$ 0,00');
        await expect(vendas.formasPagamento).toBeHidden();
        await expect(vendas.avisoPagoComCreditos).toBeVisible();
        await vendas.finalizar();

        expect((await api.cliente(cliente.nome)).creditos).toBe(25);
    });

    test('cancelar a venda devolve o estoque e os créditos', async ({ page }) => {
        const api = new Api(page);
        const vendas = new TelaVendas(page);
        const produto = await api.criarProduto({ nome: `Dado ${unico()}`, preco: 8, quantidade: 4 });
        const cliente = await api.criarCliente({ nome: `Carla ${unico()}`, creditos: 10 });

        // vende 3 unidades (R$ 24): R$ 10 em créditos + R$ 14 no débito
        await vendas.abrir();
        await vendas.novaVenda();
        await vendas.adicionarProduto(produto.nome, 3);
        await vendas.escolherCliente(cliente.nome);
        await vendas.usarCreditos();
        await vendas.escolherPagamento('Débito');
        await vendas.finalizar();

        expect((await api.produto(produto.nome)).estoque).toBe(1);
        expect((await api.cliente(cliente.nome)).creditos).toBe(0);

        await vendas.cancelarVenda(produto.nome, 'Cliente desistiu da compra');

        await expect(vendas.linhaDaVenda(produto.nome).first()).toContainText('Cancelada');
        expect((await api.produto(produto.nome)).estoque).toBe(4);
        expect((await api.cliente(cliente.nome)).creditos).toBe(10);
    });
});
