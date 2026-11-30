<?php

namespace App\Http\Controllers;

use App\Models\Atividade;
use App\Models\User;
use App\Services\Instalacao;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Tela /instalar: primeiro acesso ao sistema numa hospedagem sem terminal.
 * Cria as tabelas do banco e a conta do administrador (nome, usuário e
 * senha escolhidos ali mesmo). Depois que existe um admin, a tela fecha de
 * vez e leva para o login. Substitui, na hospedagem, o comando
 * `php artisan loja:criar-admin` (que continua valendo no computador).
 */
class InstalacaoController extends Controller
{
    public function __construct(private Instalacao $instalacao)
    {
    }

    public function form(): View|RedirectResponse
    {
        if ($this->instalacao->instalado()) {
            return redirect()->route('login');
        }

        $erroBanco = $this->instalacao->erroDeConexao();

        return view('auth.instalar', [
            'semBanco' => true,
            'erroBanco' => $erroBanco,
            // na hospedagem o detalhe do erro (usuário, servidor do banco) só
            // aparece depois que o código de instalação for conferido
            'detalheErroBanco' => app()->isProduction() ? null : $erroBanco,
            'pedirCodigo' => filled(config('instalacao.codigo')),
            'faltaCodigo' => $this->faltaCodigoEmProducao(),
        ]);
    }

    /**
     * No ar (APP_ENV=production) a tela de instalação fica pública: sem um
     * CODIGO_INSTALACAO, quem achasse o endereço antes da loja criaria o
     * administrador. Então ela só funciona com o código definido no .env.
     */
    private function faltaCodigoEmProducao(): bool
    {
        return app()->isProduction() && blank(config('instalacao.codigo'));
    }

    public function instalar(Request $request): RedirectResponse
    {
        if ($this->instalacao->instalado()) {
            return redirect()->route('login');
        }

        if ($this->faltaCodigoEmProducao()) {
            throw ValidationException::withMessages(['codigo' => 'Defina CODIGO_INSTALACAO no arquivo .env da hospedagem antes de instalar.']);
        }

        $request->merge([
            'nome' => trim((string) $request->input('nome')),
            'usuario' => Str::lower(trim((string) $request->input('usuario'))),
        ]);

        $dados = $request->validate([
            'codigo' => [filled(config('instalacao.codigo')) ? 'required' : 'nullable', 'string', 'max:255'],
            'nome' => ['required', 'string', 'max:80'],
            'usuario' => ['required', 'string', 'min:3', 'max:30', 'regex:/^[a-z0-9._-]+$/'],
            'senha' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'codigo.required' => 'Informe o código de instalação (CODIGO_INSTALACAO, no arquivo .env).',
            'nome.required' => 'Informe o seu nome.',
            'nome.max' => 'O nome pode ter no máximo :max caracteres.',
            'usuario.required' => 'Escolha o usuário que você vai usar para entrar.',
            'usuario.min' => 'O usuário precisa ter pelo menos :min caracteres.',
            'usuario.max' => 'O usuário pode ter no máximo :max caracteres.',
            'usuario.regex' => 'Use só letras minúsculas, números, ponto, hífen ou sublinhado (sem espaços nem acentos).',
            'senha.required' => 'Escolha uma senha.',
            'senha.confirmed' => 'As senhas não conferem.',
            'senha.min' => 'A senha precisa ter pelo menos :min caracteres.',
            'senha.letters' => 'A senha precisa ter pelo menos uma letra.',
            'senha.numbers' => 'A senha precisa ter pelo menos um número.',
        ]);

        $codigo = (string) config('instalacao.codigo');
        if ($codigo !== '' && ! hash_equals($codigo, (string) ($dados['codigo'] ?? ''))) {
            throw ValidationException::withMessages(['codigo' => 'Código de instalação incorreto.']);
        }

        if ($erro = $this->instalacao->erroDeConexao()) {
            throw ValidationException::withMessages(['banco' => 'Não foi possível conectar ao banco de dados. Confira DB_HOST, DB_DATABASE, DB_USERNAME e DB_PASSWORD no .env. Detalhe: '.$erro]);
        }

        try {
            $this->instalacao->migrar();
        } catch (\Throwable $erro) {
            report($erro);
            throw ValidationException::withMessages(['banco' => 'Não foi possível criar as tabelas do banco: '.$erro->getMessage()]);
        }

        if (User::where('usuario', $dados['usuario'])->exists()) {
            throw ValidationException::withMessages(['usuario' => 'Esse usuário já existe.']);
        }

        $admin = User::create([
            'nome' => $dados['nome'],
            'usuario' => $dados['usuario'],
            'password' => $dados['senha'],
            'papel' => 'admin',
            'ativo' => true,
        ]);

        $this->instalacao->marcarInstalado();
        Atividade::registrar('usuarios', "Sistema instalado · administrador criado: {$admin->nome} ({$admin->usuario})");

        // a sessão desta tela ficava em arquivo (a tabela ainda não existia);
        // o aviso vai pela url para aparecer no login, já com a sessão no banco
        return redirect()->route('login', ['instalado' => 1]);
    }
}
