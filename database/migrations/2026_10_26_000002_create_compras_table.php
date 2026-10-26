<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sin created_by ni updated_by: la compra la hace un adherente sin cuenta.
        Schema::create('compras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organizacion_id')->constrained('organizaciones');
            $table->foreignId('adhesion_id')->constrained('adhesiones');
            $table->string('nombre');
            $table->string('telefono');
            $table->string('correo');
            // Ruta del archivo del comprobante de transferencia.
            $table->string('comprobante');
            // Único en toda la plataforma (RN-03).
            $table->string('codigo_qr', 40)->unique();
            $table->dateTime('confirmada_en');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compras');
    }
};
