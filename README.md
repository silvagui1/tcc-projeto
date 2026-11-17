# Sistema interno da loja (ArtPlay)

Sistema de gestão para uso da equipe da loja: vendas, aluguel de mesas,
estoque (produtos e cartas avulsas), clientes e créditos, campeonatos e
configurações. Feito em Laravel 10 (PHP 8.1+), MySQL e JavaScript puro
(Vite).

## Rodar no computador (XAMPP)

```bash
composer install
npm install && npm run build
cp .env.example .env        # ajuste DB_DATABASE / DB_USERNAME / DB_PASSWORD
php artisan key:generate
php artisan migrate
php artisan storage:link
php artisan loja:criar-admin   # ou abra o site: sem admin, ele mostra a tela /instalar
```

Testes: `php artisan test`.

## Testes de ponta a ponta (Playwright)

Testam o sistema pelo navegador, como alguém usando no balcão: as
funcionalidades **Nova venda** (`e2e/vendas.spec.js`) e **Aluguel de mesas**
(`e2e/alugueis.spec.js`). Cada teste grava vídeo, screenshot e trace.

Primeira vez:

```bash
npm install
npx playwright install chromium
npm run build
```

Rodar:

| Comando | O que faz |
|---|---|
| `npm run e2e` | roda todos os testes sem abrir o navegador |
| `npm run e2e:ver` | roda com o navegador aberto na tela |
| `npm run e2e:ui` | abre o modo interativo (escolher, repetir e inspecionar testes) |
| `npm run e2e:relatorio` | abre o relatório HTML com vídeos, screenshots e traces |
| `npx playwright test e2e/vendas.spec.js` | roda só um arquivo |
| `npx playwright test -g "créditos"` | roda só os testes com "créditos" no nome |

Para gravar a apresentação mais devagar: `$env:SLOWMO=600; npm run e2e:ver`
(PowerShell) ou `SLOWMO=600 npm run e2e:ver` (Git Bash).

Como funciona:

- os testes **não mexem no banco MySQL do dia a dia**: o Playwright sobe o
  sistema na porta 8010 com `APP_ENV=e2e` (arquivo `.env.e2e`, criado sozinho)
  e um banco SQLite próprio (`database/e2e.sqlite`), recriado a cada execução
  com só a conta do `E2eSeeder`;
- `e2e/preparacao.setup.js` entra no sistema uma vez e guarda a sessão;
- cada teste cria seus próprios dados pela API do sistema (`e2e/support/api.js`),
  faz a ação pela tela (page objects em `e2e/paginas/`) e confere o resultado na
  tela e no banco;
- evidências em `e2e/resultados/` (um `video.webm` por teste) e relatório em
  `e2e/relatorio/index.html`.

## Publicar no InfinityFree

A hospedagem não tem terminal, composer nem link simbólico. Por isso:

1. No computador, gere o pacote:

   ```bash
   npm run build
   php artisan loja:pacote-infinityfree
   ```

   O comando pergunta o endereço do site e os dados do MySQL (painel do
   InfinityFree > MySQL Databases) e monta `dist/infinityfree/htdocs/` com:
   - o conteúdo de `public/` na raiz;
   - o restante do sistema em `htdocs/sistema/` (bloqueado para o navegador),
     com `vendor/` sem pacotes de desenvolvimento e um `.env` de produção com
     chave nova;
   - `htdocs/storage/` como pasta real dos uploads.

2. Envie o conteúdo de `dist/infinityfree/htdocs/` para a pasta `htdocs` da
   hospedagem por FTP.

3. Abra o site. A tela **Instalação do sistema** pede o código de instalação
   (mostrado pelo comando e salvo em `dist/infinityfree/LEIA-ME.txt`), cria as
   tabelas e a conta do administrador. Depois disso ela fecha de vez.

Nome, usuário e senha de cada pessoa são trocados em **Configurações > Sua
conta**. Ao publicar uma versão nova com mudanças no banco, use
**Configurações > Dados > Atualizar banco**.

> `dist/` e `.env` estão no `.gitignore`: eles têm a senha do banco.
