// Funcionalidade 2: Aluguel de mesas (reservas)
//
// Regras cobertas: reserva com valor calculado pela mesa, conflito de
// horário na mesma mesa, série semanal, cancelamento de "esta e as
// próximas" datas e pagamento da reserva pela Nova venda.
import { test, expect } from '@playwright/test';
import { Api, unico } from './support/api.js';
import { daquiA, diaMes, somarDias } from './support/datas.js';
import { TelaAlugueis } from './paginas/TelaAlugueis.js';
import { TelaVendas } from './paginas/TelaVendas.js';

test.describe('Aluguel de mesas', () => {
    test('reserva uma mesa e calcula o valor pelo preço da hora', async ({ page }) => {
        const api = new Api(page);
        const alugueis = new TelaAlugueis(page);
        const mesa = await api.criarMesa({ precoHora: 20 });
        const dia = daquiA(10);
        const grupo = `Grupo ${unico()}`;

        await alugueis.abrirAgenda(dia);
        await alugueis.preencher({ mesa: mesa.nome, data: dia, inicio: '18:00', duracao: '3h', responsavel: grupo });

        // 3h × R$ 20,00/h
        await expect(alugueis.valor).toHaveValue('60,00');
        await alugueis.form.locator('[data-aluguel-salvar]').click();

        await expect(alugueis.mensagem).toContainText(`${mesa.nome} reservada para ${diaMes(dia)} às 18:00.`);
        const cartao = alugueis.cartao(grupo);
        await expect(cartao).toContainText('18:00');
        await expect(cartao).toContainText('até 21:00');
        await expect(cartao).toContainText('R$ 60,00');
        await expect(cartao).toContainText('Agendado');
    });

    test('recusa reserva que bate com outra na mesma mesa', async ({ page }) => {
        const api = new Api(page);
        const alugueis = new TelaAlugueis(page);
        const mesa = await api.criarMesa();
        const dia = daquiA(11);
        await api.criarAluguel({ mesaId: mesa.id, data: dia, inicio: '18:00', fim: '21:00', responsavel: 'Primeiro grupo' });

        await alugueis.abrirAgenda(dia);
        // 20:00–22:00 sobrepõe 18:00–21:00
        await alugueis.reservar({ mesa: mesa.nome, data: dia, inicio: '20:00', duracao: '2h', responsavel: 'Segundo grupo' });

        await expect(alugueis.errosDoForm).toBeVisible();
        await expect(alugueis.errosDoForm).toContainText(`${mesa.nome} já está reservada em ${diaMes(dia)} das 18:00 às 21:00`);

        await page.reload();
        await expect(alugueis.cartao(mesa.nome)).toHaveCount(1);
        await expect(alugueis.cartao('Segundo grupo')).toHaveCount(0);
    });

    test('série semanal: cria uma reserva por semana e cancela esta e as próximas', async ({ page }) => {
        const api = new Api(page);
        const alugueis = new TelaAlugueis(page);
        const mesa = await api.criarMesa();
        const grupo = `Liga ${unico()}`;
        const semanas = [0, 1, 2, 3].map((n) => somarDias(daquiA(12), 7 * n));

        await alugueis.abrirAgenda(semanas[0]);
        await alugueis.preencher({
            mesa: mesa.nome, data: semanas[0], inicio: '19:00', duracao: '2h', responsavel: grupo, toda_semana_ate: semanas[3],
        });
        await expect(alugueis.dicaRepeticao).toContainText('4 datas');
        await alugueis.form.locator('[data-aluguel-salvar]').click();
        await expect(alugueis.mensagem).toContainText(`4 datas reservadas`);

        // uma reserva em cada semana
        for (const dia of semanas) {
            await alugueis.abrirAgenda(dia);
            await expect(alugueis.cartao(grupo)).toContainText('Agendado');
        }

        // cancela a partir da 2ª semana
        await alugueis.abrirAgenda(semanas[1]);
        await alugueis.abrirReserva(grupo);
        await expect(alugueis.detalhes.locator('[data-reserva-serie]')).toContainText('data 2 de 4');
        await alugueis.cancelarReservaAberta('proximos');
        await expect(alugueis.mensagem).toContainText('3 datas canceladas.');

        const esperado = ['Agendado', 'Cancelado', 'Cancelado', 'Cancelado'];
        for (const [i, dia] of semanas.entries()) {
            await alugueis.abrirAgenda(dia);
            await expect(alugueis.cartao(grupo).locator('.aluguel-status')).toHaveText(esperado[i]);
        }
    });

    test('registrar pagamento leva a reserva para a venda e a marca como paga', async ({ page }) => {
        const api = new Api(page);
        const alugueis = new TelaAlugueis(page);
        const vendas = new TelaVendas(page);
        const mesa = await api.criarMesa();
        const dia = daquiA(13);
        const grupo = `Turma ${unico()}`;
        await api.criarAluguel({ mesaId: mesa.id, data: dia, responsavel: grupo, valor: 45 });

        await alugueis.abrirAgenda(dia);
        await alugueis.abrirReserva(grupo);
        await alugueis.detalhes.getByRole('button', { name: 'Registrar pagamento' }).click();

        // a Nova venda abre já com o aluguel no carrinho
        await expect(vendas.modal).toBeVisible();
        await expect(vendas.carrinho.locator('.carrinho__item')).toHaveCount(1);
        await expect(vendas.carrinho).toContainText(grupo);
        await expect(vendas.subtotal).toHaveText('R$ 45,00');

        await vendas.escolherPagamento('Pix');
        await vendas.finalizar();

        await expect(alugueis.cartao(grupo).locator('.aluguel-status')).toHaveText('Pago');
        await alugueis.abrirReserva(grupo);
        await expect(alugueis.detalhes.locator('[data-reserva-ver-venda]')).toContainText(/Pago na venda #\d+/);
    });
});
