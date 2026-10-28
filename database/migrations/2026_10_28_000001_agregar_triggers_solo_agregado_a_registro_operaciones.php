<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Los eventos del modelo no frenan un update() masivo, DB::table() ni SQL crudo:
 * los triggers protegen la bitácora desde la base, para cualquier cliente.
 * Las acciones en cascada de las claves foráneas no activan triggers en MySQL.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared("
            CREATE TRIGGER registro_operaciones_sin_update BEFORE UPDATE ON registro_operaciones
            FOR EACH ROW SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La bitácora es de solo agregado: no se puede modificar un registro.'
        ");

        DB::unprepared("
            CREATE TRIGGER registro_operaciones_sin_delete BEFORE DELETE ON registro_operaciones
            FOR EACH ROW SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La bitácora es de solo agregado: no se puede eliminar un registro.'
        ");
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS registro_operaciones_sin_update');
        DB::unprepared('DROP TRIGGER IF EXISTS registro_operaciones_sin_delete');
    }
};
