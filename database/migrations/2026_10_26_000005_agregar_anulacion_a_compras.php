<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('compras', function (Blueprint $table) {
            $table->dateTime('anulada_en')->nullable()->after('retirada_por');
            $table->foreignId('anulada_por')->nullable()->after('anulada_en')->constrained('users')->nullOnDelete();
            $table->text('motivo_anulacion')->nullable()->after('anulada_por');
            // Números de las unidades al anularse: las unidades pierden el vínculo con la compra.
            $table->json('unidades_anuladas')->nullable()->after('motivo_anulacion');
        });
    }

    public function down(): void
    {
        Schema::table('compras', function (Blueprint $table) {
            $table->dropConstrainedForeignId('anulada_por');
            $table->dropColumn(['anulada_en', 'motivo_anulacion', 'unidades_anuladas']);
        });
    }
};
