<?php

namespace Database\Factories;

use App\Models\Cliente;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Cliente>
 */
class ClienteFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nome' => fake()->name(),
            'data_nascimento' => fake()->dateTimeBetween('-70 years', '-5 years')->format('Y-m-d'),
            'whatsapp' => fake()->boolean(80) ? fake()->numerify('119########') : null,
            'status' => fake()->boolean(85) ? 'ativo' : 'inativo',
            'foto' => null,
            'observacoes' => fake()->boolean(30) ? fake()->sentence() : null,
            'creditos' => fake()->randomFloat(2, 0, 500),
        ];
    }

    /**
     * O saldo de partida vira um lote de créditos válido por 1 ano, como
     * qualquer crédito lançado pelo sistema (ver Cliente::movimentarCreditos).
     */
    public function configure(): static
    {
        return $this->afterCreating(function (Cliente $cliente) {
            if ((float) $cliente->creditos > 0) {
                $cliente->lotesCredito()->create([
                    'valor' => $cliente->creditos,
                    'restante' => $cliente->creditos,
                    'expira_em' => today()->addMonths(Cliente::VALIDADE_CREDITOS_MESES),
                ]);
            }
        });
    }

    /**
     * Cliente sem créditos (usado para testar o badge "créditos zerados").
     */
    public function semCreditos(): static
    {
        return $this->state(fn (array $attributes) => [
            'creditos' => 0,
        ]);
    }

    public function inativo(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'inativo',
        ]);
    }
}
