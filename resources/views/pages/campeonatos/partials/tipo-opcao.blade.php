{{-- Uma opção do seletor de tipo do pop-up de criar/editar. Também é
     devolvida pelo CampeonatoController::salvarTipo ao cadastrar um tipo
     novo (o campeonatos.js põe na lista e já marca).
     data-jogos: chaves dos jogos em que o tipo vale (vazio = todos) — o JS
     esconde os tipos que não valem para o jogo escolhido.
     Parâmetros: $chave, $infoTipo (TipoCampeonato::todos()[chave]), $marcado. --}}
<label class="champ-segmento champ-segmento--tipo" data-tipo-opcao
       data-jogos="{{ implode(' ', $infoTipo['jogos']) }}"
       @if (isset($jogoAtual) && $infoTipo['jogos'] !== [] && ! in_array($jogoAtual, $infoTipo['jogos'], true)) hidden @endif
       @unless ($infoTipo['padrao']) data-tipo-apagar-url="{{ route('campeonatos.tipos.apagar', $infoTipo['id']) }}" @endunless>
    <input type="radio" name="tipo" value="{{ $chave }}" @checked($marcado) data-tipo-radio
           data-oficial="{{ $infoTipo['oficial'] ? '1' : '' }}"
           data-rotulo="{{ $infoTipo['rotulo'] }}"
           data-descricao="{{ \App\Models\TipoCampeonato::descricao($infoTipo) }}">
    <span>
        <i class="bi {{ $infoTipo['icone'] }}" aria-hidden="true"></i>{{ $infoTipo['rotulo'] }}
        @if ($infoTipo['jogos'] !== [])
            <small class="champ-segmento__jogos" title="Só para {{ collect($infoTipo['jogos'])->map(fn ($j) => \App\Models\JogoCarta::nomeDe($j))->join(', ') }}">
                {{ count($infoTipo['jogos']) === 1 ? \App\Models\JogoCarta::nomeDe($infoTipo['jogos'][0]) : count($infoTipo['jogos']).' jogos' }}
            </small>
        @endif
    </span>
</label>
