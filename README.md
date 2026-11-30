# Sistema interno da loja (PopStop)

Sistema de gestão para uso da equipe da loja: vendas, aluguel de mesas,
estoque (produtos e cartas avulsas), clientes e créditos, campeonatos e
configurações. Feito em Laravel 12 (PHP 8.2+), MySQL e JavaScript puro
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

## Primeiro acesso e atualizações

Sem nenhum administrador, o site abre a tela **Instalação do sistema**: ela
cria as tabelas e a conta do administrador e depois fecha de vez. Se
`CODIGO_INSTALACAO` estiver preenchido no `.env`, a tela pede esse código.

Nome, usuário e senha de cada pessoa são trocados em **Configurações > Sua
conta**. Ao publicar uma versão nova com mudanças no banco, rode
`php artisan migrate` ou use **Configurações > Dados > Atualizar banco**.

> O `.env` está no `.gitignore`: ele tem a senha do banco.
