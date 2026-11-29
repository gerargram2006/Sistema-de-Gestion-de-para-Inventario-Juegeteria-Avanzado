<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('devoluciones', function (Blueprint $table) {
            $table->string('condicion')->default('bueno')->after('motivo');
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE devoluciones ADD CONSTRAINT chk_devoluciones_condicion CHECK (condicion IN ('bueno', 'danado'))");
        }
    }

    public function down(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $sentencia = DB::getDriverName() === 'mariadb' ? 'DROP CONSTRAINT' : 'DROP CHECK';
            DB::statement("ALTER TABLE devoluciones {$sentencia} chk_devoluciones_condicion");
        }

        Schema::table('devoluciones', function (Blueprint $table) {
            $table->dropColumn('condicion');
        });
    }
};
