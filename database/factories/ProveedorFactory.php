<?php

namespace Database\Factories;

use App\Models\Proveedor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Proveedor>
 */
class ProveedorFactory extends Factory
{
    public function definition(): array
    {
        return [
            'razon_social' => fake()->company() . ' S.A.C.',
            'ruc' => '20' . fake()->unique()->numerify('#########'),
            'telefono' => fake()->numerify('01 ### ####'),
            'email' => fake()->unique()->companyEmail(),
            'direccion' => fake()->streetAddress(),
            'activo' => true,
        ];
    }
}
