// Ambiente isolado dos testes de ponta a ponta.
//
// Os testes NÃO usam o banco MySQL do dia a dia: o sistema sobe com
// APP_ENV=e2e, que faz o Laravel ler o arquivo .env.e2e (gerado aqui na
// primeira execução) e usar um banco SQLite próprio (database/e2e.sqlite),
// recriado do zero a cada rodada.

import { randomBytes } from 'node:crypto';
import { existsSync, mkdirSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';

// os comandos (npm run e2e / npx playwright test) rodam na raiz do projeto
export const RAIZ = process.cwd();
export const PORTA = Number(process.env.E2E_PORTA || 8010);
export const URL_BASE = `http://127.0.0.1:${PORTA}`;

// conta criada pelo database/seeders/E2eSeeder.php
export const USUARIO = 'e2e.admin';
export const SENHA = 'SenhaE2e123';

// sessão salva depois do login, reaproveitada por todos os testes
export const ARQUIVO_SESSAO = join(RAIZ, 'e2e', '.auth', 'admin.json');

const ARQUIVO_ENV = join(RAIZ, '.env.e2e');
const ARQUIVO_BANCO = join(RAIZ, 'database', 'e2e.sqlite');

/** Cria o .env.e2e e o arquivo do banco SQLite, se ainda não existirem. */
export function garantirAmbiente() {
    if (!existsSync(join(RAIZ, 'public', 'build', 'manifest.json'))) {
        throw new Error('Os arquivos do front-end não foram gerados. Rode "npm run build" antes dos testes.');
    }
    if (existsSync(join(RAIZ, 'public', 'hot'))) {
        throw new Error('O "npm run dev" está ligado (existe public/hot). Pare o Vite antes dos testes.');
    }

    if (!existsSync(ARQUIVO_BANCO)) {
        writeFileSync(ARQUIVO_BANCO, '');
    }

    if (!existsSync(ARQUIVO_ENV)) {
        const chave = `base64:${randomBytes(32).toString('base64')}`;
        writeFileSync(ARQUIVO_ENV, [
            '# Gerado pelos testes de ponta a ponta (e2e/support/ambiente.js).',
            '# Pode apagar: ele é recriado na próxima execução.',
            'APP_NAME=ArtPlay',
            'APP_ENV=e2e',
            `APP_KEY=${chave}`,
            'APP_DEBUG=true',
            `APP_URL=${URL_BASE}`,
            'LOG_CHANNEL=single',
            '',
            'DB_CONNECTION=sqlite',
            `DB_DATABASE="${ARQUIVO_BANCO.replace(/\\/g, '/')}"`,
            '',
            'SESSION_DRIVER=file',
            'CACHE_DRIVER=array',
            'QUEUE_CONNECTION=sync',
            'MAIL_MAILER=array',
            'FILESYSTEM_DISK=local',
            'VERIFICAR_INSTALACAO=false',
            'UPLOADS_NA_PASTA_PUBLICA=false',
            '',
        ].join('\n'));
    }

    mkdirSync(dirname(ARQUIVO_SESSAO), { recursive: true });
}
