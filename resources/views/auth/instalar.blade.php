@extends('layouts.acesso')

{{-- Primeiro acesso numa hospedagem sem terminal (ver
     App\Http\Controllers\InstalacaoController): cria as tabelas do banco e a
     conta do administrador. Só abre enquanto não existe nenhum admin. --}}

@section('title', 'Instalação do sistema')

@section('conteudo')
    <header class="login__cabecalho">
        <span class="login__cadeado" aria-hidden="true"><i class="bi bi-rocket-takeoff-fill"></i></span>
        <h2>Instalação do sistema</h2>
        <p>Primeiro acesso: crie a conta do administrador. Com ela você entra no sistema e cria as contas da equipe em Configurações &gt; Usuários.</p>
    </header>

    @include('auth.partials.alertas')

    @if ($faltaCodigo)
        <div class="login__alerta login__alerta--erro" role="alert">
            <i class="bi bi-shield-exclamation" aria-hidden="true"></i>
            <span>
                <strong>Falta o código de instalação.</strong>
                Para ninguém mais criar o administrador antes de você, defina CODIGO_INSTALACAO no arquivo .env da hospedagem e recarregue esta página.
            </span>
        </div>
    @endif

    @if ($erroBanco)
        <div class="login__alerta login__alerta--erro" role="alert">
            <i class="bi bi-database-x" aria-hidden="true"></i>
            <span>
                <strong>O banco de dados não respondeu.</strong>
                Confira DB_HOST, DB_DATABASE, DB_USERNAME e DB_PASSWORD no arquivo .env e recarregue esta página.
                @if ($detalheErroBanco)
                    <small class="login__alerta-detalhe">{{ \Illuminate\Support\Str::limit($detalheErroBanco, 200) }}</small>
                @endif
            </span>
        </div>
    @endif

    <form method="POST" action="{{ route('instalar.salvar') }}" class="login__form" novalidate>
        @csrf

        @if ($pedirCodigo)
            <div class="login__campo">
                <label for="codigo">Código de instalação</label>
                <div class="login__input">
                    <i class="bi bi-shield-lock" aria-hidden="true"></i>
                    <input type="password" id="codigo" name="codigo" autocomplete="off" required autofocus
                           @error('codigo') aria-invalid="true" @enderror>
                </div>
                <small class="login__dica">O valor de CODIGO_INSTALACAO, no arquivo .env da hospedagem.</small>
            </div>
        @endif

        <div class="login__campo">
            <label for="nome">Seu nome</label>
            <div class="login__input">
                <i class="bi bi-person-vcard" aria-hidden="true"></i>
                <input type="text" id="nome" name="nome" value="{{ old('nome') }}" maxlength="80" autocomplete="name" required
                       @unless ($pedirCodigo) autofocus @endunless
                       @error('nome') aria-invalid="true" @enderror>
            </div>
        </div>

        <div class="login__campo">
            <label for="usuario">Usuário para entrar</label>
            <div class="login__input">
                <i class="bi bi-person" aria-hidden="true"></i>
                <input type="text" id="usuario" name="usuario" value="{{ old('usuario') }}" maxlength="30"
                       autocomplete="username" autocapitalize="none" spellcheck="false" placeholder="ex.: maria" required
                       @error('usuario') aria-invalid="true" @enderror>
            </div>
            <small class="login__dica">Letras minúsculas, números, ponto, hífen ou sublinhado. Dá para trocar depois em Configurações &gt; Sua conta.</small>
        </div>

        <div class="login__campo">
            <label for="senha">Senha</label>
            <div class="login__input">
                <i class="bi bi-key" aria-hidden="true"></i>
                <input type="password" id="senha" name="senha" autocomplete="new-password" required
                       @error('senha') aria-invalid="true" @enderror>
                <button type="button" class="login__ver-senha" data-ver-senha aria-label="Mostrar senha" aria-pressed="false">
                    <i class="bi bi-eye" aria-hidden="true"></i>
                </button>
            </div>
            <small class="login__dica">Pelo menos 8 caracteres, com letras e números.</small>
        </div>

        <div class="login__campo">
            <label for="senha_confirmation">Repita a senha</label>
            <div class="login__input">
                <i class="bi bi-key" aria-hidden="true"></i>
                <input type="password" id="senha_confirmation" name="senha_confirmation" autocomplete="new-password" required>
            </div>
        </div>

        <button type="submit" class="login__entrar" @disabled($erroBanco || $faltaCodigo)>
            Instalar e criar administrador
            <i class="bi bi-arrow-right" aria-hidden="true"></i>
        </button>
    </form>

    <div class="login__sem-conta">
        <i class="bi bi-info-circle" aria-hidden="true"></i>
        <p>
            <strong>O que acontece agora?</strong>
            As tabelas do banco são criadas e esta tela é fechada para sempre: depois dela, só o login fica aberto.
        </p>
    </div>
@endsection
