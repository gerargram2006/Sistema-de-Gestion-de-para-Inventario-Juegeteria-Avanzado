<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ventas', function (Blueprint $table) {
            $table->unique(['tipo_comprob', 'nro_comprob'], 'ventas_tipo_nro_comprob_unique');
            $table->unsignedBigInteger('anulado_por')->nullable()->after('estado');
            $table->dateTime('fecha_anulacion')->nullable()->after('anulado_por');
            $table->string('motivo_anulacion', 255)->nullable()->after('fecha_anulacion');
            $table->foreign('anulado_por')->references('id')->on('users')->restrictOnDelete();
        });

        foreach (['B001', 'F001'] as $serie) {
            DB::table('comprobante_contadores')->insertOrIgnore([
                'serie' => $serie,
                'ultimo_correlativo' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('ventas', function (Blueprint $table) {
            $table->dropForeign(['anulado_por']);
            $table->dropUnique('ventas_tipo_nro_comprob_unique');
            $table->dropColumn(['anulado_por', 'fecha_anulacion', 'motivo_anulacion']);
        });
    }
};