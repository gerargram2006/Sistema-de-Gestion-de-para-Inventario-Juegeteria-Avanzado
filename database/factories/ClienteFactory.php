<?php

namespace Database\Factories;

use App\Models\Cliente;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Cliente>
 */
class ClienteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'dni' => fake()->unique()->numerify('########'),
            'nombres' => fake()->name(),
            'telefono' => fake()->numerify('9########'),
            'correo' => fake()->unique()->safeEmail(),
            'estado' => 'activo',
        ];
    }
}
