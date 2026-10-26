<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('compras', function (Blueprint $table) {
            $table->dateTime('retirada_en')->nullable()->after('confirmada_en');
            $table->foreignId('retirada_por')->nullable()->after('retirada_en')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('compras', function (Blueprint $table) {
            $table->dropConstrainedForeignId('retirada_por');
            $table->dropColumn('retirada_en');
        });
    }
};
