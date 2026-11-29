<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Triggers y Stored Procedures en MySQL / MariaDB para automatización de
 * estados de stock y reportes consolidados por periodo.
 *
 * SQLite (pruebas rápidas en memoria) no soporta procedimientos almacenados
 * con la misma sintaxis, por lo que se omiten en ese motor.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! $this->soportaRutinas()) {
            return;
        }

        $pdo = DB::connection()->getPdo();

        $pdo->exec('DROP TRIGGER IF EXISTS trg_productos_estado_stock_ins');
        $pdo->exec('DROP TRIGGER IF EXISTS trg_productos_estado_stock_upd');
        $pdo->exec('DROP PROCEDURE IF EXISTS sp_reporte_mensual_tienda');

        $pdo->exec("
            CREATE TRIGGER trg_productos_estado_stock_ins
            BEFORE INSERT ON productos
            FOR EACH ROW
            BEGIN
                IF NEW.estado <> 'inactivo' THEN
                    IF NEW.stock_actual <= 0 THEN
                        SET NEW.estado = 'agotado';
                    ELSEIF NEW.stock_actual <= NEW.stock_minimo THEN
                        SET NEW.estado = 'stock bajo';
                    ELSE
                        SET NEW.estado = 'disponible';
                    END IF;
                END IF;
            END
        ");

        $pdo->exec("
            CREATE TRIGGER trg_productos_estado_stock_upd
            BEFORE UPDATE ON productos
            FOR EACH ROW
            BEGIN
                IF NEW.estado <> 'inactivo' THEN
                    IF NEW.stock_actual <= 0 THEN
                        SET NEW.estado = 'agotado';
                    ELSEIF NEW.stock_actual <= NEW.stock_minimo THEN
                        SET NEW.estado = 'stock bajo';
                    ELSE
                        SET NEW.estado = 'disponible';
                    END IF;
                END IF;
            END
        ");

        $pdo->exec("
            CREATE PROCEDURE sp_reporte_mensual_tienda(
                IN p_fecha_inicio DATE,
                IN p_fecha_fin DATE,
                IN p_id_categoria BIGINT
            )
            BEGIN
                SELECT
                    (
                        SELECT COUNT(DISTINCT v.id_venta)
                        FROM ventas v
                        LEFT JOIN detalle_ventas dv ON dv.id_venta = v.id_venta
                        LEFT JOIN productos p ON p.id_producto = dv.id_producto
                        WHERE v.estado = 'pagada'
                          AND DATE(v.fecha) BETWEEN p_fecha_inicio AND p_fecha_fin
                          AND (p_id_categoria IS NULL OR p.id_categoria = p_id_categoria)
                    ) AS total_ventas,
                    (
                        SELECT COALESCE(SUM(
                            CASE
                                WHEN p_id_categoria IS NULL THEN v.total
                                ELSE dv.subtotal
                            END
                        ), 0.00)
                        FROM ventas v
                        LEFT JOIN detalle_ventas dv ON p_id_categoria IS NOT NULL AND dv.id_venta = v.id_venta
                        LEFT JOIN productos p ON p_id_categoria IS NOT NULL AND p.id_producto = dv.id_producto
                        WHERE v.estado = 'pagada'
                          AND DATE(v.fecha) BETWEEN p_fecha_inicio AND p_fecha_fin
                          AND (p_id_categoria IS NULL OR p.id_categoria = p_id_categoria)
                    ) AS monto_ventas,
                    (
                        SELECT COUNT(DISTINCT c.id_compra)
                        FROM compras c
                        LEFT JOIN detalle_compras dc ON dc.id_compra = c.id_compra
                        LEFT JOIN productos p ON p.id_producto = dc.id_producto
                        WHERE c.estado = 'recibida'
                          AND DATE(c.fecha) BETWEEN p_fecha_inicio AND p_fecha_fin
                          AND (p_id_categoria IS NULL OR p.id_categoria = p_id_categoria)
                    ) AS total_compras,
                    (
                        SELECT COALESCE(SUM(
                            CASE
                                WHEN p_id_categoria IS NULL THEN c.total
                                ELSE dc.subtotal
                            END
                        ), 0.00)
                        FROM compras c
                        LEFT JOIN detalle_compras dc ON p_id_categoria IS NOT NULL AND dc.id_compra = c.id_compra
                        LEFT JOIN productos p ON p_id_categoria IS NOT NULL AND p.id_producto = dc.id_producto
                        WHERE c.estado = 'recibida'
                          AND DATE(c.fecha) BETWEEN p_fecha_inicio AND p_fecha_fin
                          AND (p_id_categoria IS NULL OR p.id_categoria = p_id_categoria)
                    ) AS monto_compras,
                    (
                        SELECT COUNT(*)
                        FROM devoluciones d
                        INNER JOIN productos p ON p.id_producto = d.id_producto
                        WHERE d.estado <> 'rechazada'
                          AND DATE(d.fecha) BETWEEN p_fecha_inicio AND p_fecha_fin
                          AND (p_id_categoria IS NULL OR p.id_categoria = p_id_categoria)
                    ) AS total_devoluciones,
                    (
                        SELECT COALESCE(SUM(m.cantidad), 0)
                        FROM movimientos_inventario m
                        INNER JOIN productos p ON p.id_producto = m.id_producto
                        WHERE m.tipo = 'merma'
                          AND DATE(m.fecha) BETWEEN p_fecha_inicio AND p_fecha_fin
                          AND (p_id_categoria IS NULL OR p.id_categoria = p_id_categoria)
                    ) AS total_mermas;
            END
        ");
    }

    public function down(): void
    {
        if (! $this->soportaRutinas()) {
            return;
        }

        $pdo = DB::connection()->getPdo();
        $pdo->exec('DROP TRIGGER IF EXISTS trg_productos_estado_stock_ins');
        $pdo->exec('DROP TRIGGER IF EXISTS trg_productos_estado_stock_upd');
        $pdo->exec('DROP PROCEDURE IF EXISTS sp_reporte_mensual_tienda');
    }

    private function soportaRutinas(): bool
    {
        return in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);
    }
};
