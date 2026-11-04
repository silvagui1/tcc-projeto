{{-- Confirmação antes de enviar um form com data-confirmar="texto" (ver
     campeonatos.js). Título e botão podem vir do form em
     data-confirmar-titulo e data-confirmar-sim. Card padrão
     .dialogo-confirmar (app.css), com o selo de aviso: confirma, não apaga. --}}
<dialog class="dialogo-confirmar champ-dialog" id="dialog-confirmar" data-champ-confirmar aria-labelledby="dialog-confirmar-titulo">
    <div class="dialogo-confirmar__cabecalho">
        <span class="dialogo-confirmar__icone dialogo-confirmar__icone--aviso" aria-hidden="true"><i class="bi bi-question-lg"></i></span>
        <h2 class="dialogo-confirmar__titulo" id="dialog-confirmar-titulo" data-confirmar-titulo>Confirmar?</h2>
    </div>
    <p class="dialogo-confirmar__texto" data-confirmar-texto></p>

    <div class="dialogo-confirmar__acoes">
        <button type="button" class="botao botao--neutro" data-dialog-fechar>Voltar</button>
        <button type="button" class="botao botao--principal" data-confirmar-sim>Confirmar</button>
    </div>
</dialog>
