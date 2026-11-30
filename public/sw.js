/*
 * Service worker do PopStop (PWA).
 *
 * Só guarda no aparelho o que é igual para todo mundo e não muda com o uso:
 * CSS/JS gerados pelo Vite (nomes com hash), fontes, ícones e a tela
 * "Sem conexão". As páginas do sistema (vendas, estoque, saldos de
 * clientes...) NUNCA ficam em cache: sempre vêm do servidor, para ninguém
 * ver estoque ou saldo desatualizado nem dados de outra conta.
 *
 * Ao mudar este arquivo, troque a VERSAO para os aparelhos limparem o cache
 * antigo.
 */
const VERSAO = 'popstop-v2';
// caminhos relativos ao sw.js: funciona na raiz do domínio ou numa subpasta
const BASE = new URL('./', self.location).pathname;
const OFFLINE = BASE + 'offline.html';
const PRE_CACHE = [OFFLINE];

self.addEventListener('install', (evento) => {
    evento.waitUntil(
        caches.open(VERSAO)
            .then((cache) => cache.addAll(PRE_CACHE))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (evento) => {
    evento.waitUntil(
        caches.keys()
            .then((nomes) => Promise.all(nomes.filter((n) => n !== VERSAO).map((n) => caches.delete(n))))
            .then(() => self.clients.claim())
    );
});

// arquivos estáticos que nunca mudam de conteúdo com o mesmo endereço
function ehEstatico(url) {
    return url.origin === self.location.origin
        && ['build/assets/', 'icons/', 'vendor/'].some((pasta) => url.pathname.startsWith(BASE + pasta));
}

self.addEventListener('fetch', (evento) => {
    const req = evento.request;
    if (req.method !== 'GET') {
        return;
    }

    // navegação entre páginas: sempre da rede; sem internet, a tela "Sem conexão"
    if (req.mode === 'navigate') {
        evento.respondWith(
            fetch(req).catch(() => caches.match(OFFLINE))
        );
        return;
    }

    const url = new URL(req.url);
    if (ehEstatico(url)) {
        evento.respondWith(
            caches.match(req).then((emCache) => emCache || fetch(req).then((resp) => {
                if (resp.ok) {
                    const copia = resp.clone();
                    caches.open(VERSAO).then((cache) => cache.put(req, copia));
                }
                return resp;
            }))
        );
    }
    // o resto (buscas, listas em JSON, fotos enviadas, planilhas) vai direto
    // para a rede, sem passar pelo cache
});
