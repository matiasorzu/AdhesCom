<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Tabla auxiliar para probar el trait PerteneceAOrganizacion.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registros_de_prueba', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organizacion_id')->nullable();
            $table->string('descripcion');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registros_de_prueba');
    }
};
