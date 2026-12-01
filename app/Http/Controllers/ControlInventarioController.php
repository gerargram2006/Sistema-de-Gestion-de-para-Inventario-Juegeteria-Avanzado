<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Compra;
use App\Models\Devolucion;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\Venta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * CUS-05 / CUN-03: Control de Inventario (solo Administrador, RF-12).
 *
 * Centraliza auditorias fisicas (RF-13), registro de mermas y roturas (RF-14),
 * recalibracion de existencias y stock minimo (RF-15), reportes de kardex
 * exportables (RF-16) y deteccion de baja rotacion a 6 meses (RN-04).
 */
class ControlInventarioController extends Controller
{
    public function index(Request $request): View
    {
        $query = MovimientoInventario::with([
            'producto:id_producto,sku,nombre',
            'usuario:id,name',
        ]);

        if ($request->filled('producto')) {
            $query->where('id_producto', $request->producto);
        }

        if ($request->filled('tipo')) {
            $query->where('tipo', $request->tipo);
        }

        if ($request->filled('desde')) {
            $query->whereDate('fecha', '>=', $request->desde);
        }

        if ($request->filled('hasta')) {
            $query->whereDate('fecha', '<=', $request->hasta);
        }

        $movimientos = $query->latest('fecha')->latest('id_movimiento')->paginate(20)->withQueryString();

        $productos = Producto::with('categoria:id_categoria,nombre')
            ->select(['id_producto', 'id_categoria', 'sku', 'nombre', 'precio', 'stock_actual', 'stock_minimo', 'estado', 'created_at'])
            ->orderBy('nombre')
            ->get();

        // RN-04: Baja rotacion -> juguetes activos con stock > 0 y cero ventas pagadas en 6 meses
        $fechaCorte = now()->subMonths(6);
        $bajaRotacion = Producto::with('categoria:id_categoria,nombre')
            ->select(['id_producto', 'id_categoria', 'sku', 'nombre', 'precio', 'stock_actual', 'stock_minimo', 'estado', 'created_at'])
            ->where('estado', '!=', 'inactivo')
            ->where('stock_actual', '>', 0)
            ->whereDoesntHave('detalleVentas', function ($q) use ($fechaCorte) {
                $q->whereHas('venta', function ($vq) use ($fechaCorte) {
                    $vq->where('estado', 'pagada')
                        ->where('fecha', '>=', $fechaCorte);
                });
            })
            ->orderBy('created_at', 'asc')
            ->get();

        $resumen = MovimientoInventario::selectRaw("
            COUNT(*) as total_movimientos,
            COALESCE(SUM(CASE WHEN tipo = 'merma' THEN cantidad ELSE 0 END), 0) as total_mermas,
            COALESCE(SUM(CASE WHEN tipo IN ('ajuste_positivo', 'ajuste_negativo') THEN 1 ELSE 0 END), 0) as total_auditorias
        ")->first();

        $spInicio = $request->filled('desde') ? $request->string('desde')->toString() : now()->startOfMonth()->toDateString();
        $spFin = $request->filled('hasta') ? $request->string('hasta')->toString() : now()->toDateString();
        $spCategoria = $request->filled('sp_categoria') ? (int) $request->input('sp_categoria') : null;

        $reportePeriodo = $this->obtenerReportePeriodo($spInicio, $spFin, $spCategoria);
        $categorias = Categoria::select(['id_categoria', 'nombre'])->orderBy('nombre')->get();

        return view('inventario.control', [
            'movimientos' => $movimientos,
            'productos' => $productos,
            'categorias' => $categorias,
            'bajaRotacion' => $bajaRotacion,
            'tipos' => MovimientoInventario::ETIQUETAS_TIPO,
            'totalMovimientos' => (int) ($resumen->total_movimientos ?? 0),
            'totalMermas' => (int) ($resumen->total_mermas ?? 0),
            'totalAuditorias' => (int) ($resumen->total_auditorias ?? 0),
            'reportePeriodo' => $reportePeriodo,
            'spInicio' => $spInicio,
            'spFin' => $spFin,
            'spCategoria' => $spCategoria,
        ]);
    }

    /**
     * Ejecuta el Stored Procedure `sp_reporte_mensual_tienda` en MySQL/MariaDB
     * o su equivalente Eloquent cuando la suite corre sobre SQLite en memoria.
     *
     * @return array<string, int|float>
     */
    private function obtenerReportePeriodo(string $fechaInicio, string $fechaFin, ?int $idCategoria): array
    {
        // En MySQL/MariaDB ejecuta el Stored Procedure nativo; en SQLite (tests) usa Eloquent equivalente
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $fila = DB::select('CALL sp_reporte_mensual_tienda(?, ?, ?)', [$fechaInicio, $fechaFin, $idCategoria])[0] ?? null;

            return [
                'total_ventas' => (int) ($fila->total_ventas ?? 0),
                'monto_ventas' => (float) ($fila->monto_ventas ?? 0),
                'total_compras' => (int) ($fila->total_compras ?? 0),
                'monto_compras' => (float) ($fila->monto_compras ?? 0),
                'total_devoluciones' => (int) ($fila->total_devoluciones ?? 0),
                'total_mermas' => (int) ($fila->total_mermas ?? 0),
            ];
        }

        $ventasQuery = Venta::where('estado', 'pagada')
            ->whereDate('fecha', '>=', $fechaInicio)
            ->whereDate('fecha', '<=', $fechaFin);

        $comprasQuery = Compra::where('estado', 'recibida')
            ->whereDate('fecha', '>=', $fechaInicio)
            ->whereDate('fecha', '<=', $fechaFin);

        if ($idCategoria !== null) {
            $ventasQuery->whereHas('detalles.producto', fn ($q) => $q->where('id_categoria', $idCategoria));
            $comprasQuery->whereHas('detalles.producto', fn ($q) => $q->where('id_categoria', $idCategoria));
        }

        return [
            'total_ventas' => (clone $ventasQuery)->count(),
            'monto_ventas' => (float) (clone $ventasQuery)->sum('total'),
            'total_compras' => (clone $comprasQuery)->count(),
            'monto_compras' => (float) (clone $comprasQuery)->sum('total'),
            'total_devoluciones' => Devolucion::where('estado', '!=', Devolucion::ESTADO_RECHAZADA)
                ->whereDate('fecha', '>=', $fechaInicio)
                ->whereDate('fecha', '<=', $fechaFin)
                ->when($idCategoria !== null, fn ($q) => $q->whereHas('producto', fn ($pq) => $pq->where('id_categoria', $idCategoria)))
                ->count(),
            'total_mermas' => (int) MovimientoInventario::where('tipo', MovimientoInventario::TIPO_MERMA)
                ->whereDate('fecha', '>=', $fechaInicio)
                ->whereDate('fecha', '<=', $fechaFin)
                ->when($idCategoria !== null, fn ($q) => $q->whereHas('producto', fn ($pq) => $pq->where('id_categoria', $idCategoria)))
                ->sum('cantidad'),
        ];
    }

