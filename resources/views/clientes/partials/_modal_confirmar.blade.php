{{-- Card de confirmação genérico (substitui o window.confirm() do
     navegador), no padrão .dialogo-confirmar do sistema (app.css). Título,
     texto e o rótulo do botão são preenchidos via JS antes de abrir (função
     `confirmar()` de clientes.js, vendas.js e configuracoes.js). --}}
<div class="modal-overlay modal-overlay--confirmar" data-modal-confirmar hidden>
    <div class="dialogo-confirmar" role="alertdialog" aria-modal="true" aria-labelledby="modal-confirmar-titulo" aria-describedby="modal-confirmar-texto">
        <div class="dialogo-confirmar__cabecalho">
            <span class="dialogo-confirmar__icone" aria-hidden="true"><i class="bi bi-exclamation-triangle-fill"></i></span>
            <h2 class="dialogo-confirmar__titulo" id="modal-confirmar-titulo" data-confirmar-titulo>Tem certeza?</h2>
        </div>
        <p class="dialogo-confirmar__texto" id="modal-confirmar-texto" data-confirmar-texto></p>
        <div class="dialogo-confirmar__acoes">
            <button type="button" class="botao botao--neutro" data-confirmar-cancelar>Voltar</button>
            <button type="button" class="botao botao--perigo" data-confirmar-ok>Confirmar</button>
        </div>
    </div>
</div>
