<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('adhesiones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organizacion_id')->constrained('organizaciones');
            $table->string('motivo');
            $table->string('categoria');
            $table->dateTime('fecha_inicio');
            $table->dateTime('fecha_fin');
            // Guaraníes, sin decimales.
            $table->unsignedBigInteger('precio_unitario');
            $table->unsignedSmallInteger('cantidad_unidades');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('adhesiones');
    }
};
