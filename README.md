<div align="center">

<img src="public/images/logo-popstop.svg" alt="PopStop" width="170">

# PopStop · Sistema de Gestão

**Vendas, aluguel de mesas, estoque, clientes e campeonatos num só lugar.**

Sistema web de gestão interna desenvolvido para a loja **PopStop**.

![TCC](https://img.shields.io/badge/TCC-ETEC%20Sales%20Gomes-B20000?style=for-the-badge)
![Curso](https://img.shields.io/badge/Curso-Desenvolvimento%20de%20Sistemas-1F4E8C?style=for-the-badge)
![Testes](https://img.shields.io/badge/Testes-133%20%2B%2010%20e2e-2EAD33?style=for-the-badge)

<br>

<img src="https://skillicons.dev/icons?i=php,laravel,mysql,html,css,js,vite,bootstrap,nodejs,git,github,vscode&perline=12" alt="Tecnologias usadas">

</div>

---

## 📑 Sumário

- [Sobre o projeto](#-sobre-o-projeto)
- [Equipe](#-equipe)
- [Funcionalidades](#-funcionalidades)
- [Tecnologias](#-tecnologias)
- [Como rodar](#-como-rodar)
- [Primeiro acesso](#-primeiro-acesso)
- [Testes](#-testes)
- [Segurança](#-segurança)
- [Estrutura do projeto](#-estrutura-do-projeto)

## 🎯 Sobre o projeto

A **PopStop** é uma loja de jogos de cartas colecionáveis, com mesas para
jogar no local e campeonatos. O controle de vendas, reservas de mesa,
estoque e créditos dos clientes era feito à mão ou em planilhas soltas.

Este sistema foi desenvolvido como **Trabalho de Conclusão de Curso (TCC)
do curso técnico em Desenvolvimento de Sistemas da ETEC Sales Gomes** para
resolver isso. A equipe da loja usa o sistema no balcão, pelo computador ou
pelo celular, e cada pessoa entra com a sua própria conta.

## 👥 Equipe

<table>
  <tr>
    <td align="center" width="200"><b>Guilherme Soares</b><br><sub>Desenvolvimento</sub></td>
    <td align="center" width="200"><b>Maria Garcez</b><br><sub>Desenvolvimento</sub></td>
    <td align="center" width="200"><b>Leonardo Pedroso</b><br><sub>Desenvolvimento</sub></td>
  </tr>
</table>

**Orientador:** Felipe Vieira<br>
**Curso:** Técnico em Desenvolvimento de Sistemas · ETEC Sales Gomes

## ✨ Funcionalidades

| Módulo | O que faz |
|---|---|
| 🏠 **Início** | Painel do dia: vendido hoje x ontem, mesas reservadas, estoque baixo, próximos campeonatos e últimas vendas |
| 🛒 **Vendas** | Carrinho com produtos, cartas avulsas e aluguéis; pagamento em dinheiro, Pix, cartão de crédito ou débito e créditos do cliente; cancelamento com estorno automático |
| 🎲 **Aluguel de mesas** | Agenda semanal com quadro de ocupação, reservas recorrentes (toda semana), bloqueio de horários em conflito e cobrança pela hora |
| 📦 **Estoque** | Produtos e cartas avulsas com foto, ajuste de quantidade, histórico de movimentações, alerta de estoque mínimo e arquivamento |
| 🧑‍🤝‍🧑 **Clientes** | Cadastro com foto e WhatsApp, saldo de créditos com extrato e **validade de 1 ano** (gasta primeiro o que vence antes), inativação e exportação |
| 🏆 **Campeonatos** | Ligas, Challenges, Cups, pré-lançamentos e tipos criados pela loja; inscrições, pagamento, checklist de eventos oficiais e premiação de 1º a 3º lugar em créditos |
| ⚙️ **Configurações** | Dados e logo da loja, horário de funcionamento, regras de vendas e aluguéis, categorias, jogos, contas da equipe, tema claro/escuro, log de atividades e exportação em planilha (.xlsx) |

Também há uma **busca geral** (`Ctrl+K`) por clientes, produtos, cartas,
vendas e campeonatos, e o layout se adapta ao celular, com uma barra de
navegação inferior.

📲 **Funciona como app (PWA):** dá para instalar o sistema na tela inicial
do celular ou do computador e abrir em janela própria, sem a barra do
navegador. No Android e no Chrome/Edge do computador: menu **Instalar app**.
No iPhone (Safari): **Compartilhar > Adicionar à Tela de Início**. Sem
internet aparece a tela "Sem conexão": vendas, estoque e saldos nunca ficam
guardados no aparelho, sempre vêm atualizados do servidor.

## 🧰 Tecnologias

| | Ferramenta | Uso no projeto |
|:-:|---|---|
| | **Back-end** | |
| <img src="https://cdn.jsdelivr.net/gh/devicons/devicon/icons/php/php-original.svg" width="32"> | [PHP 8.2+](https://www.php.net/) | Linguagem do servidor |
| <img src="https://cdn.jsdelivr.net/gh/devicons/devicon/icons/laravel/laravel-original.svg" width="32"> | [Laravel 12](https://laravel.com/) | Framework: rotas, banco, login, validação e telas |
| <img src="https://cdn.jsdelivr.net/gh/devicons/devicon/icons/mysql/mysql-original.svg" width="32"> | [MySQL](https://www.mysql.com/) / <img src="https://cdn.jsdelivr.net/gh/devicons/devicon/icons/mariadb/mariadb-original.svg" width="16"> [MariaDB](https://mariadb.org/) | Banco de dados |
| <img src="https://cdn.jsdelivr.net/gh/devicons/devicon/icons/composer/composer-original.svg" width="32"> | [Composer](https://getcomposer.org/) | Dependências PHP |
| | **Front-end** | |
| <img src="https://cdn.jsdelivr.net/gh/devicons/devicon/icons/html5/html5-original.svg" width="32"> | HTML + [Blade](https://laravel.com/docs/blade) | Estrutura das telas |
| <img src="https://cdn.jsdelivr.net/gh/devicons/devicon/icons/css3/css3-original.svg" width="32"> | CSS | Visual próprio, com tema claro e escuro |
| <img src="https://cdn.jsdelivr.net/gh/devicons/devicon/icons/javascript/javascript-original.svg" width="32"> | JavaScript puro | Interações das telas, sem framework |
| <img src="https://cdn.jsdelivr.net/gh/devicons/devicon/icons/vitejs/vitejs-original.svg" width="32"> | [Vite 8](https://vitejs.dev/) | Gera os arquivos finais de CSS e JS |
| <img src="https://cdn.jsdelivr.net/gh/devicons/devicon/icons/bootstrap/bootstrap-original.svg" width="32"> | [Bootstrap Icons](https://icons.getbootstrap.com/) | Ícones da interface (com a fonte [Inter](https://rsms.me/inter/)) |
| | **Testes** | |
| 🧪 | [PHPUnit 11](https://phpunit.de/) | 140 testes automatizados das regras e das telas |
| <img src="https://cdn.jsdelivr.net/gh/devicons/devicon/icons/playwright/playwright-original.svg" width="32"> | [Playwright](https://playwright.dev/) | Testes de ponta a ponta no navegador, com vídeo |
| <img src="https://cdn.jsdelivr.net/gh/devicons/devicon/icons/sqlite/sqlite-original.svg" width="32"> | [SQLite](https://www.sqlite.org/) | Banco separado, usado só nos testes |
| | **Ambiente** | |
| <img src="https://cdn.simpleicons.org/xampp" width="32"> | [XAMPP](https://www.apachefriends.org/) | Apache, MariaDB e PHP no computador |
| <img src="https://cdn.jsdelivr.net/gh/devicons/devicon/icons/nodejs/nodejs-original.svg" width="32"> | [Node.js](https://nodejs.org/) + npm | Vite e Playwright |
| <img src="https://cdn.jsdelivr.net/gh/devicons/devicon/icons/git/git-original.svg" width="32"> | [Git](https://git-scm.com/) | Controle de versões |
| <img src="https://skillicons.dev/icons?i=github" width="32"> | [GitHub](https://github.com/) | Repositório e revisão do código |
| <img src="https://cdn.jsdelivr.net/gh/devicons/devicon/icons/vscode/vscode-original.svg" width="32"> | [Visual Studio Code](https://code.visualstudio.com/) | Editor de código |

## 🚀 Como rodar

**Pré-requisitos:** PHP 8.2+ com a extensão `zip`, Composer, Node.js 20+ e
MySQL/MariaDB. O XAMPP já traz PHP e MariaDB.

```bash
# 1. dependências
composer install
npm install
npm run build

# 2. configuração
cp .env.example .env        # ajuste DB_DATABASE, DB_USERNAME e DB_PASSWORD
php artisan key:generate

# 3. banco e arquivos
php artisan migrate
php artisan storage:link

# 4. iniciar
php artisan serve           # abre em http://127.0.0.1:8000
```

> [!NOTE]
> Antes do `migrate`, crie no MySQL o banco informado em `DB_DATABASE`
> (padrão: `popstop_gestao`).

Os créditos vencidos são baixados no primeiro acesso de cada dia. Num
servidor, a baixa também pode ser agendada no cron com
`php artisan schedule:run`.

### Colocar no ar (hospedagem)

1. O domínio precisa apontar para a pasta **`public/`** (nunca para a raiz do
   projeto) e ter **HTTPS**, que também é exigido para instalar o app.
2. Copie [`.env.production.example`](.env.production.example) para `.env` e
   preencha. Ele já vem com `APP_DEBUG=false` e `CODIGO_INSTALACAO`
   obrigatório.
3. `composer install --no-dev --optimize-autoloader`, depois
   `php artisan storage:link` e
   `php artisan config:cache && php artisan route:cache && php artisan view:cache`.
4. Cron: `* * * * * php artisan schedule:run`.
5. Abra o site e conclua a **Instalação do sistema** com o código definido.
6. Configure um backup diário do banco e da pasta `storage/app/public` (fotos).

A pasta `public/build` já vai no Git, então a hospedagem não precisa de
Node.js.

## 🔑 Primeiro acesso

Sem nenhum administrador, o sistema abre a tela **Instalação do sistema**.
Ela cria as tabelas e a conta do administrador e depois fecha de vez. Se
`CODIGO_INSTALACAO` estiver preenchido no `.env`, a tela pede esse código.
No ar (`APP_ENV=production`), o código é obrigatório: sem ele a tela fica
travada.
O administrador também pode ser criado pelo terminal:

```bash
php artisan loja:criar-admin
```

Depois disso, o administrador cria as contas da equipe em **Configurações >
Usuários**. Cada pessoa recebe uma senha provisória e precisa trocá-la no
primeiro acesso.

Ao instalar uma versão nova com mudanças no banco, rode
`php artisan migrate` ou use **Configurações > Dados > Atualizar banco**.

## 🧪 Testes

### Testes automatizados (PHPUnit)

```bash
php artisan test
```

Eles usam um banco SQLite em memória, então o banco do dia a dia não é
tocado.

### Testes de ponta a ponta (Playwright)

Testam o sistema pelo navegador, como alguém usando no balcão: **Nova
venda** (`e2e/vendas.spec.js`) e **Aluguel de mesas** (`e2e/alugueis.spec.js`).

```bash
# primeira vez
npx playwright install chromium
npm run build
```

| Comando | O que faz |
|---|---|
| `npm run e2e` | roda todos os testes sem abrir o navegador |
| `npm run e2e:ver` | roda com o navegador aberto na tela |
| `npm run e2e:ui` | modo interativo: escolher, repetir e inspecionar testes |
| `npm run e2e:relatorio` | abre o relatório com vídeos, screenshots e traces |

Para gravar uma apresentação mais devagar: `$env:SLOWMO=600; npm run e2e:ver`
(PowerShell) ou `SLOWMO=600 npm run e2e:ver` (Git Bash).

<details>
<summary>Como os testes de ponta a ponta funcionam</summary>

- Não mexem no banco MySQL: o Playwright sobe o sistema na porta 8010 com
  `APP_ENV=e2e` (arquivo `.env.e2e`, criado sozinho) e um banco SQLite próprio
  (`database/e2e.sqlite`), recriado a cada execução.
- `e2e/preparacao.setup.js` entra no sistema uma vez e guarda a sessão.
- Cada teste prepara seus dados pelas rotas do sistema (`e2e/support/api.js`),
  faz a ação pela tela (page objects em `e2e/paginas/`) e confere o resultado
  na tela e no banco.
- As evidências ficam em `e2e/resultados/` (um vídeo por teste) e o relatório
  em `e2e/relatorio/index.html`.

</details>

📄 O relatório de testes entregue está em
[`docs/relatorio-de-testes-2026-10-08.pdf`](docs/relatorio-de-testes-2026-10-08.pdf).

## 🔒 Segurança

- Todo o sistema exige login. Não há cadastro público: as contas são criadas
  pelo administrador.
- O login tem limite de tentativas por usuário e por IP, e trocar a senha
  encerra as sessões nos outros aparelhos.
- Vendas, estornos e créditos são gravados numa única transação, com o
  registro travado enquanto é alterado. Preço e estoque sempre vêm do banco,
  nunca do navegador.
- Os uploads aceitam só imagens, e as planilhas exportadas não executam
  fórmulas.
- Cabeçalhos de segurança em todas as respostas: o sistema não abre dentro
  de outros sites (proteção contra clickjacking), o navegador não executa
  arquivos com tipo trocado e o servidor não revela a versão do PHP. No ar,
  com HTTPS, o navegador nunca mais abre o sistema por `http://`.
- Nenhum arquivo é carregado de sites externos: fonte e ícones são servidos
  pelo próprio sistema (`npm run build` copia os ícones para
  `public/vendor/`).
- A tela de instalação exige `CODIGO_INSTALACAO` quando o sistema está no ar.
- O `.env`, que tem a senha do banco, fica fora do Git.
- `composer audit` e `npm audit` sem vulnerabilidades conhecidas (30/11/2026).

## 📁 Estrutura do projeto

```
app/
├── Console/Commands/   comandos (criar admin, expirar créditos)
├── Http/Controllers/   um controller por módulo (vendas, estoque, clientes...)
├── Http/Requests/      validação dos formulários
├── Models/             tabelas do banco e regras de negócio
└── Services/           vendas, configurações e instalação
database/migrations/    estrutura do banco
resources/
├── views/              telas (Blade)
├── css/                estilos de cada módulo
└── js/                 comportamento das telas
routes/                 rotas (login, instalação e sistema)
tests/Feature/          testes PHPUnit
e2e/                    testes Playwright
```

---

<div align="center">

**PopStop · Sistema de Gestão**

Trabalho de Conclusão de Curso · Técnico em Desenvolvimento de Sistemas<br>
**ETEC Sales Gomes**

Guilherme Soares · Maria Garcez · Leonardo Pedroso<br>
Orientador: Felipe Vieira

</div>
