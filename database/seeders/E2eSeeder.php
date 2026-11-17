<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Dados mínimos para os testes de ponta a ponta (Playwright, pasta e2e/).
 * Só cria a conta usada para entrar no sistema: produtos, clientes, mesas e
 * reservas são criados por cada teste, com nomes únicos, para um teste
 * nunca depender do que outro deixou no banco.
 *
 * Rodado pelo próprio Playwright antes dos testes (e2e/preparacao.setup.js):
 *   php artisan migrate:fresh --seed --seeder=E2eSeeder --force   (com APP_ENV=e2e)
 */
class E2eSeeder extends Seeder
{
    // os mesmos valores de e2e/support/ambiente.js
    public const USUARIO = 'e2e.admin';

    public const SENHA = 'SenhaE2e123';

    public function run(): void
    {
        User::create([
            'nome' => 'Admin dos Testes',
            'usuario' => self::USUARIO,
            'password' => self::SENHA,
            'papel' => 'admin',
            'ativo' => true,
            'deve_trocar_senha' => false,
        ]);
    }
}
