<?php

namespace Database\Factories;

use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Producto>
 */
class ProductoFactory extends Factory
{
    public function definition(): array
    {
        $stockActual = fake()->numberBetween(0, 40);
        $stockMinimo = fake()->numberBetween(2, 8);

        return [
            'id_categoria' => Categoria::factory(),
            'sku' => strtoupper(fake()->unique()->bothify('JUG-###??')),
            'nombre' => ucfirst(fake()->words(3, true)),
            'precio' => fake()->randomFloat(2, 15, 290),
            'stock_actual' => $stockActual,
            'stock_minimo' => $stockMinimo,
            'estado' => $stockActual <= 0
                ? 'agotado'
                : ($stockActual <= $stockMinimo ? 'stock bajo' : 'disponible'),
        ];
    }
}
