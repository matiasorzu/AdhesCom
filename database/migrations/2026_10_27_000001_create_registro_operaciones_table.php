<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Bitácora de solo agregado: sin updated_at, created_by, updated_by ni softDeletes.
        Schema::create('registro_operaciones', function (Blueprint $table) {
            $table->id();
            // Nula en eventos de plataforma.
            $table->foreignId('organizacion_id')->nullable()->constrained('organizaciones');
            // Nulo si lo hizo un adherente sin cuenta o el sistema.
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('adhesion_id')->nullable()->constrained('adhesiones');
            $table->string('accion');
            $table->string('entidad_tipo');
            $table->unsignedBigInteger('entidad_id')->nullable();
            $table->string('descripcion');
            $table->json('datos')->nullable();
            $table->dateTime('created_at');

            $table->index(['organizacion_id', 'created_at']);
            $table->index('accion');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registro_operaciones');
    }
};
