{{-- Confirmação de cancelamento de reserva. Card padrão .dialogo-confirmar
     (app.css), com uma escolha extra quando a reserva faz parte de uma série
     semanal: só esta data ou esta e as próximas. --}}
<div class="modal-overlay modal-overlay--confirmar" data-modal="cancelar-aluguel" hidden>
    <div class="dialogo-confirmar" role="alertdialog" aria-modal="true" aria-labelledby="cancelar-aluguel-titulo" aria-describedby="cancelar-aluguel-texto">
        <div class="dialogo-confirmar__cabecalho">
            <span class="dialogo-confirmar__icone" aria-hidden="true"><i class="bi bi-calendar-x"></i></span>
            <h2 class="dialogo-confirmar__titulo" id="cancelar-aluguel-titulo">Cancelar reserva?</h2>
        </div>
        <p class="dialogo-confirmar__texto" id="cancelar-aluguel-texto" data-cancelar-aluguel-texto></p>

        <div class="dialogo-confirmar__corpo opcoes-cancelamento" role="radiogroup" aria-label="O que cancelar" data-cancelar-aluguel-opcoes hidden>
            <label class="opcao-cancelamento">
                <input type="radio" name="escopo_cancelamento" value="este" checked>
                <span>
                    <strong>Só esta data</strong>
                    <small data-cancelar-aluguel-este></small>
                </span>
            </label>
            <label class="opcao-cancelamento">
                <input type="radio" name="escopo_cancelamento" value="proximos">
                <span>
                    <strong>Esta e as próximas</strong>
                    <small data-cancelar-aluguel-proximos></small>
                </span>
            </label>
        </div>

        <div class="dialogo-confirmar__acoes">
            <button type="button" class="botao botao--neutro" data-fechar-modal>Voltar</button>
            <button type="button" class="botao botao--perigo" data-cancelar-aluguel-confirmar>Cancelar reserva</button>
        </div>
    </div>
</div>
