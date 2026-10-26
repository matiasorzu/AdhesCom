<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        // Primero nullable para poder completar las adhesiones existentes.
        Schema::table('adhesiones', function (Blueprint $table) {
            $table->string('codigo_publico')->nullable()->after('organizacion_id');
        });

        // Consulta directa y no el modelo, para que la migración no dependa de cambios futuros del modelo.
        foreach (DB::table('adhesiones')->whereNull('codigo_publico')->pluck('id') as $id) {
            do {
                $codigo = Str::lower(Str::random(10));
            } while (DB::table('adhesiones')->where('codigo_publico', $codigo)->exists());

            DB::table('adhesiones')->where('id', $id)->update(['codigo_publico' => $codigo]);
        }

        Schema::table('adhesiones', function (Blueprint $table) {
            $table->string('codigo_publico')->nullable(false)->unique()->change();
        });
    }

    public function down(): void
    {
        Schema::table('adhesiones', function (Blueprint $table) {
            $table->dropUnique(['codigo_publico']);
            $table->dropColumn('codigo_publico');
        });
    }
};
