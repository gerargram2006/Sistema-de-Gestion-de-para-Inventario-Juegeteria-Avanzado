<?php

namespace App\Http\Controllers;

use App\Models\Devolucion;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\Venta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * CUS-06: Gestionar devoluciones y cambios (CUN-04).
 *
 * El cliente se presenta con el juguete y su comprobante; se busca la venta,
 * se verifica el plazo (RF-19) y se resuelve con reembolso, cambio por otra
 * unidad del mismo juguete o rechazo. El inventario se ajusta segun la
 * solucion aplicada.
 */
class DevolucionController extends Controller
{
    public function index(Request $request): View
    {
        $buscar = trim((string) $request->get('buscar'));
        $venta = null;

        if ($buscar !== '') {
            $venta = Venta::with(['cliente', 'detalles.producto', 'devoluciones'])
                ->where('codigo_venta', $buscar)
                ->orWhere('nro_comprob', $buscar)
                ->first();
        }

        // Plazo (RF-19) y unidades que aun se pueden devolver por cada juguete
        $fueraDePlazo = $venta?->fecha->lt(now()->subDays(Devolucion::PLAZO_DIAS)) ?? false;
        $devolvibles = $venta?->detalles->each(function ($detalle) use ($venta) {
            $detalle->por_devolver = $detalle->cantidad - $venta->cantidadDevuelta($detalle->id_producto);
        }) ?? collect();

        $recientes = Devolucion::with(['venta', 'producto', 'usuario'])
            ->latest('fecha')
            ->take(10)
            ->get();

        return view('devoluciones.index', [
            'buscar' => $buscar,
            'venta' => $venta,
            'fueraDePlazo' => $fueraDePlazo,
            'devolvibles' => $devolvibles,
            'recientes' => $recientes,
            'plazoDias' => Devolucion::PLAZO_DIAS,
        ]);
    }