    /**
     * Registra una auditoria fisica (conteo real + recalibracion de stock minimo)
     * o una merma/rotura con sustento obligatorio (RF-13, RF-14, RF-15).
     */
    public function registrarAjuste(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_producto' => ['required', 'integer', 'exists:productos,id_producto'],
            'operacion' => ['required', Rule::in(['auditoria', 'merma'])],
            'stock_fisico' => ['required_if:operacion,auditoria', 'nullable', 'integer', 'min:0', 'max:1000000'],
            'stock_minimo' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'cantidad_merma' => ['required_if:operacion,merma', 'nullable', 'integer', 'min:1', 'max:1000000'],
            'motivo' => ['required', 'string', 'min:4', 'max:255'],
            'evidencia' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'stock_fisico.required_if' => 'Indique el conteo físico verificado en bodega.',
            'cantidad_merma.required_if' => 'Indique cuántas unidades corresponden a la merma o rotura.',
            'motivo.required' => 'Debe registrar el sustento u observación de la auditoría o merma.',
            'evidencia.image' => 'La evidencia debe ser una imagen válida.',
            'evidencia.mimes' => 'La evidencia debe estar en formato JPG, PNG o WEBP.',
            'evidencia.max' => 'La foto de evidencia no debe superar los 2 MB.',
        ]);

        $referenciaEvidencia = null;

        try {
            $mensaje = DB::transaction(function () use ($validated, $request, &$referenciaEvidencia) {
                // Bloqueo pesimista (SELECT ... FOR UPDATE): evita condiciones de carrera con Caja
                $producto = Producto::lockForUpdate()->findOrFail($validated['id_producto']);
                $stockAnterior = $producto->stock_actual;

                if ($validated['operacion'] === 'merma') {
                    $cantidad = (int) $validated['cantidad_merma'];

                    if (! $producto->tieneStockSuficiente($cantidad)) {
                        throw new \DomainException("No se puede registrar una merma de {$cantidad} un. para '{$producto->nombre}' porque el stock actual es {$stockAnterior} un.");
                    }

                    $producto->descontarStock($cantidad);
                    $referenciaEvidencia = 'MERMA-' . now()->format('YmdHis');

                    MovimientoInventario::registrar(
                        $producto,
                        MovimientoInventario::TIPO_MERMA,
                        $cantidad,
                        $stockAnterior,
                        $producto->stock_actual,
                        $referenciaEvidencia,
                        $validated['motivo'],
                        $request->user()->id,
                    );

                    return "Merma registrada para '{$producto->nombre}': -{$cantidad} un. Stock actualizado a {$producto->stock_actual} un.";
                }

                // Auditoría física (RF-13 / RF-15)
                $stockFisico = (int) $validated['stock_fisico'];
                $diferencia = $stockFisico - $stockAnterior;
                $minimoCambio = isset($validated['stock_minimo']) && (int) $validated['stock_minimo'] !== $producto->stock_minimo;

                if (isset($validated['stock_minimo'])) {
                    $producto->stock_minimo = (int) $validated['stock_minimo'];
                }

                $producto->stock_actual = $stockFisico;
                $producto->actualizarEstadoStock();
                $producto->save();

                if ($diferencia !== 0) {
                    $referenciaEvidencia = 'AUD-' . now()->format('YmdHis');

                    MovimientoInventario::registrar(
                        $producto,
                        $diferencia > 0 ? MovimientoInventario::TIPO_AJUSTE_POSITIVO : MovimientoInventario::TIPO_AJUSTE_NEGATIVO,
                        abs($diferencia),
                        $stockAnterior,
                        $stockFisico,
                        $referenciaEvidencia,
                        $validated['motivo'],
                        $request->user()->id,
                    );
                }

                if ($diferencia === 0 && ! $minimoCambio) {
                    return "Auditoría confirmada para '{$producto->nombre}': el stock físico coincide exactamente con el sistema ({$stockFisico} un.).";
                }

                $textoDiff = $diferencia > 0 ? "+{$diferencia} un." : ($diferencia < 0 ? "{$diferencia} un." : 'sin variación de stock');

                return "Auditoría aplicada a '{$producto->nombre}' ({$textoDiff}). Stock actual: {$producto->stock_actual} un. | Mínimo: {$producto->stock_minimo} un.";
            });
        } catch (\DomainException $e) {
            return back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }

        $this->guardarEvidencia($request, $referenciaEvidencia);

        return redirect()->route('control-inventario.index')->with('success', $mensaje);
    }

    /**
     * Guarda la foto de evidencia de auditoria o merma en public/images/evidencias/{REFERENCIA}.{ext}.
     */
    private function guardarEvidencia(Request $request, ?string $referencia): void
    {
        if (! $referencia || ! $request->hasFile('evidencia')) {
            return;
        }

        $archivo = $request->file('evidencia');
        $extension = strtolower($archivo->getClientOriginalExtension() ?: $archivo->extension() ?: 'jpg');
        if ($extension === 'jpeg') {
            $extension = 'jpg';
        }

        $directorio = public_path('images/evidencias');
        File::ensureDirectoryExists($directorio);

        $archivo->move($directorio, "{$referencia}.{$extension}");
        MovimientoInventario::limpiarCacheEvidencias();
    }

    /**
     * Exporta el Kardex filtrado en formato CSV compatible con Excel (RF-16).
     */
    public function exportarCsv(Request $request): StreamedResponse
    {
        $query = MovimientoInventario::with([
            'producto:id_producto,sku,nombre,precio',
            'usuario:id,name',
        ]);

        if ($request->filled('producto')) {
            $query->where('id_producto', $request->producto);
        }

        if ($request->filled('tipo')) {
            $query->where('tipo', $request->tipo);
        }

        if ($request->filled('desde')) {
            $query->whereDate('fecha', '>=', $request->desde);
        }

        if ($request->filled('hasta')) {
            $query->whereDate('fecha', '<=', $request->hasta);
        }

        $movimientos = $query->latest('fecha')->latest('id_movimiento')->get();
        $nombreArchivo = 'kardex-mundo-juguete-' . now()->format('Ymd-His') . '.csv';

        // Descarga en streaming con BOM UTF-8 (\xEF\xBB\xBF) para que Excel abra acentos y "ñ" sin errores
        return response()->streamDownload(function () use ($movimientos) {
            $salida = fopen('php://output', 'w');
            // BOM UTF-8 para que Excel abra acentos y eñes correctamente
            fwrite($salida, "\xEF\xBB\xBF");

            fputcsv($salida, [
                'Fecha',
                'SKU',
                'Juguete',
                'Tipo de Movimiento',
                'Cantidad',
                'Stock Anterior',
                'Stock Nuevo',
                'Valorizado (S/)',
                'Referencia',
                'Responsable',
                'Motivo / Observación',
            ]);

            foreach ($movimientos as $mov) {
                $signo = $mov->esEntrada() ? '+' : '-';
                $valor = (float) ($mov->producto->precio ?? 0) * $mov->cantidad;

                fputcsv($salida, [
                    $mov->fecha?->format('d/m/Y H:i') ?? '',
                    $mov->producto->sku ?? '',
                    $mov->producto->nombre ?? '',
                    $mov->etiquetaTipo(),
                    $signo . $mov->cantidad,
                    $mov->stock_anterior,
                    $mov->stock_nuevo,
                    number_format($valor, 2, '.', ''),
                    $mov->referencia ?? '',
                    $mov->usuario->name ?? 'Sistema',
                    $mov->motivo ?? '',
                ]);
            }

            fclose($salida);
        }, $nombreArchivo, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
