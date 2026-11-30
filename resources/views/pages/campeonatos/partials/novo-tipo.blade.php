{{-- "Novo tipo" (dentro do pop-up de criar/editar): cadastra um tipo de
     campeonato que não está na lista, para todos os jogos ou só para os
     marcados. Os campos usam form="champ-sem-envio" (um formulário que não
     existe) para não irem junto com o campeonato: o campeonatos.js envia só
     este pedaço para campeonatos.tipos.store e põe o tipo novo na lista.
     Usa $jogos e $jogoAtual do modal-form. --}}
@php
    $checklistSugerido = ['sancao', 'player_id', 'software', 'resultados'];
@endphp

<div class="champ-novo" id="champ-novo-tipo" data-novo-tipo data-url="{{ route('campeonatos.tipos.store') }}" hidden>
    <div class="champ-novo__topo">
        <strong>Novo tipo de campeonato</strong>
        <button type="button" class="champ-novo__fechar" data-novo-tipo-fechar aria-label="Fechar">
            <i class="bi bi-x-lg" aria-hidden="true"></i>
        </button>
    </div>

    <div class="campo" data-novo-campo="rotulo">
        <label for="champ-novo-tipo-rotulo">Nome do tipo</label>
        <input id="champ-novo-tipo-rotulo" type="text" maxlength="40" form="champ-sem-envio"
               placeholder="Ex.: Commander Night, Treasure Cup" data-novo-tipo-campo="rotulo">
    </div>

    <div class="campo" data-novo-campo="jogos">
        <span class="champ-premios__rotulo">Vale para</span>
        <div class="champ-novo__opcoes" data-novo-tipo-jogos>
            @foreach ($jogos as $jogo => $nomeJogo)
                <label class="champ-segmento">
                    <input type="checkbox" value="{{ $jogo }}" form="champ-sem-envio" data-novo-tipo-jogo @checked($jogo === $jogoAtual)>
                    <span>{{ $nomeJogo }}</span>
                </label>
            @endforeach
        </div>
        <p class="campo__dica">Nenhum marcado = vale para qualquer jogo.</p>
    </div>

    <div class="campo" data-novo-campo="icone">
        <span class="champ-premios__rotulo">Ícone</span>
        <div class="champ-novo__opcoes champ-novo__opcoes--icones">
            @foreach (\App\Models\TipoCampeonato::ICONES as $icone => $nomeIcone)
                <label class="champ-segmento champ-segmento--icone" title="{{ $nomeIcone }}">
                    <input type="radio" name="novo_tipo_icone" value="{{ $icone }}" form="champ-sem-envio" data-novo-tipo-icone @checked($loop->first)>
                    <span><i class="bi {{ $icone }}" aria-hidden="true"></i><span class="sr-only">{{ $nomeIcone }}</span></span>
                </label>
            @endforeach
        </div>
    </div>

    <label class="champ-switch">
        <input type="checkbox" role="switch" form="champ-sem-envio" data-novo-tipo-campo="oficial">
        <span class="champ-switch__trilho" aria-hidden="true"></span>
        <span class="champ-switch__texto">
            <strong>Evento oficial</strong>
            <small>Tem burocracia (sanção, ID de jogador...): o campeonato ganha um checklist.</small>
        </span>
    </label>

    <div class="campo" data-novo-campo="requisitos" data-novo-tipo-requisitos hidden>
        <span class="champ-premios__rotulo">Itens do checklist</span>
        <div class="champ-novo__checklist">
            @foreach (\App\Models\Campeonato::REQUISITOS as $chave => $rotulo)
                <label class="champ-novo__item">
                    <input type="checkbox" value="{{ $chave }}" form="champ-sem-envio" data-novo-tipo-requisito
                           @checked(in_array($chave, $checklistSugerido, true))>
                    <span>{{ $rotulo }}</span>
                </label>
            @endforeach
        </div>
    </div>

    <div class="campo" data-novo-campo="resumo">
        <label for="champ-novo-tipo-resumo">Descrição curta <span class="opcional">(opcional)</span></label>
        <input id="champ-novo-tipo-resumo" type="text" maxlength="160" form="champ-sem-envio"
               placeholder="Ex.: Commander casual, 4 jogadores por mesa" data-novo-tipo-campo="resumo">
    </div>

    <div class="campo" data-novo-campo="estrutura">
        <label for="champ-novo-tipo-estrutura">Estrutura das partidas <span class="opcional">(opcional)</span></label>
        <input id="champ-novo-tipo-estrutura" type="text" maxlength="120" form="champ-sem-envio"
               placeholder="Ex.: Suíço, melhor de 3" data-novo-tipo-campo="estrutura">
    </div>

    <div class="champ-novo__acoes">
        <button type="button" class="botao botao--neutro botao--pequeno" data-novo-tipo-fechar>Cancelar</button>
        <button type="button" class="botao botao--principal botao--pequeno" data-novo-tipo-salvar>
            <i class="bi bi-check-lg" aria-hidden="true"></i>Salvar tipo
        </button>
    </div>
</div>