    public function store(Request $request, Venta $venta): RedirectResponse
    {
        $validated = $request->validate([
            'id_producto' => ['required', 'integer'],
            'cantidad' => ['required', 'integer', 'min:1', 'max:10000'],
            'tipo' => ['required', Rule::in([Devolucion::TIPO_DEVOLUCION, Devolucion::TIPO_CAMBIO])],
            'decision' => ['required', Rule::in(['aprobar', 'rechazar'])],
            'motivo' => ['required', 'string', 'min:5', 'max:255'],
            'condicion' => 'required_if:tipo,devolucion|in:bueno,danado',
        ], [
            'motivo.required' => 'Indique el motivo de la solicitud.',
            'motivo.min' => 'El motivo debe tener al menos 5 caracteres.',
        ]);

        $aprobar = $validated['decision'] === 'aprobar';
        $condicion = $validated['tipo'] === Devolucion::TIPO_DEVOLUCION
            ? $validated['condicion']
            : 'bueno';

        $precioUnitarioDetalle = null;

        try {
            $devolucion = DB::transaction(function () use ($venta, $validated, $aprobar, $condicion, $request, &$precioUnitarioDetalle) {
                $ventaBloqueada = Venta::whereKey($venta->id_venta)->lockForUpdate()->firstOrFail();

                if ($ventaBloqueada->estado !== 'pagada') {
                    throw new \DomainException("La venta {$ventaBloqueada->codigo_venta} está en estado '{$ventaBloqueada->estado}': solo se atienden devoluciones de ventas pagadas.");
                }

                if ($aprobar && $ventaBloqueada->fecha->lt(now()->subDays(Devolucion::PLAZO_DIAS))) {
                    throw new \DomainException('La venta superó el plazo de '.Devolucion::PLAZO_DIAS.' días para devoluciones y cambios (RF-19).');
                }

                $detalle = $ventaBloqueada->detalles()->where('id_producto', $validated['id_producto'])->first();

                if (! $detalle) {
                    throw new \DomainException('El juguete indicado no forma parte de esta venta.');
                }

                // Capturar precio unitario del detalle ya cargado (evita consulta redundante tras la transacción)
                $precioUnitarioDetalle = (float) $detalle->precio_unit;

                $disponible = $detalle->cantidad - $ventaBloqueada->cantidadDevuelta($detalle->id_producto);

                if ($validated['cantidad'] > $disponible) {
                    throw new \DomainException("Solo quedan {$disponible} unidad(es) de este juguete por devolver en la venta.");
                }

                $estado = Devolucion::ESTADO_RECHAZADA;

                if ($aprobar) {
                    $producto = Producto::lockForUpdate()->findOrFail($detalle->id_producto);
                    $stockAnterior = $producto->stock_actual;

                    if ($validated['tipo'] === Devolucion::TIPO_DEVOLUCION) {
                        // El juguete vuelve al inventario y se reembolsa el dinero
                        $producto->incrementarStock($validated['cantidad']);
                        $stockDespuesDevolucion = $producto->stock_actual;
                        $estado = Devolucion::ESTADO_REEMBOLSADA;

                        MovimientoInventario::registrar(
                            $producto,
                            MovimientoInventario::TIPO_ENTRADA_DEVOLUCION,
                            $validated['cantidad'],
                            $stockAnterior,
                            $stockDespuesDevolucion,
                            $ventaBloqueada->nro_comprob ?? $ventaBloqueada->codigo_venta,
                            $validated['motivo'],
                            $request->user()->id,
                        );

                        if ($condicion === 'danado') {
                            if (! $producto->descontarStock($validated['cantidad'])) {
                                throw new \DomainException("No se pudo retirar del inventario el juguete dañado '{$producto->nombre}'.");
                            }

                            MovimientoInventario::registrar(
                                $producto,
                                MovimientoInventario::TIPO_MERMA,
                                $validated['cantidad'],
                                $stockDespuesDevolucion,
                                $producto->stock_actual,
                                $ventaBloqueada->nro_comprob ?? $ventaBloqueada->codigo_venta,
                                mb_substr('Merma por devolución dañada: '.$validated['motivo'], 0, 255),
                                $request->user()->id,
                            );
                        }
                    } else {
                        // Cambio por otra unidad del mismo juguete: sale una unidad nueva del stock
                        if (! $producto->descontarStock($validated['cantidad'])) {
                            throw new \DomainException("No hay stock de '{$producto->nombre}' para entregar el reemplazo. Disponible: {$producto->stock_actual} un.");
                        }
                        $estado = Devolucion::ESTADO_CAMBIADA;

                        MovimientoInventario::registrar(
                            $producto,
                            MovimientoInventario::TIPO_SALIDA_CAMBIO,
                            $validated['cantidad'],
                            $stockAnterior,
                            $producto->stock_actual,
                            $ventaBloqueada->nro_comprob ?? $ventaBloqueada->codigo_venta,
                            $validated['motivo'],
                            $request->user()->id,
                        );
                    }
                }

                $devolucion = Devolucion::create([
                    'id_venta' => $ventaBloqueada->id_venta,
                    'id_producto' => $detalle->id_producto,
                    'id_usuario' => $request->user()->id,
                    'tipo' => $validated['tipo'],
                    'cantidad' => $validated['cantidad'],
                    'motivo' => $validated['motivo'],
                    'condicion' => $condicion,
                    'fecha' => now(),
                    'estado' => $estado,
                ]);

                // Si se reembolsaron todas las unidades vendidas, la venta queda devuelta
                $unidadesVendidas = (int) $ventaBloqueada->detalles()->sum('cantidad');
                $unidadesReembolsadas = (int) $ventaBloqueada->devoluciones()
                    ->where('estado', Devolucion::ESTADO_REEMBOLSADA)
                    ->sum('cantidad');

                if ($unidadesReembolsadas >= $unidadesVendidas) {
                    $ventaBloqueada->update(['estado' => 'devuelta']);
                }

                return $devolucion;
            });
        } catch (\DomainException $e) {
            return back()->withInput()->withErrors(['error' => $e->getMessage()]);
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()->withErrors(['error' => 'No se pudo registrar la devolución. Intente nuevamente o comuníquese con soporte.']);
        }

        $montoReembolso = $devolucion->cantidad * $precioUnitarioDetalle;

        $mensaje = match ($devolucion->estado) {
            Devolucion::ESTADO_REEMBOLSADA => 'Devolución registrada. Reembolsar al cliente S/ '
                .number_format($montoReembolso, 2)
                .'. El juguete regresó al inventario.',
            Devolucion::ESTADO_CAMBIADA => 'Cambio registrado. Entregue al cliente '.$devolucion->cantidad.' unidad(es) nueva(s); el stock fue actualizado.',
            default => 'Solicitud rechazada y registrada con su motivo. El inventario no se modificó.',
        };

        return redirect()->route('devoluciones.index', ['buscar' => $venta->codigo_venta])
            ->with('success', $mensaje);
    }

    /**
     * Nota de Crédito / Constancia imprimible de devolución o cambio (RF-21).
     */
    public function constancia(Devolucion $devolucion): View
    {
        abort_unless($devolucion->fueAprobada(), 404);

        $devolucion->load(['venta.cliente', 'venta.detalles', 'producto', 'usuario']);

        $detalleVenta = $devolucion->venta->detalles->firstWhere('id_producto', $devolucion->id_producto);
        $precioUnitario = (float) ($detalleVenta->precio_unit ?? $devolucion->producto->precio ?? 0);
        $montoTotal = round($precioUnitario * $devolucion->cantidad, 2);

        return view('devoluciones.constancia', compact('devolucion', 'precioUnitario', 'montoTotal'));
    }
}
