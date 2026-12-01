<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class InventarioTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalogo_muestra_juguetes_y_permite_filtrar(): void
    {
        $admin = User::factory()->create([
            'rol' => User::ROL_ADMINISTRADOR,
            'estado' => 'activo',
        ]);

        $categoria = Categoria::create([
            'nombre' => 'Juegos de Mesa',
            'descripcion' => 'Juegos de mesa familiares',
            'estado' => 'activo',
        ]);

        $producto1 = Producto::create([
            'id_categoria' => $categoria->id_categoria,
            'sku' => 'JUG-TEST-001',
            'nombre' => 'Monopoly Clásico',
            'precio' => 89.90,
            'stock_actual' => 15,
            'stock_minimo' => 5,
            'estado' => 'disponible',
        ]);

        $producto2 = Producto::create([
            'id_categoria' => $categoria->id_categoria,
            'sku' => 'JUG-TEST-002',
            'nombre' => 'Jenga Gigante',
            'precio' => 45.00,
            'stock_actual' => 2,
            'stock_minimo' => 5,
            'estado' => 'stock bajo',
        ]);

        $response = $this->actingAs($admin)->get('/inventario');
        $response->assertOk();
        $response->assertSee('Monopoly Clásico');
        $response->assertSee('Jenga Gigante');

        // Filtrar por stock crítico
        $responseCritico = $this->actingAs($admin)->get('/inventario?filtro_stock=critico');
        $responseCritico->assertOk();
        $responseCritico->assertSee('Jenga Gigante');
        $responseCritico->assertDontSee('Monopoly Clásico');
    }

    public function test_administrador_puede_crear_nuevo_juguete(): void
    {
        $admin = User::factory()->create([
            'rol' => User::ROL_ADMINISTRADOR,
            'estado' => 'activo',
        ]);

        $categoria = Categoria::create([
            'nombre' => 'Construcción',
            'descripcion' => 'Bloques para armar',
            'estado' => 'activo',
        ]);

        $response = $this->actingAs($admin)->post('/inventario', [
            'id_categoria' => $categoria->id_categoria,
            'sku' => 'JUG-NEW-001',
            'nombre' => 'Set de Bloques 500 pcs',
            'precio' => 120.00,
            'stock_actual' => 20,
            'stock_minimo' => 5,
        ]);

        $response->assertRedirect('/inventario');
        $this->assertDatabaseHas('productos', [
            'sku' => 'JUG-NEW-001',
            'nombre' => 'Set de Bloques 500 pcs',
            'stock_actual' => 20,
            'estado' => 'disponible',
        ]);
    }

    public function test_administrador_puede_subir_y_reemplazar_imagen_de_juguete(): void
    {
        $admin = User::factory()->rol(User::ROL_ADMINISTRADOR)->create();
        $categoria = Categoria::create([
            'nombre' => 'Construcción',
            'estado' => 'activo',
        ]);

        $sku = 'JUG-IMG-TEST-01';
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $webpBytes = base64_decode('UklGRiQAAABXRUJQVlA4IBgAAAAwAQCdASoBAAEAAwA0JaQAA3AA/vuUAAA=');

        try {
            $this->actingAs($admin)->post('/inventario', [
                'id_categoria' => $categoria->id_categoria,
                'sku' => $sku,
                'nombre' => 'Pista Turbo Test',
                'precio' => 99.90,
                'stock_actual' => 10,
                'stock_minimo' => 3,
                'imagen' => UploadedFile::fake()->createWithContent('pista.png', $pngBytes),
            ])->assertRedirect('/inventario');

            $producto = Producto::where('sku', $sku)->firstOrFail();
            $this->assertFileExists(public_path("images/productos/{$sku}.png"));
            $this->assertSame("images/productos/{$sku}.png", $producto->rutaImagen());

            $this->actingAs($admin)->put("/inventario/{$producto->id_producto}", [
                'id_categoria' => $categoria->id_categoria,
                'nombre' => 'Pista Turbo Test',
                'precio' => 109.90,
                'stock_actual' => 10,
                'stock_minimo' => 3,
                'imagen' => UploadedFile::fake()->createWithContent('pista.webp', $webpBytes),
            ])->assertRedirect('/inventario');

            $this->assertFileDoesNotExist(public_path("images/productos/{$sku}.png"));
            $this->assertFileExists(public_path("images/productos/{$sku}.webp"));
            $this->assertSame("images/productos/{$sku}.webp", $producto->fresh()->rutaImagen());
        } finally {
            Producto::where('sku', $sku)->first()?->eliminarImagenesPrevias();
        }
    }

    public function test_rechaza_archivo_no_valido_como_imagen_de_juguete(): void
    {
        $admin = User::factory()->rol(User::ROL_ADMINISTRADOR)->create();
        $categoria = Categoria::create([
            'nombre' => 'Construcción',
            'estado' => 'activo',
        ]);

        $this->actingAs($admin)->post('/inventario', [
            'id_categoria' => $categoria->id_categoria,
            'sku' => 'JUG-IMG-BAD-01',
            'nombre' => 'Juguete Inválido',
            'precio' => 50.00,
            'stock_actual' => 5,
            'stock_minimo' => 2,
            'imagen' => UploadedFile::fake()->create('documento.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('imagen');

        $this->assertDatabaseMissing('productos', ['sku' => 'JUG-IMG-BAD-01']);
    }
}
