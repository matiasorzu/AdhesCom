<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ruta de la nota en el disco local (privado). Nula solo en las solicitudes anteriores a este requisito.
        Schema::table('solicitudes_organizacion', function (Blueprint $table) {
            $table->string('nota')->nullable()->after('solicitante_telefono');
        });
    }

    public function down(): void
    {
        Schema::table('solicitudes_organizacion', function (Blueprint $table) {
            $table->dropColumn('nota');
        });
    }
};
