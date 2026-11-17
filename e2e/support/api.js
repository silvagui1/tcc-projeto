// Atalhos para preparar e conferir dados pelas rotas do próprio sistema,
// sem passar pelas telas. Assim cada teste exercita na tela só o que ele
// está testando ("Arrange" pela API, "Act" pela tela, "Assert" nos dois).
//
// Usa o page.request, que compartilha os cookies (sessão) com o navegador.
// O Laravel exige o token CSRF em POST/PUT: ele vai no cabeçalho
// X-XSRF-TOKEN, copiado do cookie XSRF-TOKEN (o mesmo que o axios faz).

/** Sufixo único para nomes (produtos, clientes, mesas) de cada teste. */
export function unico() {
    return `${Date.now().toString(36)}${Math.floor(Math.random() * 1000)}`;
}

export class Api {
    /** @param {import('@playwright/test').Page} page */
    constructor(page) {
        this.page = page;
        this.request = page.request;
    }

    async cabecalhos() {
        const cookies = await this.page.context().cookies();
        const xsrf = cookies.find((cookie) => cookie.name === 'XSRF-TOKEN');
        return {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': xsrf ? decodeURIComponent(xsrf.value) : '',
        };
    }

    async get(url) {
        const resposta = await this.request.get(url, { headers: await this.cabecalhos() });
        await this.garantirSucesso(resposta, 'GET', url);
        return resposta.json();
    }

    async post(url, dados) {
        const resposta = await this.request.post(url, { data: dados, headers: await this.cabecalhos() });
        await this.garantirSucesso(resposta, 'POST', url);
        // algumas rotas (ex.: produtos) respondem com redirecionamento para uma página
        return resposta.json().catch(() => null);
    }

    async garantirSucesso(resposta, metodo, url) {
        if (!resposta.ok()) {
            throw new Error(`${metodo} ${url} falhou (${resposta.status()}): ${(await resposta.text()).slice(0, 500)}`);
        }
    }

    // ---- Estoque ---------------------------------------------------------

    async criarCategoria(nome = `Categoria ${unico()}`) {
        const { itens } = await this.post('/config/categorias', { nome });
        return itens.find((categoria) => categoria.nome === nome);
    }

    /** Cria um produto e devolve como ele aparece no catálogo da venda. */
    async criarProduto({ nome = `Produto ${unico()}`, preco = 10, quantidade = 10 } = {}) {
        const categoria = await this.criarCategoria();
        await this.post('/estoque/produtos', { nome, preco, quantidade, categoria_id: categoria.id });
        return this.produto(nome);
    }

    /** Produto como o catálogo da Nova venda mostra (id, preço, estoque). */
    async produto(nome) {
        const itens = await this.get(`/vendas/catalogo?tipo=produto&q=${encodeURIComponent(nome)}`);
        const produto = itens.find((item) => item.nome === nome);
        if (!produto) throw new Error(`Produto "${nome}" não encontrado no catálogo.`);
        return produto;
    }

    // ---- Clientes --------------------------------------------------------

    async criarCliente({ nome = `Cliente ${unico()}`, creditos = 0 } = {}) {
        await this.post('/clientes', { nome, data_nascimento: '1995-05-10', creditos });
        return this.cliente(nome);
    }

    /** Cliente como a busca da venda mostra (id, nome, saldo de créditos). */
    async cliente(nome) {
        const clientes = await this.get(`/vendas/clientes?q=${encodeURIComponent(nome)}`);
        const cliente = clientes.find((item) => item.nome === nome);
        if (!cliente) throw new Error(`Cliente "${nome}" não encontrado.`);
        return cliente;
    }

    // ---- Mesas e aluguéis ------------------------------------------------

    async criarMesa({ nome = `Mesa ${unico()}`, capacidade = 6, precoHora = 20 } = {}) {
        const { mesas } = await this.post('/vendas/mesas', { nome, capacidade, preco_hora: precoHora });
        return mesas.find((mesa) => mesa.nome === nome);
    }

    async criarAluguel({ mesaId, data, inicio = '18:00', fim = '21:00', responsavel, valor = 60, tipoJogo = 'rpg' }) {
        return this.post('/vendas/alugueis', {
            mesa_id: mesaId,
            data,
            hora_inicio: inicio,
            hora_fim: fim,
            responsavel,
            valor,
            tipo_jogo: tipoJogo,
            repetir: 'nao',
        });
    }
}
