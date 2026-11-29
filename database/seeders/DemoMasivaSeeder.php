<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Seeder jerárquico opcional con Factories para poblar volumen realista
 * en demostraciones (php artisan db:seed --class=DemoMasivaSeeder).
 */
class DemoMasivaSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Usuarios por rol
        User::factory()->count(10)->create();

        // 2. Categorías y proveedores base
        $categorias = Categoria::factory()->count(5)->create();
        Proveedor::factory()->count(8)->create();

        // 3. Productos dependientes de categorías
        $categorias->each(function (Categoria $categoria): void {
            Producto::factory()->count(20)->create([
                'id_categoria' => $categoria->id_categoria,
            ]);
        });

        // 4. Clientes
        Cliente::factory()->count(50)->create();
    }
}
