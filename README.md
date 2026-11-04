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
