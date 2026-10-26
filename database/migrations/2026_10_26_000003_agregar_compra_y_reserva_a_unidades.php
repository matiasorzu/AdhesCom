<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('unidades', function (Blueprint $table) {
            $table->foreignId('compra_id')->nullable()->after('adhesion_id')->constrained('compras');
            // Bloqueo temporal de la unidad mientras el adherente completa la compra (RN-11).
            $table->dateTime('reservada_hasta')->nullable()->after('estado');
            $table->string('reserva_token')->nullable()->index()->after('reservada_hasta');
        });
    }

    public function down(): void
    {
        Schema::table('unidades', function (Blueprint $table) {
            $table->dropConstrainedForeignId('compra_id');
            $table->dropIndex(['reserva_token']);
            $table->dropColumn(['reservada_hasta', 'reserva_token']);
        });
    }
};
