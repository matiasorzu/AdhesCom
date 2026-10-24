<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('organizacion_id')->nullable()->after('id')
                ->constrained('organizaciones')->nullOnDelete();
            $table->string('rol')->default('tesorero')->after('organizacion_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('organizacion_id');
            $table->dropColumn('rol');
        });
    }
};
