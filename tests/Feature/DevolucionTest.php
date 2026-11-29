<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Devolucion;
use App\Models\Producto;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DevolucionTest extends TestCase
{
    use RefreshDatabase;

    private User $vendedor;

    private User $cajero;

    private Producto $producto;

    protected function setUp(): void
    {
        parent::setUp();

        $this->vendedor = User::factory()->rol(User::ROL_VENDEDOR)->create();
        $this->cajero = User::factory()->rol(User::ROL_CAJERO)->create();

        $categoria = Categoria::create(['nombre' => 'Vehículos y Pistas', 'estado' => 'activo']);
        $this->producto = Producto::create([
            'id_categoria' => $categoria->id_categoria,
            'sku' => 'JUG-VEH-050',
            'nombre' => 'Auto a Control Remoto',
            'precio' => 120.00,
            'stock_actual' => 10,
            'stock_minimo' => 2,
            'estado' => 'disponible',
        ]);
    }

    /**
     * Venta de 3 unidades cobrada en caja: el stock queda en 7.
     */
    private function ventaPagada(): Venta
    {
        $cliente = Cliente::create(['dni' => '41526374', 'nombres' => 'Jorge Ccama']);

        $this->actingAs($this->vendedor)->post('/ventas', [
            'id_cliente' => $cliente->id_cliente,
            'tipo_comprobante' => 'boleta',
            'metodo_pago' => 'efectivo',
            'items' => [['id_producto' => $this->producto->id_producto, 'cantidad' => 3]],
        ]);

        $venta = Venta::first();
        $this->actingAs($this->cajero)->post("/caja/{$venta->id_venta}/cobrar", [
            'metodo_pago' => 'efectivo',
            'monto_recibido' => 360,
        ]);

        return $venta->fresh();
    }

    private function registrar(Venta $venta, array $datos)
    {
        return $this->actingAs($this->cajero)->post("/devoluciones/{$venta->id_venta}", $datos + [
            'id_producto' => $this->producto->id_producto,
            'cantidad' => 1,
            'tipo' => Devolucion::TIPO_DEVOLUCION,
            'decision' => 'aprobar',
        ]);
    }

    public function test_se_busca_la_venta_por_su_ticket_o_comprobante(): void
    {
        $venta = $this->ventaPagada();

        $this->actingAs($this->cajero)->get('/devoluciones?buscar='.$venta->codigo_venta)
            ->assertOk()->assertSee('Auto a Control Remoto');

        $this->actingAs($this->cajero)->get('/devoluciones?buscar='.$venta->nro_comprob)
            ->assertOk()->assertSee($venta->codigo_venta);
    }

    public function test_la_devolucion_aprobada_reingresa_el_juguete_al_inventario(): void
    {
        $venta = $this->ventaPagada();

        $this->registrar($venta, [
            'cantidad' => 2,
            'motivo' => 'Falla de fábrica',
            'condicion' => 'bueno',
        ])->assertSessionHasNoErrors();

        $this->assertSame(9, $this->producto->fresh()->stock_actual);
        $this->assertDatabaseHas('devoluciones', [
            'id_venta' => $venta->id_venta,
            'cantidad' => 2,
            'estado' => Devolucion::ESTADO_REEMBOLSADA,
            'id_usuario' => $this->cajero->id,
            'condicion' => 'bueno',
        ]);
        $this->assertSame('pagada', $venta->fresh()->estado);
    }

    public function test_devolucion_aprobada_sin_motivo_es_rechazada_por_validacion(): void
    {
        $venta = $this->ventaPagada();

        $this->registrar($venta, ['condicion' => 'bueno'])
            ->assertSessionHasErrors('motivo');
        $this->registrar($venta, ['condicion' => 'bueno', 'motivo' => 'roto'])
            ->assertSessionHasErrors('motivo');

        $this->assertSame(7, $this->producto->fresh()->stock_actual);
        $this->assertDatabaseCount('devoluciones', 0);
    }

    public function test_devolucion_danada_deja_stock_igual_y_registra_entrada_y_merma(): void
    {
        $venta = $this->ventaPagada();
        $stockAntes = $this->producto->fresh()->stock_actual;

        $this->registrar($venta, [
            'motivo' => 'Piezas rotas al recibir',
            'condicion' => 'danado',
        ])->assertSessionHasNoErrors();

        $this->assertSame($stockAntes, $this->producto->fresh()->stock_actual);
        $this->assertDatabaseHas('devoluciones', [
            'id_venta' => $venta->id_venta,
            'condicion' => 'danado',
            'motivo' => 'Piezas rotas al recibir',
        ]);
        $this->assertDatabaseHas('movimientos_inventario', [
            'id_producto' => $this->producto->id_producto,
            'tipo' => 'entrada_devolucion',
            'cantidad' => 1,
            'stock_anterior' => $stockAntes,
            'stock_nuevo' => $stockAntes + 1,
        ]);
        $this->assertDatabaseHas('movimientos_inventario', [
            'id_producto' => $this->producto->id_producto,
            'tipo' => 'merma',
            'cantidad' => 1,
            'stock_anterior' => $stockAntes + 1,
            'stock_nuevo' => $stockAntes,
        ]);
        $this->assertDatabaseCount('movimientos_inventario', 3);

        $this->actingAs($this->cajero)
            ->get('/devoluciones?buscar='.$venta->codigo_venta)
            ->assertOk()
            ->assertSee('Dañado');
        $devolucion = Devolucion::firstOrFail();
        $this->get(route('devoluciones.constancia', $devolucion))
            ->assertOk()
            ->assertSee('Estado del juguete:')
            ->assertSee('Dañado');

        $administrador = User::factory()->rol(User::ROL_ADMINISTRADOR)->create();
        $this->actingAs($administrador)
            ->get('/control-inventario')
            ->assertOk()
            ->assertViewHas('totalMermas', 1);
    }

    public function test_devolucion_debe_indicar_condicion(): void
    {
        $venta = $this->ventaPagada();

        $this->registrar($venta, ['motivo' => 'Falla de fábrica'])
            ->assertSessionHasErrors('condicion');
    }

    public function test_el_cambio_entrega_una_unidad_nueva_del_stock(): void
    {
        $venta = $this->ventaPagada();

        $this->registrar($venta, ['tipo' => Devolucion::TIPO_CAMBIO, 'motivo' => 'Falla de fábrica'])
            ->assertSessionHasNoErrors();

        // La unidad defectuosa no vuelve a la venta; se entrega otra: 7 - 1
        $this->assertSame(6, $this->producto->fresh()->stock_actual);
        $this->assertDatabaseHas('devoluciones', [
            'estado' => Devolucion::ESTADO_CAMBIADA,
            'condicion' => 'bueno',
        ]);
        $this->assertDatabaseHas('movimientos_inventario', ['tipo' => 'salida_cambio', 'cantidad' => 1]);
        $this->assertDatabaseMissing('movimientos_inventario', ['tipo' => 'entrada_devolucion']);
    }

    public function test_no_se_puede_devolver_mas_de_lo_vendido(): void
    {
        $venta = $this->ventaPagada();

        $datos = ['cantidad' => 2, 'motivo' => 'Falla de fábrica', 'condicion' => 'bueno'];
        $this->registrar($venta, $datos)->assertSessionHasNoErrors();
        $this->registrar($venta, $datos)->assertSessionHasErrors('error');

        $this->assertSame(9, $this->producto->fresh()->stock_actual);
    }

    public function test_al_reembolsar_todas_las_unidades_la_venta_queda_devuelta(): void
    {
        $venta = $this->ventaPagada();

        $this->registrar($venta, [
            'cantidad' => 3,
            'motivo' => 'Falla de fábrica',
            'condicion' => 'bueno',
        ])->assertSessionHasNoErrors();

        $this->assertSame('devuelta', $venta->fresh()->estado);
        $this->assertSame(10, $this->producto->fresh()->stock_actual);
    }

    public function test_fuera_de_plazo_no_se_aprueba_pero_si_se_registra_el_rechazo(): void
    {
        $venta = $this->ventaPagada();
        $venta->update(['fecha' => now()->subDays(Devolucion::PLAZO_DIAS + 1)]);

        $this->registrar($venta, [
            'motivo' => 'Devolución fuera de plazo',
            'condicion' => 'bueno',
        ])->assertSessionHasErrors('error');
        $this->assertSame(7, $this->producto->fresh()->stock_actual);

        $this->registrar($venta, [
            'decision' => 'rechazar',
            'condicion' => 'bueno',
        ])->assertSessionHasErrors('motivo');
        $this->registrar($venta, [
            'decision' => 'rechazar',
            'motivo' => 'Fuera de plazo',
            'condicion' => 'bueno',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('devoluciones', ['estado' => Devolucion::ESTADO_RECHAZADA, 'motivo' => 'Fuera de plazo']);
        $this->assertSame(7, $this->producto->fresh()->stock_actual);
    }

    public function test_no_se_atienden_ventas_pendientes_de_cobro(): void
    {
        $cliente = Cliente::create(['dni' => '41526375', 'nombres' => 'Ana Ccori']);
        $this->actingAs($this->vendedor)->post('/ventas', [
            'id_cliente' => $cliente->id_cliente,
            'tipo_comprobante' => 'boleta',
            'metodo_pago' => 'efectivo',
            'items' => [['id_producto' => $this->producto->id_producto, 'cantidad' => 1]],
        ]);

        $this->registrar(Venta::first(), [
            'motivo' => 'Devolución solicitada',
            'condicion' => 'bueno',
        ])->assertSessionHasErrors('error');
        $this->assertDatabaseCount('devoluciones', 0);
    }

    public function test_el_almacenero_no_accede_a_devoluciones(): void
    {
        $almacenero = User::factory()->rol(User::ROL_ALMACENERO)->create();

        $this->actingAs($almacenero)->get('/devoluciones')->assertForbidden();
        $this->actingAs($this->vendedor)->get('/devoluciones')->assertOk();
    }
}
