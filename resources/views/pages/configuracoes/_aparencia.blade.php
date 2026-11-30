{{-- Tema e tamanho do texto: configurações por aparelho (ficam no
     navegador, ver app.js). Salvam na hora, sem botão. --}}
<section class="config-secao" id="aparencia" aria-labelledby="titulo-aparencia">
    <header class="config-secao__cabecalho">
        <span class="config-secao__icone" aria-hidden="true"><i class="bi bi-circle-half"></i></span>
        <div>
            <h2 id="titulo-aparencia">Aparência</h2>
            <p>Vale só para este aparelho — cada computador ou celular escolhe o seu.</p>
        </div>
    </header>

    <div class="config-card">
        <div class="config-linha">
            <div class="config-linha__texto">
                <strong>Tema</strong>
                <span>Claro, escuro ou igual ao do aparelho.</span>
            </div>
            <div class="theme-switch" role="radiogroup" aria-label="Tema do site" data-theme-switch>
                <label>
                    <input type="radio" name="tema" value="claro">
                    <i class="bi bi-sun-fill" aria-hidden="true"></i> Claro
                </label>
                <label>
                    <input type="radio" name="tema" value="escuro">
                    <i class="bi bi-moon-fill" aria-hidden="true"></i> Escuro
                </label>
                <label>
                    <input type="radio" name="tema" value="sistema">
                    <i class="bi bi-circle-half" aria-hidden="true"></i> Automático
                </label>
            </div>
        </div>

        {{-- Letras maiores para quem enxerga melhor assim: aumenta todo o
             texto do sistema (variável --escala-texto, app.css) --}}
        <div class="config-linha">
            <div class="config-linha__texto">
                <strong>Tamanho do texto</strong>
                <span>Deixa todas as letras do sistema maiores neste aparelho.</span>
            </div>
            <div class="theme-switch" role="radiogroup" aria-label="Tamanho do texto" data-texto-switch>
                <label>
                    <input type="radio" name="texto" value="normal">
                    <span class="texto-amostra texto-amostra--normal" aria-hidden="true">A</span> Normal
                </label>
                <label>
                    <input type="radio" name="texto" value="grande">
                    <span class="texto-amostra texto-amostra--grande" aria-hidden="true">A</span> Grande
                </label>
                <label>
                    <input type="radio" name="texto" value="maior">
                    <span class="texto-amostra texto-amostra--maior" aria-hidden="true">A</span> Muito grande
                </label>
            </div>
        </div>
    </div>
</section>
