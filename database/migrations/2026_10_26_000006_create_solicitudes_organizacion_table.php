<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabla de plataforma: sin organizacion_id, created_by ni updated_by.
        Schema::create('solicitudes_organizacion', function (Blueprint $table) {
            $table->id();
            $table->string('organizacion_nombre');
            $table->string('solicitante_nombre');
            $table->string('solicitante_correo')->index();
            $table->string('solicitante_telefono');
            $table->string('estado')->default('pendiente')->index();
            $table->foreignId('revisada_por')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('revisada_en')->nullable();
            $table->foreignId('organizacion_creada_id')->nullable()->constrained('organizaciones')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitudes_organizacion');
    }
};
